<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\BroadcastAnnouncement;
use App\Models\User;

class BroadcastAnnouncementPolicy
{
    /**
     * Determine if a user can view an announcement.
     * - Admin: can view any announcement
     * - Teacher: can view announcements they created or announcements for subjects/sessions they teach
     * - Student: can view announcements for subjects/sessions they are enrolled in
     */
    public function view(User $user, BroadcastAnnouncement $announcement): bool
    {
        if ($announcement->subject_id === null && $announcement->lecture_session_id === null) {
            return true;
        }

        // Admin can view any announcement
        if ($user->role === UserRole::Admin) {
            return true;
        }

        // Teacher can view their own announcements
        if ($user->role === UserRole::Teacher) {
            $teacher = $user->teacher;
            if (! $teacher) {
                return false;
            }

            // Can view if they created it
            if ($announcement->teacher_id === $teacher->id) {
                return true;
            }

            // Can view announcements for subjects they teach
            if ($announcement->subject_id) {
                $isAssigned = $teacher->assignedSubjects()
                    ->where('subject_id', $announcement->subject_id)
                    ->exists();
                if ($isAssigned) {
                    return true;
                }
            }

            // Can view announcements for sessions they teach
            if ($announcement->lecture_session_id) {
                if ($announcement->lectureSession->teacher_id === $teacher->id) {
                    return true;
                }
            }

            return false;
        }

        // Student can view announcements for enrolled subjects/sessions
        if ($user->role === UserRole::Student) {
            $student = $user->student;
            if (! $student) {
                return false;
            }

            // Can view announcements for subjects they are enrolled in
            if ($announcement->subject_id) {
                $isEnrolled = $student->subjects()
                    ->where('subject_id', $announcement->subject_id)
                    ->exists();
                if ($isEnrolled) {
                    return true;
                }
            }

            // Can view announcements for sessions of subjects they are enrolled in
            if ($announcement->lecture_session_id) {
                $isEnrolled = $student->subjects()
                    ->where('subject_id', $announcement->lectureSession->subject_id)
                    ->exists();
                if ($isEnrolled) {
                    return true;
                }
            }

            return false;
        }

        return false;
    }

    /**
     * Determine if a user can create an announcement.
     * Only teachers can create announcements (for subjects/sessions they teach).
     */
    public function create(User $user): bool
    {
        return in_array($user->role, [UserRole::Admin, UserRole::Teacher], true)
            && ($user->role === UserRole::Admin || $user->teacher !== null);
    }

    /**
     * Determine if a user can update an announcement.
     * Only the teacher who created it (and admins) can update.
     */
    public function update(User $user, BroadcastAnnouncement $announcement): bool
    {
        if ($user->role === UserRole::Admin) {
            return true;
        }

        if ($user->role === UserRole::Teacher) {
            $teacher = $user->teacher;
            if (! $teacher) {
                return false;
            }

            return $announcement->teacher_id === $teacher->id;
        }

        return false;
    }

    /**
     * Determine if a user can delete an announcement.
     * Only the teacher who created it (and admins) can delete.
     */
    public function delete(User $user, BroadcastAnnouncement $announcement): bool
    {
        if ($user->role === UserRole::Admin) {
            return true;
        }

        if ($user->role === UserRole::Teacher) {
            $teacher = $user->teacher;
            if (! $teacher) {
                return false;
            }

            return $announcement->teacher_id === $teacher->id;
        }

        return false;
    }
}
