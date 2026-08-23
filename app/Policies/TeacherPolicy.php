<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Teacher;
use App\Models\User;

class TeacherPolicy
{
    /**
     * Determine if a user can view a teacher's profile.
     * Admins can view any, teachers can only view their own.
     */
    public function view(User $user, Teacher $teacher): bool
    {
        // Admin can view any teacher
        if ($user->role === UserRole::Admin) {
            return true;
        }

        // Teacher can only view their own profile
        if ($user->role === UserRole::Teacher) {
            return $user->teacher?->id === $teacher->id;
        }

        // Students cannot view teacher profiles
        return false;
    }

    /**
     * Determine if a user can update a teacher's profile.
     */
    public function update(User $user, Teacher $teacher): bool
    {
        // Only admins or the teacher themselves can update
        if ($user->role === UserRole::Admin) {
            return true;
        }

        if ($user->role === UserRole::Teacher) {
            return $user->teacher?->id === $teacher->id;
        }

        return false;
    }
}
