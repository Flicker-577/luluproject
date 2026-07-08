<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\AcademicGroup;
use App\Services\Tenancy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CourseController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search'));
        $user = $request->user();
        $adminView = $request->query('admin') && $user?->isAdmin();
        $universityFilter = $request->query('university');

        $courses = Course::query()
            // Public/registration listing can be filtered to one university.
            ->when($universityFilter, fn ($query) => $query->where('university_id', (int) $universityFilter))
            // Admin views are scoped to the admin's own university (super admin sees all).
            ->when($adminView, fn ($query) => $query->visibleTo($user)->with(['academicGroup', 'university']))
            ->when(!$adminView, fn ($query) => $query->where('is_active', true))
            ->when($search, function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%")
                        ->orWhere('department', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->limit(50)
            ->get()
            ->map(fn (Course $course) => $this->coursePayload($course, $adminView));

        return response()->json(['courses' => $courses]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user?->isAdmin(), 403);

        $attributes = $request->validate([
            'universityId' => ['nullable', 'integer', 'exists:universities,id'],
            'code' => ['required', 'string', 'max:30'],
            'name' => ['required', 'string', 'max:255'],
            'department' => ['required', 'string', 'max:255'],
            'level' => ['required', Rule::in(['Certificate', 'Diploma', 'Bachelor', 'Masters', 'PhD'])],
            'isActive' => ['sometimes', 'boolean'],
        ]);

        $universityId = Tenancy::resolveWritableUniversityId($user, $attributes['universityId'] ?? null);

        $request->validate([
            'code' => [
                Rule::unique('courses', 'code')->where(fn ($query) => $query->where('university_id', $universityId)),
            ],
        ]);

        $course = DB::transaction(function () use ($attributes, $universityId) {
            $course = Course::create([
                'university_id' => $universityId,
                'code' => strtoupper($attributes['code']),
                'name' => $attributes['name'],
                'department' => $attributes['department'],
                'level' => $attributes['level'],
                'is_active' => $attributes['isActive'] ?? true,
            ]);

            if ($course->is_active) {
                $this->syncCourseGroup($course);
            }

            return $course->load('academicGroup');
        });

        return response()->json([
            'course' => $this->coursePayload($course, true),
            'group' => $this->groupPayload($course->academicGroup),
        ], 201);
    }

    public function update(Request $request, Course $course): JsonResponse
    {
        $user = $request->user();
        abort_unless($user?->isAdmin(), 403);
        Tenancy::authorizeUniversity($user, $course->university_id);

        $attributes = $request->validate([
            'code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('courses', 'code')
                    ->where(fn ($query) => $query->where('university_id', $course->university_id))
                    ->ignore($course->id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'department' => ['required', 'string', 'max:255'],
            'level' => ['required', Rule::in(['Certificate', 'Diploma', 'Bachelor', 'Masters', 'PhD'])],
            'isActive' => ['sometimes', 'boolean'],
        ]);

        DB::transaction(function () use ($course, $attributes) {
            $course->update([
                'code' => strtoupper($attributes['code']),
                'name' => $attributes['name'],
                'department' => $attributes['department'],
                'level' => $attributes['level'],
                'is_active' => $attributes['isActive'] ?? $course->is_active,
            ]);

            $course->refresh();

            if ($course->is_active) {
                $this->syncCourseGroup($course);
            }
        });

        return response()->json(['course' => $this->coursePayload($course->fresh('academicGroup'), true)]);
    }

    public function destroy(Request $request, Course $course): JsonResponse
    {
        $user = $request->user();
        abort_unless($user?->isAdmin(), 403);
        Tenancy::authorizeUniversity($user, $course->university_id);

        DB::transaction(function () use ($course) {
            $course->academicGroup?->members()->detach();
            $course->academicGroup?->delete();
            $course->delete();
        });

        return response()->json(['deleted' => true]);
    }

    private function coursePayload(Course $course, bool $includeGroup = false): array
    {
        $payload = [
            'id' => $course->id,
            'code' => $course->code,
            'name' => $course->name,
            'department' => $course->department,
            'level' => $course->level,
            'isActive' => $course->is_active,
            'universityId' => $course->university_id,
            'universityName' => $course->relationLoaded('university') ? $course->university?->name : null,
        ];

        if ($includeGroup) {
            $payload['academicGroup'] = $this->groupPayload($course->academicGroup);
        }

        return $payload;
    }

    private function syncCourseGroup(Course $course): AcademicGroup
    {
        $group = AcademicGroup::query()->updateOrCreate(
            ['course_id' => $course->id],
            [
                'university_id' => $course->university_id,
                'name' => "{$course->name} Academic Group",
                'code' => "{$course->code}-GROUP",
                'description' => "Auto-created academic group for {$course->name}.",
                'study_year' => null,
                'type' => 'class',
                'joined' => true,
                'accent' => 'primary',
            ],
        );

        $studentIds = \App\Models\User::query()
            ->where('role', 'Student')
            ->where('course_id', $course->id)
            ->pluck('id');

        $group->members()->sync($studentIds);

        return $group;
    }

    private function groupPayload(?AcademicGroup $group): ?array
    {
        if (! $group) {
            return null;
        }

        return [
            'id' => (string) $group->id,
            'name' => $group->name,
            'code' => $group->code,
            'courseId' => $group->course_id,
        ];
    }
}
