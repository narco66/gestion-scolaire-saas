<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Utilisateur;
use App\Policies\Concerns\ChecksRoleOrPermission;

class UtilisateurPolicy
{
    use ChecksRoleOrPermission;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, ['admin', 'direction'], ['utilisateurs.view']);
    }

    public function view(User $user, Utilisateur $utilisateur): bool
    {
        return $this->viewAny($user) && (int) $user->tenant_id === (int) $utilisateur->tenant_id;
    }

    public function create(User $user): bool
    {
        return $this->allows($user, ['admin', 'direction'], ['utilisateurs.create']);
    }

    public function update(User $user, Utilisateur $utilisateur): bool
    {
        return $this->allows($user, ['admin', 'direction'], ['utilisateurs.update'])
            && (int) $user->tenant_id === (int) $utilisateur->tenant_id;
    }

    public function delete(User $user, Utilisateur $utilisateur): bool
    {
        return $this->allows($user, ['admin'], ['utilisateurs.delete'])
            && (int) $user->tenant_id === (int) $utilisateur->tenant_id;
    }
}
