<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'code', 'domain', 'status'])]
class University extends Model
{
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function admins(): HasMany
    {
        return $this->hasMany(User::class)->where('role', 'Admin');
    }

    public function students(): HasMany
    {
        return $this->hasMany(User::class)->where('role', 'Student');
    }

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }

    public function academicGroups(): HasMany
    {
        return $this->hasMany(AcademicGroup::class);
    }

    public function resources(): HasMany
    {
        return $this->hasMany(AcademicResource::class);
    }

    public function discussionPosts(): HasMany
    {
        return $this->hasMany(DiscussionPost::class);
    }

    public function groupMessages(): HasMany
    {
        return $this->hasMany(GroupMessage::class);
    }

    public function announcements(): HasMany
    {
        return $this->hasMany(Announcement::class);
    }
}
