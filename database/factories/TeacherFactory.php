<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Faculty;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Teacher>
 */
class TeacherFactory extends Factory
{
    protected $model = Teacher::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory()->state([
                'role' => UserRole::Teacher->value,
                'status' => UserStatus::Active->value,
            ]),
            'staff_number' => 'STF'.fake()->unique()->numerify('####'),
            'faculty_id' => Faculty::factory(),
        ];
    }
}
