<?php

namespace App\Models\Concerns;

use App\Models\University;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Adds university ownership to a model and helpers to scope queries by
 * the acting user's university so that data never leaks across tenants.
 */
trait BelongsToUniversity
{
    public function university(): BelongsTo
    {
        return $this->belongsTo(University::class);
    }

    /**
     * Limit a query to a single university.
     */
    public function scopeForUniversity(Builder $query, ?int $universityId): Builder
    {
        return $query->where($this->getTable().'.university_id', $universityId);
    }

    /**
     * Limit a query to the data the given user is allowed to see.
     * Super Admins (and unauthenticated system calls) see everything;
     * everyone else is restricted to their own university.
     */
    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        if (! $user || $user->isSuperAdmin()) {
            return $query;
        }

        return $query->where($this->getTable().'.university_id', $user->university_id);
    }
}
