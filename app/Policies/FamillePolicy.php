<?php

namespace App\Policies;

use App\Models\Famille;
use App\Models\User;
use App\Policies\Concerns\ChecksRoleOrPermission;

class FamillePolicy
{
    use ChecksRoleOrPermission;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, ['admin', 'direction', 'secretaire', 'enseignant'], ['familles.view']);
    }

    public function view(User $user, Famille $famille): bool
    {
        return $this->viewAny($user) && $this->sameTenant($user, $famille);
    }

    public function create(User $user): bool
    {
        return $this->allows($user, ['admin', 'direction', 'secretaire'], ['familles.create']);
    }

    public function update(User $user, Famille $famille): bool
    {
        return $this->allows($user, ['admin', 'direction', 'secretaire'], ['familles.update'])
            && $this->sameTenant($user, $famille);
    }

    public function delete(User $user, Famille $famille): bool
    {
        return $this->allows($user, ['admin'], ['familles.delete']) && $this->sameTenant($user, $famille);
    }

    private function sameTenant(User $user, Famille $famille): bool
    {
        return (int) $user->tenant_id === (int) $famille->tenant_id;
    }
}
