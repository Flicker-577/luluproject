<?php

namespace App\Http\Controllers;

use App\Models\AcademicGroup;
use App\Models\AcademicResource;
use App\Models\Course;
use App\Models\DiscussionComment;
use App\Models\DiscussionPost;
use App\Models\GroupMessage;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function adminSummary(Request $request): JsonResponse
    {
        abort_unless($request->user()?->role === 'Admin', 403);

        $queue = AcademicResource::query()
            ->with('uploader')
            ->where('status', 'pending')
            ->latest()
            ->limit(10)
            ->get()
            ->map(fn (AcademicResource $resource) => [
                'id' => $resource->id,
                'type' => 'resource',
                'title' => $resource->name,
                'submitter' => $resource->uploader?->name ?? 'Unknown',
                'time' => $resource->created_at?->diffForHumans(),
            ]);

        $recentActivities = collect()
            ->merge(AcademicResource::query()->with('uploader')->latest()->limit(5)->get()->map(fn ($resource) => [
                'user' => $resource->uploader?->name ?? 'Unknown',
                'action' => 'uploaded a resource',
                'target' => $resource->name,
                'timeAgo' => $resource->created_at?->diffForHumans(),
                'createdAt' => $resource->created_at,
            ]))
            ->merge(GroupMessage::query()->with('author')->latest()->limit(5)->get()->map(fn ($message) => [
                'user' => $message->author?->name ?? 'Unknown',
                'action' => 'sent a group message',
                'target' => str($message->body)->limit(40)->toString(),
                'timeAgo' => $message->created_at?->diffForHumans(),
                'createdAt' => $message->created_at,
            ]))
            ->sortByDesc('createdAt')
            ->take(8)
            ->values()
            ->map(fn ($item) => collect($item)->except('createdAt')->all());

        return response()->json([
            'queueItems' => $queue,
            'recentActivities' => $recentActivities,
            'stats' => [
                'students' => User::query()->where('role', 'Student')->count(),
                'admins' => User::query()->where('role', 'Admin')->count(),
                'groups' => AcademicGroup::query()->count(),
                'courses' => Course::query()->count(),
                'pendingStudents' => User::query()->where('role', 'Student')->where('access_status', '!=', 'Active')->count(),
            ],
        ]);
    }

    public function reports(Request $request): JsonResponse
    {
        abort_unless($request->user()?->role === 'Admin', 403);

        $resourceStats = [
            'total' => AcademicResource::query()->count(),
            'approved' => AcademicResource::query()->where('status', 'approved')->count(),
            'pending' => AcademicResource::query()->where('status', 'pending')->count(),
            'rejected' => AcademicResource::query()->where('status', 'rejected')->count(),
        ];

        $topGroups = AcademicGroup::query()
            ->withCount(['members', 'messages'])
            ->orderByDesc('messages_count')
            ->limit(5)
            ->get()
            ->values()
            ->map(fn (AcademicGroup $group, int $index) => [
                'id' => $group->id,
                'rank' => $index + 1,
                'name' => $group->name,
                'members' => $group->members_count,
                'activity' => $group->messages_count,
            ]);

        $dailyStats = collect(range(6, 0))->map(function (int $daysAgo) {
            $date = Carbon::today()->subDays($daysAgo);

            return [
                'date' => $date->toDateString(),
                'activeUsers' => GroupMessage::query()
                    ->whereDate('created_at', $date)
                    ->distinct('user_id')
                    ->count('user_id'),
                'messages' => GroupMessage::query()->whereDate('created_at', $date)->count(),
                'resources' => AcademicResource::query()->whereDate('created_at', $date)->count(),
                'newGroups' => AcademicGroup::query()->whereDate('created_at', $date)->count(),
            ];
        });

        $maxActivity = max(1, $dailyStats->max(fn ($day) => $day['messages'] + $day['resources']));
        $weeklyData = $dailyStats->map(fn ($day) => [
            'day' => Carbon::parse($day['date'])->format('D'),
            'value' => (int) round((($day['messages'] + $day['resources']) / $maxActivity) * 100),
        ]);

        $resourcesByType = AcademicResource::query()
            ->select('type', DB::raw('count(*) as total'))
            ->groupBy('type')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => ['type' => $row->type, 'total' => (int) $row->total]);

        $busiestDay = $dailyStats
            ->sortByDesc(fn ($day) => $day['messages'] + $day['resources'])
            ->first();

        $groupCount = max(1, AcademicGroup::query()->count());
        $studentCount = User::query()->where('role', 'Student')->count();

        return response()->json([
            'metrics' => [
                'activeUsers' => User::query()->where('role', 'Student')->count(),
                'messages' => GroupMessage::query()->count(),
                'resources' => AcademicResource::query()->count(),
                'groups' => AcademicGroup::query()->count(),
            ],
            'resourceStats' => $resourceStats,
            'weeklyData' => $weeklyData,
            'topGroups' => $topGroups,
            'dailyStats' => $dailyStats,
            'resourcesByType' => $resourcesByType,
            'insights' => [
                'moderationRate' => $resourceStats['total'] > 0
                    ? (int) round(($resourceStats['approved'] / $resourceStats['total']) * 100)
                    : 0,
                'averageMembersPerGroup' => round($studentCount / $groupCount, 1),
                'busiestDay' => $busiestDay ? [
                    'date' => $busiestDay['date'],
                    'activity' => $busiestDay['messages'] + $busiestDay['resources'],
                ] : null,
                'pendingResources' => $resourceStats['pending'],
            ],
        ]);
    }

    public function engagement(Request $request): JsonResponse
    {
        abort_unless($request->user()?->role === 'Admin', 403);

        $groupId = $request->query('groupId');

        $students = User::query()
            ->where('role', 'Student')
            ->with('courseRecord')
            ->withCount([
                'groupMessages as messages_count' => function ($query) use ($groupId) {
                    if ($groupId) {
                        $query->where('academic_group_id', $groupId);
                    }
                },
                'uploadedResources as resources_count' => function ($query) use ($groupId) {
                    if ($groupId) {
                        $query->where('academic_group_id', $groupId);
                    }
                },
                'discussionPosts as topics_count' => function ($query) use ($groupId) {
                    if ($groupId) {
                        $query->where('academic_group_id', $groupId);
                    }
                },
                'discussionComments as comments_count',
            ])
            ->orderByDesc('messages_count')
            ->get()
            ->map(function (User $student) {
                $activeCommunities = $student->academicGroups()
                    ->where('type', 'community')
                    ->wherePivotNull('left_at')
                    ->count();

                $engagementScore = $student->messages_count
                    + ($student->resources_count * 2)
                    + ($student->topics_count * 3)
                    + $student->comments_count;

                return [
                    'id' => $student->id,
                    'name' => $student->name,
                    'email' => $student->email,
                    'course' => $student->courseRecord?->name ?? $student->course,
                    'messages' => $student->messages_count,
                    'resources' => $student->resources_count,
                    'topics' => $student->topics_count,
                    'comments' => $student->comments_count,
                    'communities' => $activeCommunities,
                    'engagementScore' => $engagementScore,
                ];
            });

        $groupBreakdown = AcademicGroup::query()
            ->withCount(['messages', 'resources', 'discussionPosts'])
            ->orderByDesc('messages_count')
            ->get()
            ->map(fn (AcademicGroup $group) => [
                'id' => $group->id,
                'name' => $group->name,
                'type' => $group->type,
                'messages' => $group->messages_count,
                'resources' => $group->resources_count,
                'topics' => $group->discussion_posts_count,
            ]);

        return response()->json([
            'students' => $students,
            'groupBreakdown' => $groupBreakdown,
            'totals' => [
                'messages' => GroupMessage::query()->when($groupId, fn ($q) => $q->where('academic_group_id', $groupId))->count(),
                'resources' => AcademicResource::query()->when($groupId, fn ($q) => $q->where('academic_group_id', $groupId))->count(),
                'topics' => DiscussionPost::query()->when($groupId, fn ($q) => $q->where('academic_group_id', $groupId))->count(),
                'comments' => DiscussionComment::query()->count(),
            ],
        ]);
    }
}
