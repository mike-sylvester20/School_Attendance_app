<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Course;
use App\Models\Subject;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subject>
 */
class SubjectFactory extends Factory
{
    protected $model = Subject::class;

    public function definition(): array
    {
        return [
            'course_id' => Course::factory(),
            'name' => fake()->unique()->sentence(2),
            'code' => strtoupper(fake()->unique()->bothify('SUB###')),
        ];
    }
}
