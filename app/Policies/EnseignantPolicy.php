<?php

namespace App\Policies;

use App\Models\Enseignant;
use App\Models\User;
use App\Policies\Concerns\ChecksRoleOrPermission;

class EnseignantPolicy
{
    use ChecksRoleOrPermission;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, ['admin', 'direction', 'secretaire'], ['enseignants.view']);
    }

    public function view(User $user, Enseignant $enseignant): bool
    {
        return $this->viewAny($user) && $this->sameTenant($user, $enseignant);
    }

    public function create(User $user): bool
    {
        return $this->allows($user, ['admin', 'direction'], ['enseignants.create']);
    }

    public function update(User $user, Enseignant $enseignant): bool
    {
        return $this->allows($user, ['admin', 'direction'], ['enseignants.update'])
            && $this->sameTenant($user, $enseignant);
    }

    public function delete(User $user, Enseignant $enseignant): bool
    {
        return $this->allows($user, ['admin'], ['enseignants.delete'])
            && $this->sameTenant($user, $enseignant);
    }

    private function sameTenant(User $user, Enseignant $enseignant): bool
    {
        return (int) $user->tenant_id === (int) $enseignant->tenant_id;
    }
}
