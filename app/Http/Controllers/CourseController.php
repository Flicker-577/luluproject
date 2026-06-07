<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\AcademicGroup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CourseController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search'));
        $adminView = $request->query('admin') && $request->user()?->role === 'Admin';

        $courses = Course::query()
            ->when(!$adminView, fn ($query) => $query->where('is_active', true))
            ->when($adminView, fn ($query) => $query->with('academicGroup'))
            ->when($search, function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%")
                        ->orWhere('department', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->limit(25)
            ->get()
            ->map(fn (Course $course) => $this->coursePayload($course, $adminView));

        return response()->json(['courses' => $courses]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()?->role === 'Admin', 403);

        $attributes = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:courses,code'],
            'name' => ['required', 'string', 'max:255'],
            'department' => ['required', 'string', 'max:255'],
            'level' => ['required', Rule::in(['Certificate', 'Diploma', 'Bachelor', 'Masters', 'PhD'])],
            'isActive' => ['sometimes', 'boolean'],
        ]);

        $course = DB::transaction(function () use ($attributes) {
            $course = Course::create([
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
        abort_unless($request->user()?->role === 'Admin', 403);

        $attributes = $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('courses', 'code')->ignore($course->id)],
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
        abort_unless($request->user()?->role === 'Admin', 403);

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
