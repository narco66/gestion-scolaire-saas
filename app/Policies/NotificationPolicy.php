<?php

namespace App\Policies;

use App\Models\Notification;
use App\Models\User;
use App\Policies\Concerns\ChecksRoleOrPermission;

class NotificationPolicy
{
    use ChecksRoleOrPermission;

    public function viewAny(User $user): bool
    {
        return $this->allows(
            $user,
            ['admin', 'direction', 'secretaire', 'enseignant', 'comptable', 'parent', 'eleve'],
            ['notifications.view']
        );
    }

    public function view(User $user, Notification $notification): bool
    {
        return $this->viewAny($user) && $this->ownsNotification($user, $notification);
    }

    public function update(User $user, Notification $notification): bool
    {
        return $this->allows(
            $user,
            ['admin', 'direction', 'secretaire', 'enseignant', 'comptable', 'parent', 'eleve'],
            ['notifications.update']
        ) && $this->ownsNotification($user, $notification);
    }

    public function delete(User $user, Notification $notification): bool
    {
        return $this->allows(
            $user,
            ['admin', 'direction', 'secretaire', 'enseignant', 'comptable', 'parent', 'eleve'],
            ['notifications.delete']
        ) && $this->ownsNotification($user, $notification);
    }

    private function ownsNotification(User $user, Notification $notification): bool
    {
        return (int) $notification->notifiable_id === (int) $user->id
            && $notification->notifiable_type === $user::class;
    }
}
