<?php

namespace App\Policies;

use App\Models\Salle;
use App\Models\User;
use App\Policies\Concerns\ChecksRoleOrPermission;

class SallePolicy
{
    use ChecksRoleOrPermission;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, ['admin', 'direction', 'secretaire', 'enseignant'], ['salles.view']);
    }

    public function view(User $user, Salle $salle): bool
    {
        return $this->viewAny($user) && $this->sameTenant($user, $salle);
    }

    public function create(User $user): bool
    {
        return $this->allows($user, ['admin', 'direction', 'secretaire'], ['salles.create']);
    }

    public function update(User $user, Salle $salle): bool
    {
        return $this->allows($user, ['admin', 'direction', 'secretaire'], ['salles.update'])
            && $this->sameTenant($user, $salle);
    }

    public function delete(User $user, Salle $salle): bool
    {
        return $this->allows($user, ['admin'], ['salles.delete']) && $this->sameTenant($user, $salle);
    }

    private function sameTenant(User $user, Salle $salle): bool
    {
        return (int) $user->tenant_id === (int) $salle->tenant_id;
    }
}
