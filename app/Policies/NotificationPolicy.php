<?php

namespace App\Policies;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class NotificationPolicy
{
    /**
     * Determine whether the user can view the notification.
     */
    public function view(User $user, Notification $notification): bool|Response
    {
        return (int) $notification->user_id === (int) $user->id
            ? true
            : Response::deny('You do not have permission to access this notification.');
    }

    /**
     * Determine whether the user can update the notification (e.g. mark as read).
     */
    public function update(User $user, Notification $notification): bool|Response
    {
        return (int) $notification->user_id === (int) $user->id
            ? true
            : Response::deny('You do not have permission to modify this notification.');
    }
}
