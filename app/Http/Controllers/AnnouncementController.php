<?php

namespace App\Http\Controllers;

use App\Models\AcademicGroup;
use App\Models\Announcement;
use App\Services\GroupAccess;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AnnouncementController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $groupId = $request->query('groupId');

        abort_unless($groupId, 422, 'groupId is required.');

        $this->authorizeGroupAccess($request, (int) $groupId);

        $announcements = Announcement::query()
            ->with(['author', 'group'])
            ->where('academic_group_id', $groupId)
            ->latest()
            ->get()
            ->map(fn (Announcement $announcement) => $this->payload($announcement));

        return response()->json(['announcements' => $announcements]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()?->role === 'Admin', 403);

        $attributes = $request->validate([
            'groupId' => ['required', 'integer', 'exists:academic_groups,id'],
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:5000'],
            'isPinned' => ['nullable', 'boolean'],
        ]);

        $group = AcademicGroup::query()->findOrFail($attributes['groupId']);

        $announcement = Announcement::query()->create([
            'academic_group_id' => $group->id,
            'user_id' => $request->user()->id,
            'title' => $attributes['title'],
            'body' => $attributes['body'],
            'is_pinned' => $attributes['isPinned'] ?? true,
        ])->load(['author', 'group']);

        NotificationService::notifyGroupMembers(
            $group,
            'announcement',
            'Official announcement',
            $attributes['title'],
            '/groups/'.$group->id,
            $request->user()->id,
        );

        return response()->json(['announcement' => $this->payload($announcement)], 201);
    }

    public function destroy(Request $request, Announcement $announcement): JsonResponse
    {
        abort_unless($request->user()?->role === 'Admin', 403);

        $announcement->delete();

        return response()->json(['message' => 'Announcement removed.']);
    }

    private function payload(Announcement $announcement): array
    {
        return [
            'id' => $announcement->id,
            'groupId' => $announcement->academic_group_id,
            'groupName' => $announcement->group?->name,
            'authorId' => $announcement->user_id,
            'authorName' => $announcement->author?->name ?? 'Admin',
            'title' => $announcement->title,
            'body' => $announcement->body,
            'isPinned' => $announcement->is_pinned,
            'createdAt' => $announcement->created_at?->toIso8601String(),
            'time' => $announcement->created_at?->diffForHumans(),
        ];
    }

    private function authorizeGroupAccess(Request $request, int $groupId): void
    {
        if ($request->user()?->role === 'Admin') {
            return;
        }

        abort_unless(
            GroupAccess::accessibleGroupIds($request->user())->contains($groupId),
            403,
        );
    }
}
