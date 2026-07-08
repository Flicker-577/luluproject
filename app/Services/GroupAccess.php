<?php

namespace App\Services;

use App\Models\AcademicGroup;
use App\Models\User;
use Illuminate\Support\Collection;

class GroupAccess
{
    public static function accessibleGroupIds(User $user): Collection
    {
        if ($user->isSuperAdmin()) {
            return AcademicGroup::query()->pluck('id');
        }

        if ($user->isUniversityAdmin()) {
            return AcademicGroup::query()
                ->where('university_id', $user->university_id)
                ->pluck('id');
        }

        return AcademicGroup::query()
            ->where('university_id', $user->university_id)
            ->where(function ($query) use ($user) {
                $query->where(function ($classQuery) use ($user) {
                    $classQuery->where('type', 'class')
                        ->where(function ($access) use ($user) {
                            $access->whereHas('members', fn ($memberQuery) => $memberQuery->whereKey($user->id))
                                ->orWhere(function ($courseQuery) use ($user) {
                                    $courseQuery->where('course_id', $user->course_id)
                                        ->where(function ($yearQuery) use ($user) {
                                            $yearQuery->whereNull('study_year');

                                            if (preg_match('/\d+/', (string) $user->year, $match)) {
                                                $yearQuery->orWhere('study_year', (int) $match[0]);
                                            }
                                        });
                                });
                        });
                })->orWhere(function ($communityQuery) use ($user) {
                    $communityQuery->where('type', 'community')
                        ->whereHas('members', function ($memberQuery) use ($user) {
                            $memberQuery->whereKey($user->id)
                                ->whereNull('academic_group_user.left_at');
                        });
                });
            })
            ->pluck('id');
    }

    public static function isActiveCommunityMember(AcademicGroup $community, User $user): bool
    {
        if ($community->type !== 'community') {
            return false;
        }

        return $community->members()
            ->whereKey($user->id)
            ->wherePivotNull('left_at')
            ->exists();
    }

    public static function canJoinCommunity(AcademicGroup $community, User $user): bool
    {
        if ($community->type !== 'community' || $user->role !== 'Student') {
            return false;
        }

        if (self::isActiveCommunityMember($community, $user)) {
            return false;
        }

        return $community->linkedClassGroups()
            ->whereHas('members', fn ($query) => $query->whereKey($user->id))
            ->exists();
    }

    public static function syncCommunityMembersFromClassGroup(AcademicGroup $community, AcademicGroup $classGroup): void
    {
        abort_unless($community->type === 'community', 422, 'Only communities can receive class group assignments.');
        abort_unless($classGroup->type === 'class', 422, 'Only class groups can be assigned to communities.');

        $classGroup->members()
            ->get()
            ->each(function (User $member) use ($community) {
                $existing = $community->members()
                    ->whereKey($member->id)
                    ->first();

                if ($existing?->pivot?->left_at) {
                    return;
                }

                $community->members()->syncWithoutDetaching([
                    $member->id => ['left_at' => null],
                ]);
            });
    }
}
