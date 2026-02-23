<?php

namespace App\Policies;

use App\Models\EmploiDuTemps;
use App\Models\User;
use App\Policies\Concerns\ChecksRoleOrPermission;

class EmploiDuTempsPolicy
{
    use ChecksRoleOrPermission;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, ['admin', 'direction', 'secretaire', 'enseignant'], ['emplois.view']);
    }

    public function view(User $user, EmploiDuTemps $emploi): bool
    {
        return $this->viewAny($user) && $this->sameTenant($user, $emploi);
    }

    public function create(User $user): bool
    {
        return $this->allows($user, ['admin', 'direction', 'secretaire'], ['emplois.create']);
    }

    public function update(User $user, EmploiDuTemps $emploi): bool
    {
        return $this->allows($user, ['admin', 'direction', 'secretaire'], ['emplois.update'])
            && $this->sameTenant($user, $emploi);
    }

    public function delete(User $user, EmploiDuTemps $emploi): bool
    {
        return $this->allows($user, ['admin'], ['emplois.delete']) && $this->sameTenant($user, $emploi);
    }

    private function sameTenant(User $user, EmploiDuTemps $emploi): bool
    {
        return (int) $user->tenant_id === (int) $emploi->tenant_id;
    }
}
