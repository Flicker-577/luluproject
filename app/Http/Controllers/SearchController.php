<?php

namespace App\Http\Controllers;

use App\Models\AcademicResource;
use App\Models\Announcement;
use App\Models\DiscussionPost;
use App\Services\GroupAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = trim((string) $request->query('q', ''));
        $type = (string) $request->query('type', 'all');

        abort_if(strlen($query) < 2, 422, 'Search query must be at least 2 characters.');

        $accessibleGroupIds = GroupAccess::accessibleGroupIds($request->user());
        $like = '%'.$query.'%';

        $resources = collect();
        $topics = collect();
        $announcements = collect();

        if (in_array($type, ['all', 'resources'], true)) {
            $resources = AcademicResource::query()
                ->visibleTo($request->user())
                ->with(['group', 'uploader'])
                ->where('status', 'approved')
                ->where(function ($scoped) use ($accessibleGroupIds) {
                    $scoped->whereNull('academic_group_id')
                        ->orWhereIn('academic_group_id', $accessibleGroupIds);
                })
                ->where(function ($search) use ($like) {
                    $search->where('name', 'like', $like)
                        ->orWhere('description', 'like', $like);
                })
                ->latest()
                ->limit(20)
                ->get()
                ->map(fn (AcademicResource $resource) => [
                    'id' => $resource->id,
                    'type' => 'resource',
                    'title' => $resource->name,
                    'snippet' => str($resource->description)->limit(120)->toString(),
                    'groupId' => $resource->academic_group_id,
                    'groupName' => $resource->group?->name,
                    'uploaderName' => $resource->uploader?->name,
                    'link' => $resource->academic_group_id
                        ? '/groups/'.$resource->academic_group_id
                        : '/resources',
                    'time' => $resource->created_at?->diffForHumans(),
                ]);
        }

        if (in_array($type, ['all', 'topics'], true)) {
            $topics = DiscussionPost::query()
                ->visibleTo($request->user())
                ->with(['author', 'group'])
                ->whereIn('academic_group_id', $accessibleGroupIds)
                ->where(function ($search) use ($like) {
                    $search->where('title', 'like', $like)
                        ->orWhere('body', 'like', $like);
                })
                ->latest()
                ->limit(20)
                ->get()
                ->map(fn (DiscussionPost $post) => [
                    'id' => $post->id,
                    'type' => 'topic',
                    'title' => $post->title,
                    'snippet' => str($post->body)->limit(120)->toString(),
                    'groupId' => $post->academic_group_id,
                    'groupName' => $post->group?->name,
                    'authorName' => $post->author?->name,
                    'link' => '/groups/'.$post->academic_group_id,
                    'time' => $post->created_at?->diffForHumans(),
                ]);
        }

        if (in_array($type, ['all', 'announcements'], true)) {
            $announcements = Announcement::query()
                ->visibleTo($request->user())
                ->with(['author', 'group'])
                ->whereIn('academic_group_id', $accessibleGroupIds)
                ->where(function ($search) use ($like) {
                    $search->where('title', 'like', $like)
                        ->orWhere('body', 'like', $like);
                })
                ->latest()
                ->limit(20)
                ->get()
                ->map(fn (Announcement $announcement) => [
                    'id' => $announcement->id,
                    'type' => 'announcement',
                    'title' => $announcement->title,
                    'snippet' => str($announcement->body)->limit(120)->toString(),
                    'groupId' => $announcement->academic_group_id,
                    'groupName' => $announcement->group?->name,
                    'authorName' => $announcement->author?->name ?? 'Admin',
                    'link' => '/groups/'.$announcement->academic_group_id,
                    'time' => $announcement->created_at?->diffForHumans(),
                ]);
        }

        return response()->json([
            'query' => $query,
            'results' => [
                'resources' => $resources,
                'topics' => $topics,
                'announcements' => $announcements,
            ],
            'total' => $resources->count() + $topics->count() + $announcements->count(),
        ]);
    }
}
