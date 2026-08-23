<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\TeacherSubject;
use App\Models\User;

class TeacherSubjectPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function create(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function delete(User $user, TeacherSubject $teacherSubject): bool
    {
        return $user->role === UserRole::Admin;
    }
}
