<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StudentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $admin = $request->user();
        abort_unless($admin?->isAdmin(), 403);

        $search = trim((string) $request->query('search'));
        $status = $request->query('status');
        $universityFilter = $request->query('university');

        $students = User::query()
            ->where('role', 'Student')
            ->with('university')
            ->when(! $admin->isSuperAdmin(), fn ($query) => $query->where('university_id', $admin->university_id))
            ->when($admin->isSuperAdmin() && $universityFilter, fn ($query) => $query->where('university_id', (int) $universityFilter))
            ->when($search, function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('course', 'like', "%{$search}%")
                        ->orWhere('class_group', 'like', "%{$search}%");
                });
            })
            ->when(in_array($status, ['Active', 'Read-only', 'Blocked']), fn ($query) => $query->where('access_status', $status))
            ->orderBy('name')
            ->get()
            ->map(fn (User $user) => $this->studentPayload($user));

        $adminsQuery = User::query()
            ->where('role', 'Admin')
            ->when(! $admin->isSuperAdmin(), fn ($query) => $query->where('university_id', $admin->university_id));

        return response()->json([
            'students' => $students,
            'summary' => [
                'students' => $students->count(),
                'admins' => $adminsQuery->count(),
                'blocked' => $students->where('accessStatus', 'Blocked')->count(),
                'readOnly' => $students->where('accessStatus', 'Read-only')->count(),
            ],
        ]);
    }

    public function update(Request $request, User $student): JsonResponse
    {
        $admin = $request->user();
        abort_unless($admin?->isAdmin(), 403);
        abort_unless($student->role === 'Student', 403);
        \App\Services\Tenancy::authorizeUniversity($admin, $student->university_id);

        $attributes = $request->validate([
            'accessStatus' => ['required', Rule::in(['Active', 'Read-only', 'Blocked'])],
        ]);

        $student->update([
            'access_status' => $attributes['accessStatus'],
        ]);

        return response()->json(['student' => $this->studentPayload($student->fresh())]);
    }

    private function studentPayload(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'avatar' => $user->avatar,
            'course' => $user->courseRecord?->name ?? $user->course,
            'courseId' => $user->course_id,
            'classGroup' => $user->class_group,
            'regNumber' => $user->reg_number,
            'role' => $user->role,
            'year' => $user->year,
            'bio' => $user->bio,
            'accessStatus' => $user->access_status ?? 'Active',
            'universityId' => $user->university_id,
            'universityName' => $user->relationLoaded('university') ? $user->university?->name : null,
        ];
    }
}
