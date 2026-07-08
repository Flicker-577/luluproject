<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUniversity;
use Database\Factories\CourseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['university_id', 'code', 'name', 'department', 'level', 'is_active'])]
class Course extends Model
{
    /** @use HasFactory<CourseFactory> */
    use BelongsToUniversity, HasFactory;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function academicGroup(): HasOne
    {
        return $this->hasOne(AcademicGroup::class);
    }
}
