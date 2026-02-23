<?php

namespace App\Policies;

use App\Models\Classe;
use App\Models\User;
use App\Policies\Concerns\ChecksRoleOrPermission;

class ClassePolicy
{
    use ChecksRoleOrPermission;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, ['admin', 'direction', 'secretaire', 'enseignant'], ['classes.view']);
    }

    public function view(User $user, Classe $classe): bool
    {
        return $this->viewAny($user) && $this->sameTenant($user, $classe);
    }

    public function create(User $user): bool
    {
        return $this->allows($user, ['admin', 'direction', 'secretaire'], ['classes.create']);
    }

    public function update(User $user, Classe $classe): bool
    {
        return $this->allows($user, ['admin', 'direction', 'secretaire'], ['classes.update'])
            && $this->sameTenant($user, $classe);
    }

    public function delete(User $user, Classe $classe): bool
    {
        return $this->allows($user, ['admin'], ['classes.delete'])
            && $this->sameTenant($user, $classe);
    }

    public function restore(User $user, Classe $classe): bool
    {
        return $this->delete($user, $classe);
    }

    public function forceDelete(User $user, Classe $classe): bool
    {
        return false;
    }

    private function sameTenant(User $user, Classe $classe): bool
    {
        return (int) $user->tenant_id === (int) $classe->tenant_id;
    }
}
