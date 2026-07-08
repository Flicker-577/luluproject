<?php

namespace App\Http\Controllers;

use App\Models\AcademicGroup;
use App\Models\Course;
use App\Models\User;
use App\Services\GroupAccess;
use App\Services\Tenancy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AcademicGroupController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        Course::query()
            ->where('is_active', true)
            ->when(! $user?->isSuperAdmin(), fn ($query) => $query->where('university_id', $user?->university_id))
            ->each(function (Course $course) {
                $group = $this->syncCourseGroup($course);
                $this->syncCourseMembers($group, $course);
            });

        $query = AcademicGroup::query()
            ->with(['course', 'members.courseRecord', 'linkedClassGroups.course', 'creator'])
            ->orderBy('name');

        if (! $user?->isAdmin()) {
            $accessibleIds = GroupAccess::accessibleGroupIds($user);
            $query->whereIn('id', $accessibleIds);
        } else {
            $query->visibleTo($user);
        }

        $groups = $query->get()
            ->map(fn (AcademicGroup $group) => $this->groupPayload($group, $request->user()));

        return response()->json(['groups' => $groups]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user?->isAdmin(), 403);

        $attributes = $request->validate([
            'courseId' => ['required', 'integer', 'exists:courses,id'],
            'studyYear' => ['nullable', 'integer', Rule::in([1, 2, 3, 4])],
            'name' => ['nullable', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $course = Course::query()->findOrFail($attributes['courseId']);
        Tenancy::authorizeUniversity($user, $course->university_id);

        $group = $this->syncCourseGroup($course, [
            'name' => $attributes['name'] ?? null,
            'code' => $attributes['code'] ?? null,
            'description' => $attributes['description'] ?? null,
            'study_year' => $attributes['studyYear'] ?? null,
        ]);

        $studentIds = User::query()
            ->where('role', 'Student')
            ->where('course_id', $course->id)
            ->pluck('id');

        $group->members()->sync($studentIds);
        $group->load(['course', 'members.courseRecord']);

        return response()->json([
            'group' => $this->groupPayload($group, $request->user()),
            'assignedStudents' => $studentIds->count(),
        ], 201);
    }

    public function update(Request $request, AcademicGroup $group): JsonResponse
    {
        $user = $request->user();
        abort_unless($user?->isAdmin(), 403);
        Tenancy::authorizeUniversity($user, $group->university_id);
        abort_unless($group->type === 'class', 422, 'Only class groups can be updated here.');

        $attributes = $request->validate([
            'courseId' => ['required', 'integer', 'exists:courses,id'],
            'studyYear' => ['nullable', 'integer', Rule::in([1, 2, 3, 4])],
            'name' => ['nullable', 'string', 'max:255'],
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('academic_groups', 'code')
                    ->where(fn ($query) => $query->where('university_id', $group->university_id))
                    ->ignore($group->id),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $course = Course::query()->findOrFail($attributes['courseId']);
        Tenancy::authorizeUniversity($user, $course->university_id);

        $group->update([
            'course_id' => $course->id,
            'study_year' => $attributes['studyYear'] ?? null,
            'name' => $attributes['name'] ?: $group->name,
            'code' => strtoupper($attributes['code']),
            'description' => $attributes['description'] ?: $group->description,
        ]);

        $group->load(['course', 'members.courseRecord']);

        return response()->json(['group' => $this->groupPayload($group, $request->user())]);
    }

    public function destroy(Request $request, AcademicGroup $group): JsonResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        return response()->json([
            'message' => 'Groups are created automatically from courses. Delete the course to remove its group.',
        ], 422);
    }

    private function groupPayload(AcademicGroup $group, ?User $viewer = null): array
    {
        $membership = $viewer
            ? $group->members()->whereKey($viewer->id)->first()
            : null;

        $members = $group->isCommunity()
            ? $group->activeMembers
            : $group->members;

        $payload = [
            'id' => (string) $group->id,
            'name' => $group->name,
            'type' => $group->type,
            'code' => $group->code,
            'description' => $group->description,
            'universityId' => $group->university_id,
            'courseId' => $group->course_id,
            'courseName' => $group->course?->name,
            'courseLevel' => $group->course?->level,
            'studyYear' => $group->study_year,
            'members' => $members->map(fn (User $member) => [
                'id' => $member->id,
                'name' => $member->name,
                'email' => $member->email,
                'avatar' => $member->avatar,
                'course' => $member->courseRecord?->name ?? $member->course,
                'year' => $member->year,
                'classGroup' => $member->class_group,
                'role' => $member->role,
            ])->all(),
            'joined' => $group->isCommunity()
                ? ($membership ? $membership->pivot->left_at === null : false)
                : $group->joined,
            'accent' => $group->accent,
        ];

        if ($group->isCommunity()) {
            $payload['createdByName'] = $group->creator?->name;
            $payload['linkedGroups'] = $group->linkedClassGroups->map(fn (AcademicGroup $linked) => [
                'id' => (string) $linked->id,
                'name' => $linked->name,
                'code' => $linked->code,
                'courseName' => $linked->course?->name,
            ])->all();
            $payload['canLeave'] = $membership ? $membership->pivot->left_at === null : false;
            $payload['canJoin'] = $viewer ? GroupAccess::canJoinCommunity($group, $viewer) : false;
        }

        return $payload;
    }

    private function syncCourseGroup(Course $course, array $overrides = []): AcademicGroup
    {
        return AcademicGroup::query()->updateOrCreate(
            ['course_id' => $course->id],
            [
                'university_id' => $course->university_id,
                'name' => ($overrides['name'] ?? null) ?: "{$course->name} Academic Group",
                'code' => strtoupper(($overrides['code'] ?? null) ?: "{$course->code}-GROUP"),
                'description' => ($overrides['description'] ?? null) ?: "Auto-created academic group for {$course->name}.",
                'study_year' => $overrides['study_year'] ?? null,
                'type' => 'class',
                'joined' => true,
                'accent' => 'primary',
            ],
        );
    }

    private function syncCourseMembers(AcademicGroup $group, Course $course): void
    {
        $studentIds = User::query()
            ->where('role', 'Student')
            ->where('course_id', $course->id)
            ->when($group->study_year, fn ($query) => $query->where('year', "Year {$group->study_year}"))
            ->pluck('id');

        $group->members()->sync($studentIds);

        $group->communities()->each(function (AcademicGroup $community) use ($group) {
            GroupAccess::syncCommunityMembersFromClassGroup($community, $group);
        });
    }
}
