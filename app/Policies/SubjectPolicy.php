<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Subject;
use App\Models\User;

class SubjectPolicy
{
    /**
     * Determine if a user can view any subjects.
     * Only admins can view the full list of subjects.
     */
    public function viewAny(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }

    /**
     * Determine if a user can view a subject.
     * - Admin: can view any subject
     * - Teacher: can view subjects assigned to them
     * - Student: can view subjects they are enrolled in
     */
    public function view(User $user, Subject $subject): bool
    {
        // Admin can view any subject
        if ($user->role === UserRole::Admin) {
            return true;
        }

        // Teacher can view subjects they are assigned to
        if ($user->role === UserRole::Teacher) {
            $teacher = $user->teacher;
            if (! $teacher) {
                return false;
            }

            return $teacher->assignedSubjects()
                ->where('subject_id', $subject->id)
                ->exists();
        }

        // Student can view subjects they are enrolled in
        if ($user->role === UserRole::Student) {
            $student = $user->student;
            if (! $student) {
                return false;
            }

            return $student->subjects()
                ->where('subject_id', $subject->id)
                ->exists();
        }

        return false;
    }

    /**
     * Determine if a user can create subjects.
     * Only admins can create subjects.
     */
    public function create(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }

    /**
     * Determine if a user can update a subject.
     * Only admins can update subjects.
     */
    public function update(User $user, Subject $subject): bool
    {
        return $user->role === UserRole::Admin;
    }

    /**
     * Determine if a user can delete a subject.
     * Only admins can delete subjects.
     */
    public function delete(User $user, Subject $subject): bool
    {
        return $user->role === UserRole::Admin;
    }
}
