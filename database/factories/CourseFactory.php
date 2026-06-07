<?php

namespace Database\Factories;

use App\Models\Course;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Course>
 */
class CourseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->bothify('???-###')),
            'name' => fake()->words(3, true),
            'department' => fake()->randomElement(['Computing', 'Business', 'Engineering', 'Health Sciences']),
            'level' => fake()->randomElement(['Certificate', 'Diploma', 'Bachelor', 'Masters']),
            'is_active' => true,
        ];
    }
}
