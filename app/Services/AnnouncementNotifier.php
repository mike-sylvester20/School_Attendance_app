<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\NotificationType;
use App\Models\BroadcastAnnouncement;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AnnouncementNotifier
{
    public function deliver(BroadcastAnnouncement $announcement, User $sender): int
    {
        $recipientIds = $this->recipientIds($announcement, $sender);
        $timestamp = now();

        $rows = $recipientIds->map(fn (int $userId): array => [
            'user_id' => $userId,
            'sender_id' => $sender->id,
            'announcement_id' => $announcement->id,
            'title' => $announcement->title,
            'message' => $announcement->content,
            'type' => NotificationType::AdminBroadcast->value,
            'is_read' => false,
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ])->all();

        if ($rows === []) {
            return 0;
        }

        return DB::table('system_notifications')->insertOrIgnore($rows);
    }

    private function recipientIds(BroadcastAnnouncement $announcement, User $sender)
    {
        if ($announcement->subject_id === null && $announcement->lecture_session_id === null) {
            return User::query()
                ->where('status', 'active')
                ->whereKeyNot($sender->id)
                ->pluck('id');
        }

        $announcement->loadMissing('subject', 'lectureSession.subject');
        $subject = $announcement->subject ?? $announcement->lectureSession?->subject;

        if (! $subject) {
            return collect();
        }

        return $subject->students()
            ->whereHas('user', function ($query): void {
                $query->where('status', 'active');
            })
            ->where('students.user_id', '!=', $sender->id)
            ->pluck('students.user_id');
    }
}
