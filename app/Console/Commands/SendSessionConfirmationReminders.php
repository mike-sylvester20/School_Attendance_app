<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\ConfirmationMode;
use App\Enums\VerificationStatus;
use App\Models\LectureSession;
use App\Services\SessionLifecycleNotifier;
use Illuminate\Console\Command;

class SendSessionConfirmationReminders extends Command
{
    protected $signature = 'sessions:send-confirmation-reminders';

    protected $description = 'Notify teachers about deferred sessions needing confirmation';

    public function handle(SessionLifecycleNotifier $notifier): int
    {
        $now = now();
        $sessions = LectureSession::query()
            ->where('verification_status', VerificationStatus::Pending->value)
            ->where('confirmation_mode', ConfirmationMode::Deferred->value)
            ->whereNull('reminder_sent_at')
            ->whereBetween('scheduled_at', [$now->copy()->addHours(23), $now->copy()->addHours(25)])
            ->get();

        foreach ($sessions as $session) {
            $notifier->sessionConfirmationReminder($session);
            $session->update(['reminder_sent_at' => now()]);
        }

        $this->info('Processed '.$sessions->count().' session confirmation reminder(s).');

        return self::SUCCESS;
    }
}