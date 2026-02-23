<?php

namespace App\Policies;

use App\Models\Eleve;
use App\Models\User;
use App\Policies\Concerns\ChecksRoleOrPermission;

class ElevePolicy
{
    use ChecksRoleOrPermission;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, ['admin', 'direction', 'secretaire', 'enseignant'], ['eleves.view']);
    }

    public function view(User $user, Eleve $eleve): bool
    {
        return $this->viewAny($user) && $this->sameTenant($user, $eleve);
    }

    public function create(User $user): bool
    {
        return $this->allows($user, ['admin', 'direction', 'secretaire'], ['eleves.create']);
    }

    public function update(User $user, Eleve $eleve): bool
    {
        return $this->allows($user, ['admin', 'direction', 'secretaire'], ['eleves.update'])
            && $this->sameTenant($user, $eleve);
    }

    public function delete(User $user, Eleve $eleve): bool
    {
        return $this->allows($user, ['admin'], ['eleves.delete'])
            && $this->sameTenant($user, $eleve);
    }

    public function restore(User $user, Eleve $eleve): bool
    {
        return $this->delete($user, $eleve);
    }

    public function forceDelete(User $user, Eleve $eleve): bool
    {
        return false;
    }

    private function sameTenant(User $user, Eleve $eleve): bool
    {
        return (int) $user->tenant_id === (int) $eleve->tenant_id;
    }
}
