<?php

namespace App\Policies;

use App\Models\Programme;
use App\Models\User;
use App\Policies\Concerns\ChecksRoleOrPermission;

class ProgrammePolicy
{
    use ChecksRoleOrPermission;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, ['admin', 'direction', 'secretaire', 'enseignant'], ['programmes.view']);
    }

    public function view(User $user, Programme $programme): bool
    {
        return $this->viewAny($user) && $this->sameTenant($user, $programme);
    }

    public function create(User $user): bool
    {
        return $this->allows($user, ['admin', 'direction', 'secretaire'], ['programmes.create']);
    }

    public function update(User $user, Programme $programme): bool
    {
        return $this->allows($user, ['admin', 'direction', 'secretaire'], ['programmes.update'])
            && $this->sameTenant($user, $programme);
    }

    public function delete(User $user, Programme $programme): bool
    {
        return $this->allows($user, ['admin'], ['programmes.delete'])
            && $this->sameTenant($user, $programme);
    }

    private function sameTenant(User $user, Programme $programme): bool
    {
        return (int) $user->tenant_id === (int) $programme->tenant_id;
    }
}
