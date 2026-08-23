<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\AttendanceStatus;
use App\Models\AttendanceLog;
use App\Models\LectureSession;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AttendanceLog>
 */
class AttendanceLogFactory extends Factory
{
    protected $model = AttendanceLog::class;

    public function definition(): array
    {
        return [
            'lecture_session_id' => LectureSession::factory(),
            'student_id' => Student::factory(),
            'status' => fake()->randomElement([
                AttendanceStatus::Present->value,
                AttendanceStatus::Absent->value,
            ]),
            'scanned_at' => now(),
        ];
    }
}
