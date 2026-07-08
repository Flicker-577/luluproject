<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUniversity;
use Database\Factories\AcademicGroupFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['university_id', 'course_id', 'created_by', 'name', 'code', 'description', 'study_year', 'type', 'joined', 'accent'])]
class AcademicGroup extends Model
{
    /** @use HasFactory<AcademicGroupFactory> */
    use BelongsToUniversity, HasFactory;

    protected function casts(): array
    {
        return [
            'study_year' => 'integer',
            'joined' => 'boolean',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'academic_group_user')
            ->withPivot(['left_at', 'last_read_at'])
            ->withTimestamps();
    }

    public function activeMembers(): BelongsToMany
    {
        return $this->members()->wherePivotNull('left_at');
    }

    public function linkedClassGroups(): BelongsToMany
    {
        return $this->belongsToMany(
            AcademicGroup::class,
            'community_class_groups',
            'community_id',
            'class_group_id',
        )->withTimestamps();
    }

    public function communities(): BelongsToMany
    {
        return $this->belongsToMany(
            AcademicGroup::class,
            'community_class_groups',
            'class_group_id',
            'community_id',
        )->withTimestamps();
    }

    public function messages(): HasMany
    {
        return $this->hasMany(GroupMessage::class);
    }

    public function resources(): HasMany
    {
        return $this->hasMany(AcademicResource::class);
    }

    public function announcements(): HasMany
    {
        return $this->hasMany(Announcement::class);
    }

    public function discussionPosts(): HasMany
    {
        return $this->hasMany(DiscussionPost::class);
    }

    public function scopeClassGroups(Builder $query): Builder
    {
        return $query->where('type', 'class');
    }

    public function scopeCommunities(Builder $query): Builder
    {
        return $query->where('type', 'community');
    }

    public function isCommunity(): bool
    {
        return $this->type === 'community';
    }
}
