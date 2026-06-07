<?php

namespace Database\Factories;

use App\Models\AcademicGroup;
use App\Models\Course;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AcademicGroup>
 */
class AcademicGroupFactory extends Factory
{
    public function definition(): array
    {
        return [
            'course_id' => Course::factory(),
            'name' => fake()->words(3, true),
            'code' => strtoupper(fake()->unique()->bothify('???-Y#')),
            'description' => fake()->sentence(),
            'study_year' => fake()->numberBetween(1, 4),
            'type' => 'class',
            'joined' => true,
            'accent' => 'primary',
        ];
    }
}
