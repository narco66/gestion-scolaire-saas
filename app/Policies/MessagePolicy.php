<?php

namespace App\Policies;

use App\Models\Message;
use App\Models\User;
use App\Policies\Concerns\ChecksRoleOrPermission;

class MessagePolicy
{
    use ChecksRoleOrPermission;

    public function viewAny(User $user): bool
    {
        return $this->allows(
            $user,
            ['admin', 'direction', 'secretaire', 'enseignant', 'comptable', 'parent', 'eleve'],
            ['messages.view']
        );
    }

    public function view(User $user, Message $message): bool
    {
        return $this->viewAny($user)
            && (int) $user->tenant_id === (int) $message->tenant_id
            && ((int) $user->id === (int) $message->emetteur_id || (int) $user->id === (int) $message->destinataire_id);
    }

    public function create(User $user): bool
    {
        return $this->allows(
            $user,
            ['admin', 'direction', 'secretaire', 'enseignant', 'comptable', 'parent', 'eleve'],
            ['messages.create']
        );
    }

    public function delete(User $user, Message $message): bool
    {
        return $this->allows(
            $user,
            ['admin', 'direction', 'secretaire', 'enseignant', 'comptable', 'parent', 'eleve'],
            ['messages.delete']
        ) && (int) $user->tenant_id === (int) $message->tenant_id
            && ((int) $user->id === (int) $message->emetteur_id || (int) $user->id === (int) $message->destinataire_id);
    }
}
