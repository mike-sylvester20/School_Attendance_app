<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeacherSubject;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TeacherSubject>
 */
class TeacherSubjectFactory extends Factory
{
    protected $model = TeacherSubject::class;

    public function definition(): array
    {
        return [
            'teacher_id' => Teacher::factory(),
            'subject_id' => Subject::factory(),
        ];
    }
}
