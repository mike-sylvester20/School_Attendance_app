<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\NotificationType;
use App\Models\SystemNotification;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SystemNotification>
 */
class SystemNotificationFactory extends Factory
{
    protected $model = SystemNotification::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'sender_id' => null,
            'title' => fake()->sentence(4),
            'message' => fake()->paragraph(),
            'type' => fake()->randomElement([
                NotificationType::AttendanceWarning->value,
                NotificationType::AdminBroadcast->value,
                NotificationType::AccountNotice->value,
            ]),
            'is_read' => false,
        ];
    }
}
