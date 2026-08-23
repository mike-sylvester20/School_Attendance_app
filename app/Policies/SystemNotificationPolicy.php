<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\SystemNotification;
use App\Models\User;

class SystemNotificationPolicy
{
    /**
     * Determine if a user can view a notification.
     * A user can only view notifications sent to them.
     */
    public function view(User $user, SystemNotification $notification): bool
    {
        // User can only view notifications sent to them
        return $notification->user_id === $user->id;
    }

    /**
     * Determine if a user can mark a notification as read.
     * A user can only mark their own notifications as read.
     */
    public function markAsRead(User $user, SystemNotification $notification): bool
    {
        return $notification->user_id === $user->id;
    }

    /**
     * Determine if a user can delete a notification.
     * A user can delete their own notifications, or admins can delete any.
     */
    public function delete(User $user, SystemNotification $notification): bool
    {
        if ($user->role === UserRole::Admin) {
            return true;
        }

        return $notification->user_id === $user->id;
    }
}
