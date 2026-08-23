<?php

declare(strict_types=1);

namespace App\Enums;

enum NotificationType: string
{
    case AttendanceWarning = 'attendance_warning';
    case AdminBroadcast = 'admin_broadcast';
    case AccountNotice = 'account_notice';
    case SubjectAssigned = 'subject_assigned';
    case SubjectEnrolled = 'subject_enrolled';
    case SessionScheduled = 'session_scheduled';
    case SessionCompleted = 'session_completed';
    case SessionConfirmed = 'session_confirmed';
    case SessionConfirmationReminder = 'session_confirmation_reminder';

    public function label(): string
    {
        return match ($this) {
            self::AttendanceWarning => 'Attendance Warning',
            self::AdminBroadcast => 'Admin Broadcast',
            self::AccountNotice => 'Account Notice',
            self::SubjectAssigned => 'Subject Assigned',
            self::SubjectEnrolled => 'Subject Enrolled',
            self::SessionScheduled => 'Session Scheduled',
            self::SessionCompleted => 'Session Completed',
            self::SessionConfirmed => 'Session Confirmed',
            self::SessionConfirmationReminder => 'Session Confirmation Reminder',
        };
    }
}
