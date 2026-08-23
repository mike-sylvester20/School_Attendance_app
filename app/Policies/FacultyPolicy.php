<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Faculty;
use App\Models\User;

class FacultyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function view(User $user, Faculty $faculty): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function create(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function update(User $user, Faculty $faculty): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function delete(User $user, Faculty $faculty): bool
    {
        return $user->role === UserRole::Admin;
    }
}
