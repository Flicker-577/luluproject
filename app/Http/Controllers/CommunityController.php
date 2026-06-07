<?php

namespace App\Http\Controllers;

use App\Models\AcademicGroup;
use App\Models\User;
use App\Services\GroupAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CommunityController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = AcademicGroup::query()
            ->communities()
            ->with(['creator', 'linkedClassGroups.course', 'activeMembers.courseRecord'])
            ->orderBy('name');

        if ($request->user()?->role !== 'Admin') {
            $user = $request->user();
            $query->whereHas('members', function ($memberQuery) use ($user) {
                $memberQuery->whereKey($user->id)
                    ->whereNull('academic_group_user.left_at');
            });
        }

        $communities = $query->get()
            ->map(fn (AcademicGroup $community) => $this->communityPayload($community, $request->user()));

        return response()->json(['communities' => $communities]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()?->role === 'Admin', 403);

        $attributes = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50', Rule::unique('academic_groups', 'code')],
            'description' => ['nullable', 'string', 'max:1000'],
            'accent' => ['nullable', 'string', 'max:30'],
        ]);

        $code = strtoupper($attributes['code'] ?? 'COMM-'.Str::upper(Str::random(6)));

        $community = AcademicGroup::query()->create([
            'course_id' => null,
            'created_by' => $request->user()->id,
            'name' => $attributes['name'],
            'code' => $code,
            'description' => $attributes['description'] ?? null,
            'type' => 'community',
            'joined' => true,
            'accent' => $attributes['accent'] ?? 'secondary',
        ])->load(['creator', 'linkedClassGroups.course', 'activeMembers.courseRecord']);

        return response()->json(['community' => $this->communityPayload($community, $request->user())], 201);
    }

    public function update(Request $request, AcademicGroup $community): JsonResponse
    {
        abort_unless($request->user()?->role === 'Admin', 403);
        abort_unless($community->type === 'community', 404);

        $attributes = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50', Rule::unique('academic_groups', 'code')->ignore($community->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'accent' => ['nullable', 'string', 'max:30'],
        ]);

        $community->update([
            'name' => $attributes['name'],
            'code' => strtoupper($attributes['code']),
            'description' => $attributes['description'] ?? null,
            'accent' => $attributes['accent'] ?? $community->accent,
        ]);

        $community->load(['creator', 'linkedClassGroups.course', 'activeMembers.courseRecord']);

        return response()->json(['community' => $this->communityPayload($community, $request->user())]);
    }

    public function destroy(Request $request, AcademicGroup $community): JsonResponse
    {
        abort_unless($request->user()?->role === 'Admin', 403);
        abort_unless($community->type === 'community', 404);

        $community->delete();

        return response()->json(['deleted' => true]);
    }

    public function assignGroup(Request $request, AcademicGroup $community): JsonResponse
    {
        abort_unless($request->user()?->role === 'Admin', 403);
        abort_unless($community->type === 'community', 404);

        $attributes = $request->validate([
            'groupId' => ['required', 'integer', 'exists:academic_groups,id'],
        ]);

        $classGroup = AcademicGroup::query()
            ->classGroups()
            ->with('members')
            ->findOrFail($attributes['groupId']);

        $community->linkedClassGroups()->syncWithoutDetaching([$classGroup->id]);
        GroupAccess::syncCommunityMembersFromClassGroup($community, $classGroup);

        $community->load(['creator', 'linkedClassGroups.course', 'activeMembers.courseRecord']);

        return response()->json([
            'community' => $this->communityPayload($community, $request->user()),
            'assignedStudents' => $classGroup->members()->count(),
        ]);
    }

    public function unassignGroup(Request $request, AcademicGroup $community, AcademicGroup $classGroup): JsonResponse
    {
        abort_unless($request->user()?->role === 'Admin', 403);
        abort_unless($community->type === 'community', 404);
        abort_unless($classGroup->type === 'class', 404);

        $community->linkedClassGroups()->detach($classGroup->id);
        $community->load(['creator', 'linkedClassGroups.course', 'activeMembers.courseRecord']);

        return response()->json(['community' => $this->communityPayload($community, $request->user())]);
    }

    public function leave(Request $request, AcademicGroup $community): JsonResponse
    {
        abort_unless($community->type === 'community', 404);
        abort_unless(GroupAccess::isActiveCommunityMember($community, $request->user()), 403);

        $community->members()->updateExistingPivot($request->user()->id, [
            'left_at' => now(),
        ]);

        return response()->json(['left' => true]);
    }

    public function join(Request $request, AcademicGroup $community): JsonResponse
    {
        abort_unless($community->type === 'community', 404);
        abort_unless(GroupAccess::canJoinCommunity($community, $request->user()), 403);

        $community->members()->syncWithoutDetaching([
            $request->user()->id => ['left_at' => null],
        ]);

        $community->load(['creator', 'linkedClassGroups.course', 'activeMembers.courseRecord']);

        return response()->json(['community' => $this->communityPayload($community, $request->user())]);
    }

    private function communityPayload(AcademicGroup $community, ?User $viewer = null): array
    {
        $membership = $viewer
            ? $community->members()->whereKey($viewer->id)->first()
            : null;

        return [
            'id' => (string) $community->id,
            'name' => $community->name,
            'type' => $community->type,
            'code' => $community->code,
            'description' => $community->description,
            'accent' => $community->accent,
            'createdBy' => $community->created_by,
            'createdByName' => $community->creator?->name,
            'linkedGroups' => $community->linkedClassGroups->map(fn (AcademicGroup $group) => [
                'id' => (string) $group->id,
                'name' => $group->name,
                'code' => $group->code,
                'courseName' => $group->course?->name,
                'memberCount' => $group->members()->count(),
            ])->all(),
            'members' => $community->activeMembers->map(fn (User $member) => [
                'id' => $member->id,
                'name' => $member->name,
                'email' => $member->email,
                'avatar' => $member->avatar,
                'course' => $member->courseRecord?->name ?? $member->course,
                'year' => $member->year,
                'classGroup' => $member->class_group,
                'role' => $member->role,
            ])->all(),
            'memberCount' => $community->activeMembers()->count(),
            'joined' => $membership ? $membership->pivot->left_at === null : false,
            'canLeave' => $membership ? $membership->pivot->left_at === null : false,
            'canJoin' => $viewer ? GroupAccess::canJoinCommunity($community, $viewer) : false,
        ];
    }
}
