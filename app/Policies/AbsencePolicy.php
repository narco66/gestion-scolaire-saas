<?php

namespace App\Policies;

use App\Models\Absence;
use App\Models\User;
use App\Policies\Concerns\ChecksRoleOrPermission;

class AbsencePolicy
{
    use ChecksRoleOrPermission;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, ['admin', 'direction', 'secretaire', 'enseignant'], ['absences.view']);
    }

    public function view(User $user, Absence $absence): bool
    {
        return $this->viewAny($user) && $this->sameTenant($user, $absence);
    }

    public function create(User $user): bool
    {
        return $this->allows($user, ['admin', 'direction', 'secretaire', 'enseignant'], ['absences.create']);
    }

    public function update(User $user, Absence $absence): bool
    {
        return $this->allows($user, ['admin', 'direction', 'secretaire', 'enseignant'], ['absences.update'])
            && $this->sameTenant($user, $absence);
    }

    public function delete(User $user, Absence $absence): bool
    {
        return $this->allows($user, ['admin'], ['absences.delete']) && $this->sameTenant($user, $absence);
    }

    private function sameTenant(User $user, Absence $absence): bool
    {
        return (int) $user->tenant_id === (int) $absence->tenant_id;
    }
}
