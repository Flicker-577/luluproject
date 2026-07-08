<?php

namespace App\Http\Controllers;

use App\Models\University;
use App\Models\User;
use App\Models\Course;
use App\Models\AcademicGroup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $attributes = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'universityId' => ['required', 'integer', 'exists:universities,id'],
            'regNumber' => [
                'required',
                'string',
                'max:50',
                Rule::unique('users', 'reg_number')->where(
                    fn ($query) => $query->where('university_id', $request->input('universityId')),
                ),
            ],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'courseId' => ['required', 'integer', 'exists:courses,id'],
            'year' => ['required', 'string', 'max:50'],
            'password' => ['required', Password::min(8)],
        ]);

        $university = University::query()->findOrFail($attributes['universityId']);

        abort_unless($university->status === 'Active', 422, 'This university is not currently accepting registrations.');

        $course = Course::query()->findOrFail($attributes['courseId']);

        abort_unless(
            (int) $course->university_id === (int) $university->id,
            422,
            'The selected course does not belong to the chosen university.',
        );

        abort_unless($course->is_active, 422, 'Registration is only available for active courses.');

        $user = User::create([
            'name' => $attributes['name'],
            'university_id' => $university->id,
            'reg_number' => $attributes['regNumber'],
            'email' => $attributes['email'],
            'course_id' => $course->id,
            'course' => $course->name,
            'year' => $attributes['year'],
            'role' => 'Student',
            'password' => $attributes['password'],
        ]);

        $group = $this->ensureCourseGroup($course);
        $group->members()->syncWithoutDetaching([$user->id]);
        $user->update(['class_group' => $group->code]);

        Auth::login($user);
        $request->session()->regenerate();

        return response()->json([
            'user' => $this->userPayload($user),
            'redirect' => $this->dashboardFor($user, $request),
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['sometimes', 'boolean'],
        ]);

        $remember = (bool) ($credentials['remember'] ?? false);
        unset($credentials['remember']);

        if (! Auth::attempt($credentials, $remember)) {
            throw ValidationException::withMessages([
                'email' => ['Invalid email or password.'],
            ]);
        }

        $request->session()->regenerate();

        $user = $request->user();

        if ($user->access_status === 'Blocked') {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'email' => ['Your account has been blocked. Contact the administrator.'],
            ]);
        }

        return response()->json([
            'user' => $this->userPayload($user),
            'redirect' => $this->dashboardFor($user, $request),
        ]);
    }

    public function user(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $this->userPayload($request->user()),
            'redirect' => $this->dashboardFor($request->user(), $request),
        ]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        $attributes = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'course' => ['nullable', 'string', 'max:255'],
            'classGroup' => ['nullable', 'string', 'max:255'],
            'bio' => ['nullable', 'string', 'max:1000'],
        ]);

        $user->update([
            'name' => $attributes['name'],
            'email' => $attributes['email'],
            'course' => $attributes['course'] ?? null,
            'class_group' => $attributes['classGroup'] ?? null,
            'bio' => $attributes['bio'] ?? null,
        ]);

        return response()->json([
            'user' => $this->userPayload($user->fresh()),
            'message' => 'Profile updated.',
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['message' => 'Logged out.']);
    }

    private function userPayload(User $user): array
    {
        $user->loadMissing('university');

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
            'accessStatus' => $user->access_status ?? 'Active',
            'bio' => $user->bio,
            'universityId' => $user->university_id,
            'universityName' => $user->university?->name,
            'isSuperAdmin' => $user->isSuperAdmin(),
        ];
    }

    private function dashboardFor(User $user, Request $request): string
    {
        if ($request->is('backend/*')) {
            return $user->isAdmin() ? '/backend/admin/dashboard' : '/backend/student/dashboard';
        }

        return $user->isAdmin() ? '/admin' : '/dashboard';
    }

    private function ensureCourseGroup(Course $course): AcademicGroup
    {
        return AcademicGroup::query()->updateOrCreate(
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
    }
}
