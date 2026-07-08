<?php

namespace App\Http\Controllers;

use App\Models\DiscussionComment;
use App\Models\DiscussionPost;
use App\Models\GroupMessage;
use App\Models\AcademicGroup;
use App\Models\AcademicResource;
use App\Models\User;
use App\Services\GroupAccess;
use App\Services\NotificationService;
use App\Services\Tenancy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DiscussionController extends Controller
{
    public function posts(Request $request): JsonResponse
    {
        $groupId = $request->query('groupId');

        $user = $request->user();

        $posts = DiscussionPost::query()
            ->with(['author', 'comments.author'])
            ->when($groupId, fn ($query) => $query->where('academic_group_id', $groupId))
            ->when($user?->isAdmin(), fn ($query) => $query->visibleTo($user))
            ->when(! $user?->isAdmin(), function ($query) use ($user, $groupId) {
                $memberGroupIds = $this->accessibleGroupIds($user);

                if ($groupId) {
                    abort_unless($memberGroupIds->contains((int) $groupId), 403);
                }

                $query->whereIn('academic_group_id', $memberGroupIds);
            })
            ->latest()
            ->get()
            ->map(fn (DiscussionPost $post) => $this->postPayload($post));

        return response()->json(['posts' => $posts]);
    }

    public function storePost(Request $request): JsonResponse
    {
        abort_if(in_array($request->user()?->access_status, ['Read-only', 'Blocked'], true), 403);

        $attributes = $request->validate([
            'groupId' => ['required', 'integer', 'exists:academic_groups,id'],
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $group = $this->authorizeGroupAccess($request, (int) $attributes['groupId']);

        $post = DiscussionPost::create([
            'university_id' => $group->university_id,
            'academic_group_id' => $attributes['groupId'],
            'user_id' => $request->user()->id,
            'title' => $attributes['title'],
            'body' => $attributes['body'],
        ])->load(['author', 'comments.author']);

        NotificationService::notifyGroupMembers(
            $group,
            'new_topic',
            'New discussion topic',
            $attributes['title'],
            '/groups/'.$group->id,
            $request->user()->id,
        );

        return response()->json(['post' => $this->postPayload($post)], 201);
    }

    public function storeComment(Request $request, DiscussionPost $post): JsonResponse
    {
        abort_if(in_array($request->user()?->access_status, ['Read-only', 'Blocked'], true), 403);

        $attributes = $request->validate([
            'body' => ['required', 'string', 'max:3000'],
        ]);

        $this->authorizeGroupAccess($request, (int) $post->academic_group_id);

        $comment = DiscussionComment::create([
            'university_id' => $post->university_id,
            'discussion_post_id' => $post->id,
            'user_id' => $request->user()->id,
            'body' => $attributes['body'],
        ])->load('author');

        return response()->json(['comment' => $this->commentPayload($comment)], 201);
    }

    public function messages(Request $request): JsonResponse
    {
        $groupId = $request->query('groupId');

        $user = $request->user();

        $messages = GroupMessage::query()
            ->with(['author', 'group', 'replyTo.author'])
            ->when($groupId, fn ($query) => $query->where('academic_group_id', $groupId))
            ->when($user?->isAdmin(), fn ($query) => $query->visibleTo($user))
            ->when(! $user?->isAdmin(), function ($query) use ($user, $groupId) {
                $memberGroupIds = $this->accessibleGroupIds($user);

                if ($groupId) {
                    abort_unless($memberGroupIds->contains((int) $groupId), 403);
                }

                $query->whereIn('academic_group_id', $memberGroupIds);
            })
            ->oldest()
            ->get()
            ->map(fn (GroupMessage $message) => $this->messagePayload($message));

        return response()->json(['messages' => $messages]);
    }

    public function storeMessage(Request $request): JsonResponse
    {
        abort_if(in_array($request->user()?->access_status, ['Read-only', 'Blocked'], true), 403);

        $attributes = $request->validate([
            'groupId' => ['required', 'integer', 'exists:academic_groups,id'],
            'body' => ['nullable', 'string', 'max:5000'],
            'replyToId' => ['nullable', 'integer', 'exists:group_messages,id'],
            'attachment' => ['nullable', 'array'],
        ]);

        abort_if(
            blank($attributes['body'] ?? null) && empty($attributes['attachment']),
            422,
            'A message or attachment is required.',
        );

        $group = $this->authorizeGroupAccess($request, (int) $attributes['groupId']);

        if (! empty($attributes['replyToId'])) {
            abort_unless(
                GroupMessage::query()
                    ->whereKey($attributes['replyToId'])
                    ->where('academic_group_id', $attributes['groupId'])
                    ->exists(),
                422,
                'You can only reply to messages from the same group.',
            );
        }

        $message = GroupMessage::create([
            'university_id' => $group->university_id,
            'academic_group_id' => $attributes['groupId'],
            'user_id' => $request->user()->id,
            'reply_to_id' => $attributes['replyToId'] ?? null,
            'body' => $attributes['body'] ?? '',
            'attachment' => $attributes['attachment'] ?? null,
        ])->load(['author', 'group', 'replyTo.author']);

        if (! empty($attributes['attachment'])) {
            if (! empty($attributes['attachment']['resourceId'])) {
                // Media shared directly into a group chat (voice notes, photos,
                // files) is immediately visible to everyone in that group, so it
                // is auto-approved and stamped with the group's university.
                AcademicResource::query()
                    ->whereKey($attributes['attachment']['resourceId'])
                    ->where('user_id', $request->user()->id)
                    ->where('academic_group_id', $attributes['groupId'])
                    ->update([
                        'group_message_id' => $message->id,
                        'university_id' => $group->university_id,
                        'status' => 'approved',
                    ]);
            } else {
                AcademicResource::query()->create([
                    'university_id' => $group->university_id,
                    'academic_group_id' => $attributes['groupId'],
                    'user_id' => $request->user()->id,
                    'group_message_id' => $message->id,
                    'name' => $attributes['attachment']['name'] ?? 'Shared resource',
                    'type' => $attributes['attachment']['type'] ?? 'OTHER',
                    'size' => $attributes['attachment']['size'] ?? null,
                    'url' => $attributes['attachment']['url'] ?? null,
                    'description' => "Shared in {$message->group?->name} chat.",
                    'status' => 'approved',
                ]);
            }

            $message->refresh()->load(['author', 'group', 'replyTo.author']);
        }

        return response()->json(['message' => $this->messagePayload($message)], 201);
    }

    public function unreadCounts(Request $request): JsonResponse
    {
        $user = $request->user();
        $groupIds = $this->accessibleGroupIds($user);

        if ($groupIds->isEmpty()) {
            return response()->json([
                'counts' => [],
                'totals' => ['class' => 0, 'community' => 0, 'all' => 0],
            ]);
        }

        $groups = AcademicGroup::query()
            ->whereIn('id', $groupIds)
            ->get(['id', 'type']);

        $lastReadMap = DB::table('academic_group_user')
            ->where('user_id', $user->id)
            ->whereIn('academic_group_id', $groupIds)
            ->pluck('last_read_at', 'academic_group_id');

        $counts = [];
        $totals = ['class' => 0, 'community' => 0, 'all' => 0];

        foreach ($groups as $group) {
            $lastRead = $lastReadMap[$group->id] ?? null;

            $query = GroupMessage::query()
                ->where('academic_group_id', $group->id)
                ->where('user_id', '!=', $user->id);

            if ($lastRead) {
                $query->where('created_at', '>', $lastRead);
            }

            $count = $query->count();
            $counts[(string) $group->id] = $count;

            $typeKey = $group->type === 'community' ? 'community' : 'class';
            $totals[$typeKey] += $count;
            $totals['all'] += $count;
        }

        return response()->json(['counts' => $counts, 'totals' => $totals]);
    }

    public function markGroupRead(Request $request): JsonResponse
    {
        $attributes = $request->validate([
            'groupId' => ['required', 'integer', 'exists:academic_groups,id'],
        ]);

        $group = $this->authorizeGroupAccess($request, (int) $attributes['groupId']);
        $user = $request->user();

        if ($group->members()->whereKey($user->id)->exists()) {
            $group->members()->updateExistingPivot($user->id, ['last_read_at' => now()]);
        } else {
            $group->members()->attach($user->id, ['last_read_at' => now()]);
        }

        return response()->json(['read' => true]);
    }

    public function destroyMessage(Request $request, GroupMessage $message): JsonResponse
    {
        $user = $request->user();
        $isOwner = $message->user_id === $user?->id;
        $isManagingAdmin = $user?->isSuperAdmin()
            || ($user?->isUniversityAdmin() && (int) $message->university_id === (int) $user->university_id);

        abort_unless($isOwner || $isManagingAdmin, 403);

        AcademicResource::query()
            ->where('group_message_id', $message->id)
            ->each(function (AcademicResource $resource) {
                $this->deleteStoredFile($resource->url);
                $resource->delete();
            });

        $message->delete();

        return response()->json(['deleted' => true]);
    }

    private function postPayload(DiscussionPost $post): array
    {
        return [
            'id' => $post->id,
            'groupId' => $post->academic_group_id ? (string) $post->academic_group_id : null,
            'authorId' => $post->user_id,
            'authorName' => $post->author?->name,
            'title' => $post->title,
            'body' => $post->body,
            'createdAt' => $post->created_at?->toIso8601String(),
            'comments' => $post->comments->map(fn (DiscussionComment $comment) => $this->commentPayload($comment))->all(),
        ];
    }

    private function commentPayload(DiscussionComment $comment): array
    {
        return [
            'id' => $comment->id,
            'authorId' => $comment->user_id,
            'authorName' => $comment->author?->name,
            'body' => $comment->body,
            'createdAt' => $comment->created_at?->toIso8601String(),
        ];
    }

    private function messagePayload(GroupMessage $message): array
    {
        return [
            'id' => $message->id,
            'groupId' => $message->academic_group_id ? (string) $message->academic_group_id : null,
            'groupName' => $message->group?->name,
            'authorId' => $message->user_id,
            'authorName' => $message->author?->name,
            'body' => $message->body,
            'createdAt' => $message->created_at?->toIso8601String(),
            'attachment' => $this->attachmentPayload($message),
            'replyTo' => $message->replyTo ? [
                'id' => $message->replyTo->id,
                'authorName' => $message->replyTo->author?->name ?? 'Student',
                'body' => $message->replyTo->body,
            ] : null,
        ];
    }

    private function attachmentPayload(GroupMessage $message): ?array
    {
        $attachment = $message->attachment;
        if (! $attachment) {
            return null;
        }

        $resource = null;

        if (! empty($attachment['resourceId'])) {
            $resource = AcademicResource::query()->find($attachment['resourceId']);
        }

        if (! $resource) {
            $resource = AcademicResource::query()
                ->where('group_message_id', $message->id)
                ->first();
        }

        if ($resource?->url) {
            $mediaKind = $attachment['mediaKind'] ?? $this->mediaKindFromType($resource->type);

            return [
                'id' => $resource->id,
                'resourceId' => $resource->id,
                'name' => $resource->name,
                'type' => $resource->type,
                'size' => $resource->size,
                'url' => $resource->url,
                'viewUrl' => "/api/resources/{$resource->id}/file",
                'downloadUrl' => "/api/resources/{$resource->id}/download",
                'mediaKind' => $mediaKind,
                'mime' => $attachment['mime'] ?? null,
                'duration' => $attachment['duration'] ?? null,
                'attachmentType' => $mediaKind === 'audio' ? 'voice' : $mediaKind,
            ];
        }

        return $attachment;
    }

    private function mediaKindFromType(string $type): string
    {
        return match ($type) {
            'IMAGE' => 'photo',
            'AUDIO' => 'audio',
            default => 'file',
        };
    }

    private function authorizeGroupAccess(Request $request, int $groupId): AcademicGroup
    {
        $group = AcademicGroup::query()->findOrFail($groupId);
        $user = $request->user();

        if ($user?->isSuperAdmin()) {
            return $group;
        }

        if ($user?->isUniversityAdmin()) {
            Tenancy::authorizeUniversity($user, $group->university_id);

            return $group;
        }

        abort_unless(
            $this->accessibleGroupIds($user)->contains($group->id),
            403,
            'You can only access conversations for groups you belong to.',
        );

        return $group;
    }

    private function accessibleGroupIds(User $user)
    {
        return GroupAccess::accessibleGroupIds($user);
    }

    private function deleteStoredFile(?string $url): void
    {
        if (! $url || ! str_contains($url, '/storage/')) {
            return;
        }

        $path = str($url)->after('/storage/')->toString();
        Storage::disk('public')->delete($path);
    }
}
