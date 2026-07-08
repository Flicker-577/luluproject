<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password', 'university_id', 'course_id', 'reg_number', 'course', 'year', 'class_group', 'role', 'access_status', 'avatar', 'bio'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'Super Admin';
    }

    public function isUniversityAdmin(): bool
    {
        return $this->role === 'Admin';
    }

    /**
     * True for both Super Admins and University Admins.
     */
    public function isAdmin(): bool
    {
        return in_array($this->role, ['Admin', 'Super Admin'], true);
    }

    public function isStudent(): bool
    {
        return $this->role === 'Student';
    }

    public function university(): BelongsTo
    {
        return $this->belongsTo(University::class);
    }

    public function courseRecord(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    public function academicGroups(): BelongsToMany
    {
        return $this->belongsToMany(AcademicGroup::class, 'academic_group_user')
            ->withPivot(['left_at', 'last_read_at'])
            ->withTimestamps();
    }

    public function groupMessages(): HasMany
    {
        return $this->hasMany(GroupMessage::class);
    }

    public function uploadedResources(): HasMany
    {
        return $this->hasMany(AcademicResource::class);
    }

    public function discussionPosts(): HasMany
    {
        return $this->hasMany(DiscussionPost::class);
    }

    public function discussionComments(): HasMany
    {
        return $this->hasMany(DiscussionComment::class);
    }
}
