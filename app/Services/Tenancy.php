<?php

namespace App\Services;

use App\Models\University;
use App\Models\User;

/**
 * Central helpers for resolving and enforcing the university a request
 * is allowed to act on. Keeps tenant isolation logic in one place instead
 * of scattering fragile role/ownership checks across controllers.
 */
class Tenancy
{
    /**
     * Resolve the university id an admin write action should target.
     *
     * Super Admins must explicitly provide a university; University Admins
     * always act within their own university regardless of any input.
     */
    public static function resolveWritableUniversityId(User $user, ?int $requested = null): ?int
    {
        if ($user->isSuperAdmin()) {
            abort_if($requested === null, 422, 'A university must be selected for this action.');
            abort_unless(University::query()->whereKey($requested)->exists(), 422, 'The selected university does not exist.');

            return $requested;
        }

        return $user->university_id;
    }

    /**
     * Abort with 403 when a non-super-admin user tries to touch data that
     * belongs to a different university.
     */
    public static function authorizeUniversity(User $user, ?int $universityId): void
    {
        if ($user->isSuperAdmin()) {
            return;
        }

        abort_unless((int) $universityId === (int) $user->university_id, 403, 'You cannot access data from another university.');
    }
}
