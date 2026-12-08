<?php

namespace App\Policies;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class NotificationPolicy
{
    /**
     * Menentukan apakah pengguna berhak melihat notifikasi ini.
     */
    public function view(User $user, Notification $notification): bool|Response
    {
        return (int) $notification->user_id === (int) $user->id
            ? true
            : Response::deny('You do not have permission to access this notification.');
    }

    /**
     * Menentukan apakah pengguna berhak memperbarui notifikasi ini (misal: menandai sudah dibaca).
     */
    public function update(User $user, Notification $notification): bool|Response
    {
        return (int) $notification->user_id === (int) $user->id
            ? true
            : Response::deny('You do not have permission to modify this notification.');
    }
}
