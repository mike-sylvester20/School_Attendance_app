<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\SessionStatus;
use App\Enums\ConfirmationMode;
use App\Enums\VerificationStatus;
use App\Models\LectureSession;
use App\Models\Subject;
use App\Models\Teacher;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LectureSession>
 */
class LectureSessionFactory extends Factory
{
    protected $model = LectureSession::class;

    public function definition(): array
    {
        $confirmationMode = fake()->randomElement(ConfirmationMode::cases());

        return [
            'subject_id' => Subject::factory(),
            'teacher_id' => Teacher::factory(),
            'venue' => fake()->randomElement(['Room A-101', 'Room B-204', 'Lab 3', 'Lecture Hall 2']),
            'scheduled_at' => now()->addDays(rand(1, 10)),
            'confirmation_mode' => $confirmationMode->value,
            'verification_status' => $confirmationMode === ConfirmationMode::Immediate
                ? VerificationStatus::Verified->value
                : VerificationStatus::Pending->value,
            'session_status' => fake()->randomElement([SessionStatus::Scheduled->value, SessionStatus::ScanningActive->value, SessionStatus::Completed->value]),
            'verified_at' => null,
            'scanning_started_at' => null,
            'scanning_ended_at' => null,
        ];
    }
}
