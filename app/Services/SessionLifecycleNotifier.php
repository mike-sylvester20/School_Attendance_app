<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\ConfirmationMode;
use App\Enums\NotificationType;
use App\Enums\SessionStatus;
use App\Enums\UserStatus;
use App\Mail\AttendanceWarningMail;
use App\Models\AttendanceLog;
use App\Models\LectureSession;
use App\Models\Student;
use App\Models\SystemNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SessionLifecycleNotifier
{
    public function sessionScheduled(LectureSession $session): int
    {
        $isDeferred = $session->confirmation_mode === ConfirmationMode::Deferred;

        return $this->deliver(
            $session,
            NotificationType::SessionScheduled,
            $isDeferred ? 'Session awaiting confirmation' : 'New session scheduled',
            $isDeferred
                ? 'A lecture session has been created and is awaiting teacher confirmation.'
                : 'A new session has been scheduled.',
        );
    }

    public function sessionConfirmed(LectureSession $session): int
    {
        return $this->deliver(
            $session,
            NotificationType::SessionConfirmed,
            'Session confirmed',
            'Your upcoming lecture session has been confirmed.',
        );
    }

    public function sessionConfirmationReminder(LectureSession $session): int
    {
        $session->loadMissing('teacher.user', 'subject');
        $teacherUserId = $session->teacher?->user_id;

        if (! $teacherUserId) {
            return 0;
        }

        return DB::table('system_notifications')->insertOrIgnore([
            'user_id' => $teacherUserId,
            'sender_id' => null,
            'announcement_id' => null,
            'lecture_session_id' => $session->id,
            'attendance_warning_subject_id' => null,
            'title' => 'Session confirmation required',
            'message' => 'Please confirm your '.$session->subject?->name.' session scheduled for '.$session->scheduled_at?->format('Y-m-d H:i').'.',
            'type' => NotificationType::SessionConfirmationReminder->value,
            'attendance_warning_threshold' => null,
            'is_read' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function sessionCompleted(LectureSession $session): int
    {
        return $this->deliver($session, NotificationType::SessionCompleted, 'Session completed', 'This lecture session has concluded.');
    }

    public function sendAttendanceWarningsForSubject(LectureSession $session): int
    {
        $session->loadMissing('subject');
        $subject = $session->subject;

        if (! $subject) {
            return 0;
        }

        $subjectStudents = $subject->students()->with('user')->get();
        $rows = [];

        foreach ($subjectStudents as $student) {
            if (! $student->user || $student->user->status !== UserStatus::Active) {
                continue;
            }

            $absenceCount = $student->attendanceLogs()
                ->where('status', AttendanceStatus::Absent->value)
                ->whereHas('lectureSession', function ($query) use ($subject): void {
                    $query->where('subject_id', $subject->id)
                        ->where('session_status', SessionStatus::Completed);
                })
                ->count();

            if ($absenceCount < 3) {
                continue;
            }

            $existingMessages = SystemNotification::query()
                ->where('user_id', $student->user_id)
                ->where('type', NotificationType::AttendanceWarning->value)
                ->get(['attendance_warning_subject_id', 'attendance_warning_threshold']);

            $alreadySentThresholds = $existingMessages
                ->where('attendance_warning_subject_id', $subject->id)
                ->pluck('attendance_warning_threshold')
                ->filter()
                ->map(fn (mixed $threshold): int => (int) $threshold)
                ->all();

            $thresholdsToSend = collect(range(3, $absenceCount, 2))
                ->filter(fn (int $threshold): bool => ! in_array($threshold, $alreadySentThresholds, true))
                ->all();

            foreach ($thresholdsToSend as $threshold) {
                try {
                    Mail::to($student->user->email)->queue(new AttendanceWarningMail(
                        $student,
                        $subject->name,
                        $threshold,
                    ));
                } catch (\Throwable $exception) {
                    Log::warning('attendance.warning.email_failed', [
                        'user_id' => $student->user_id,
                        'subject_id' => $subject->id,
                        'absence_count' => $threshold,
                        'exception' => $exception,
                    ]);
                }

                $rows[] = [
                    'user_id' => $student->user_id,
                    'sender_id' => $session->teacher?->user_id,
                    'announcement_id' => null,
                    'lecture_session_id' => null,
                    'attendance_warning_subject_id' => $subject->id,
                    'title' => 'Attendance warning',
                    'message' => 'Your absence count for '.$subject->name.' is '.$threshold.'.',
                    'type' => NotificationType::AttendanceWarning->value,
                    'attendance_warning_threshold' => $threshold,
                    'is_read' => false,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        if ($rows === []) {
            return 0;
        }

        return DB::table('system_notifications')->insertOrIgnore($rows);
    }

    private function deliver(LectureSession $session, NotificationType $type, string $title, string $message): int
    {
        $session->loadMissing('subject', 'teacher.user');
        $teacherUserId = $session->teacher?->user_id;
        $timestamp = now();

        $recipientIds = $session->subject?->students()
            ->whereHas('user', function ($query): void {
                $query->where('status', 'active');
            })
            ->where('students.user_id', '!=', $teacherUserId)
            ->pluck('students.user_id') ?? collect();

        $subjectName = $session->subject?->name ?? 'your subject';
        $sessionDetails = $session->venue.' on '.$session->scheduled_at?->format('Y-m-d H:i');
        $rows = $recipientIds->map(fn (int $userId): array => [
            'user_id' => $userId,
            'sender_id' => $teacherUserId,
            'announcement_id' => null,
            'lecture_session_id' => $session->id,
            'title' => $title,
            'message' => $message.' Subject: '.$subjectName.'. Session: '.$sessionDetails.'.',
            'type' => $type->value,
            'is_read' => false,
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ])->all();

        if ($rows === []) {
            return 0;
        }

        return DB::table('system_notifications')->insertOrIgnore($rows);
    }
}
