<?php

namespace App\Policies;

use App\Models\Ressource;
use App\Models\User;
use App\Policies\Concerns\ChecksRoleOrPermission;

class RessourcePolicy
{
    use ChecksRoleOrPermission;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, ['admin', 'direction', 'secretaire', 'enseignant'], ['ressources.view']);
    }

    public function view(User $user, Ressource $ressource): bool
    {
        return $this->viewAny($user) && $this->sameTenant($user, $ressource);
    }

    public function create(User $user): bool
    {
        return $this->allows($user, ['admin', 'direction', 'secretaire'], ['ressources.create']);
    }

    public function update(User $user, Ressource $ressource): bool
    {
        return $this->allows($user, ['admin', 'direction', 'secretaire'], ['ressources.update'])
            && $this->sameTenant($user, $ressource);
    }

    public function delete(User $user, Ressource $ressource): bool
    {
        return $this->allows($user, ['admin'], ['ressources.delete'])
            && $this->sameTenant($user, $ressource);
    }

    private function sameTenant(User $user, Ressource $ressource): bool
    {
        return (int) $user->tenant_id === (int) $ressource->tenant_id;
    }
}
