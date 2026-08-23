<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\LectureSession;
use App\Models\Subject;
use App\Models\User;

class LectureSessionPolicy
{
    /**
     * Determine if a user can view a lecture session.
     * - Admin: can view any session
     * - Teacher: can view sessions they created
     * - Student: can view sessions for subjects they are enrolled in
     */
    public function view(User $user, LectureSession $session): bool
    {
        // Admin can view any session
        if ($user->role === UserRole::Admin) {
            return true;
        }

        // Teacher can view sessions they created
        if ($user->role === UserRole::Teacher) {
            $teacher = $user->teacher;
            if (! $teacher) {
                return false;
            }

            return $session->teacher_id === $teacher->id;
        }

        // Student can view sessions for subjects they are enrolled in
        if ($user->role === UserRole::Student) {
            $student = $user->student;
            if (! $student) {
                return false;
            }

            return $student->subjects()
                ->where('subject_id', $session->subject_id)
                ->exists();
        }

        return false;
    }

    /**
     * Determine if a user can create a lecture session.
     * Only teachers can create sessions, and only for subjects they are assigned to.
     */
    public function create(User $user, Subject $subject): bool
    {
        if ($user->role !== UserRole::Teacher) {
            return false;
        }

        $teacher = $user->teacher;
        if (! $teacher) {
            return false;
        }

        // Verify teacher is assigned to this subject
        return $teacher->assignedSubjects()
            ->where('subject_id', $subject->id)
            ->exists();
    }

    /**
     * Determine if a user can update a lecture session.
     * Only the teacher who created it (and admins) can update.
     */
    public function update(User $user, LectureSession $session): bool
    {
        if ($user->role === UserRole::Admin) {
            return true;
        }

        if ($user->role === UserRole::Teacher) {
            $teacher = $user->teacher;
            if (! $teacher) {
                return false;
            }

            return $session->teacher_id === $teacher->id;
        }

        return false;
    }

    /**
     * Determine if a user can delete a lecture session.
     * Only the teacher who created it (and admins) can delete.
     */
    public function delete(User $user, LectureSession $session): bool
    {
        if ($user->role === UserRole::Admin) {
            return true;
        }

        if ($user->role === UserRole::Teacher) {
            $teacher = $user->teacher;
            if (! $teacher) {
                return false;
            }

            return $session->teacher_id === $teacher->id;
        }

        return false;
    }

    /**
     * Determine if a user can start attendance scanning for a session.
     * Only the teacher who created it can start scanning.
     */
    public function startScanning(User $user, LectureSession $session): bool
    {
        if ($user->role !== UserRole::Teacher) {
            return false;
        }

        $teacher = $user->teacher;
        if (! $teacher) {
            return false;
        }

        return $session->teacher_id === $teacher->id;
    }

    public function confirm(User $user, LectureSession $session): bool
    {
        return $user->role === UserRole::Teacher
            && $user->teacher?->id === $session->teacher_id;
    }

    /**
     * Determine if a user can stop attendance scanning for a session.
     * Only the teacher who created it can stop scanning.
     */
    public function stopScanning(User $user, LectureSession $session): bool
    {
        if ($user->role !== UserRole::Teacher) {
            return false;
        }

        $teacher = $user->teacher;
        if (! $teacher) {
            return false;
        }

        return $session->teacher_id === $teacher->id;
    }
}
