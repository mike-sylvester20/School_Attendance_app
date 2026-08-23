<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\AnnouncementCategory;
use App\Models\BroadcastAnnouncement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BroadcastAnnouncement>
 */
class BroadcastAnnouncementFactory extends Factory
{
    protected $model = BroadcastAnnouncement::class;

    public function definition(): array
    {
        return [
            'teacher_id' => null,
            'subject_id' => null,
            'lecture_session_id' => null,
            'title' => fake()->sentence(4),
            'category' => fake()->randomElement([
                AnnouncementCategory::SessionUpdate->value,
                AnnouncementCategory::Quiz->value,
                AnnouncementCategory::Exam->value,
                AnnouncementCategory::GeneralNotice->value,
            ]),
            'content' => fake()->paragraph(3),
        ];
    }
}
