<?php

namespace App\Http\Controllers;

use App\Models\University;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UniversityController extends Controller
{
    /**
     * Public list of active universities used by the registration screen.
     */
    public function publicIndex(): JsonResponse
    {
        $universities = University::query()
            ->where('status', 'Active')
            ->orderBy('name')
            ->get()
            ->map(fn (University $university) => [
                'id' => $university->id,
                'name' => $university->name,
                'code' => $university->code,
            ]);

        return response()->json(['universities' => $universities]);
    }

    /**
     * Full platform list (Super Admin only) with high level stats.
     */
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $universities = University::query()
            ->withCount(['students', 'admins', 'courses', 'academicGroups'])
            ->orderBy('name')
            ->get()
            ->map(fn (University $university) => $this->payload($university));

        return response()->json([
            'universities' => $universities,
            'summary' => [
                'universities' => University::query()->count(),
                'students' => User::query()->where('role', 'Student')->count(),
                'admins' => User::query()->where('role', 'Admin')->count(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $attributes = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50', 'unique:universities,code'],
            'domain' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(['Active', 'Inactive'])],
        ]);

        $university = University::query()->create([
            'name' => $attributes['name'],
            'code' => strtoupper($attributes['code']),
            'domain' => $attributes['domain'] ?? null,
            'status' => $attributes['status'] ?? 'Active',
        ]);

        return response()->json(['university' => $this->payload($university->loadCount(['students', 'admins', 'courses', 'academicGroups']))], 201);
    }

    public function update(Request $request, University $university): JsonResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $attributes = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50', Rule::unique('universities', 'code')->ignore($university->id)],
            'domain' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(['Active', 'Inactive'])],
        ]);

        $university->update([
            'name' => $attributes['name'],
            'code' => strtoupper($attributes['code']),
            'domain' => $attributes['domain'] ?? null,
            'status' => $attributes['status'] ?? $university->status,
        ]);

        return response()->json(['university' => $this->payload($university->loadCount(['students', 'admins', 'courses', 'academicGroups']))]);
    }

    public function destroy(Request $request, University $university): JsonResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        abort_if(
            $university->users()->exists() || $university->courses()->exists(),
            422,
            'Remove the university\'s users and courses before deleting it.',
        );

        $university->delete();

        return response()->json(['deleted' => true]);
    }

    /**
     * List university admins (Super Admin only).
     */
    public function admins(Request $request): JsonResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $admins = User::query()
            ->where('role', 'Admin')
            ->with('university')
            ->orderBy('name')
            ->get()
            ->map(fn (User $admin) => [
                'id' => $admin->id,
                'name' => $admin->name,
                'email' => $admin->email,
                'universityId' => $admin->university_id,
                'universityName' => $admin->university?->name,
                'accessStatus' => $admin->access_status ?? 'Active',
            ]);

        return response()->json(['admins' => $admins]);
    }

    /**
     * Create a University Admin for a specific university (Super Admin only).
     */
    public function storeAdmin(Request $request, University $university): JsonResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $attributes = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', Password::min(8)],
        ]);

        $parts = explode(' ', trim($attributes['name']));
        $avatar = strtoupper(substr($parts[0], 0, 1).substr(end($parts), 0, 1));

        $admin = User::query()->create([
            'name' => $attributes['name'],
            'email' => $attributes['email'],
            'university_id' => $university->id,
            'role' => 'Admin',
            'access_status' => 'Active',
            'avatar' => $avatar,
            'password' => $attributes['password'],
        ]);

        return response()->json([
            'admin' => [
                'id' => $admin->id,
                'name' => $admin->name,
                'email' => $admin->email,
                'universityId' => $admin->university_id,
                'universityName' => $university->name,
                'accessStatus' => $admin->access_status,
            ],
        ], 201);
    }

    private function payload(University $university): array
    {
        return [
            'id' => $university->id,
            'name' => $university->name,
            'code' => $university->code,
            'domain' => $university->domain,
            'status' => $university->status,
            'studentsCount' => $university->students_count ?? 0,
            'adminsCount' => $university->admins_count ?? 0,
            'coursesCount' => $university->courses_count ?? 0,
            'groupsCount' => $university->academic_groups_count ?? 0,
            'createdAt' => $university->created_at?->toIso8601String(),
        ];
    }
}
