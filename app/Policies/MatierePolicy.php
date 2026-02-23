<?php

namespace App\Policies;

use App\Models\Matiere;
use App\Models\User;
use App\Policies\Concerns\ChecksRoleOrPermission;

class MatierePolicy
{
    use ChecksRoleOrPermission;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, ['admin', 'direction', 'secretaire', 'enseignant'], ['matieres.view']);
    }

    public function view(User $user, Matiere $matiere): bool
    {
        return $this->viewAny($user) && $this->sameTenant($user, $matiere);
    }

    public function create(User $user): bool
    {
        return $this->allows($user, ['admin', 'direction', 'secretaire'], ['matieres.create']);
    }

    public function update(User $user, Matiere $matiere): bool
    {
        return $this->allows($user, ['admin', 'direction', 'secretaire'], ['matieres.update'])
            && $this->sameTenant($user, $matiere);
    }

    public function delete(User $user, Matiere $matiere): bool
    {
        return $this->allows($user, ['admin'], ['matieres.delete'])
            && $this->sameTenant($user, $matiere);
    }

    private function sameTenant(User $user, Matiere $matiere): bool
    {
        return (int) $user->tenant_id === (int) $matiere->tenant_id;
    }
}
