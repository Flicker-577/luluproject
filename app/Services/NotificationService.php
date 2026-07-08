<?php

namespace App\Services;

use App\Models\AcademicGroup;
use App\Models\Notification;
use App\Models\User;

class NotificationService
{
    public static function notify(
        User $user,
        string $type,
        string $title,
        string $body,
        ?string $link = null,
        ?int $groupId = null,
    ): void {
        Notification::query()->create([
            'university_id' => $user->university_id,
            'user_id' => $user->id,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'link' => $link,
            'academic_group_id' => $groupId,
        ]);
    }

    public static function notifyGroupMembers(
        AcademicGroup $group,
        string $type,
        string $title,
        string $body,
        ?string $link = null,
        ?int $excludeUserId = null,
    ): void {
        $members = $group->type === 'community'
            ? $group->activeMembers()
            : $group->members();

        $members
            ->where('role', 'Student')
            ->when($excludeUserId, fn ($query) => $query->whereKeyNot($excludeUserId))
            ->get()
            ->each(fn (User $user) => self::notify($user, $type, $title, $body, $link, $group->id));
    }
}
