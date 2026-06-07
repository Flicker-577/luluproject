<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function show(Request $request): RedirectResponse
    {
        return redirect($this->dashboardFor($request->user()));
    }

    public function admin(Request $request): JsonResponse
    {
        $user = $request->user();

        abort_unless($user->role === 'Admin', 403);

        return response()->json([
            'dashboard' => 'admin',
            'message' => 'Welcome to the admin dashboard.',
            'user' => $this->userPayload($user),
        ]);
    }

    public function student(Request $request): JsonResponse
    {
        $user = $request->user();

        abort_if($user->role === 'Admin', 403);

        return response()->json([
            'dashboard' => 'student',
            'message' => 'Welcome to the student dashboard.',
            'user' => $this->userPayload($user),
        ]);
    }

    private function dashboardFor(User $user): string
    {
        return $user->role === 'Admin' ? '/backend/admin/dashboard' : '/backend/student/dashboard';
    }

    private function userPayload(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'course' => $user->course,
            'year' => $user->year,
            'regNumber' => $user->reg_number,
            'classGroup' => $user->class_group,
        ];
    }
}
