<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectEnrollment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SubjectEnrollment>
 */
class SubjectEnrollmentFactory extends Factory
{
    protected $model = SubjectEnrollment::class;

    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'subject_id' => Subject::factory(),
        ];
    }
}
