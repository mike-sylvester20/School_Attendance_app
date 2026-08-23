<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\SubjectEnrollment;
use App\Models\User;

class SubjectEnrollmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function create(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function delete(User $user, SubjectEnrollment $enrollment): bool
    {
        return $user->role === UserRole::Admin;
    }
}
