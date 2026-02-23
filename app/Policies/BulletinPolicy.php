<?php

namespace App\Policies;

use App\Models\Bulletin;
use App\Models\User;
use App\Policies\Concerns\ChecksRoleOrPermission;

class BulletinPolicy
{
    use ChecksRoleOrPermission;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, ['admin', 'direction', 'secretaire', 'enseignant'], ['bulletins.view']);
    }

    public function view(User $user, Bulletin $bulletin): bool
    {
        return $this->viewAny($user) && (int) $user->tenant_id === (int) $bulletin->tenant_id;
    }

    public function create(User $user): bool
    {
        return $this->allows($user, ['admin', 'direction', 'enseignant'], ['bulletins.create']);
    }

    public function update(User $user, Bulletin $bulletin): bool
    {
        return $this->allows($user, ['admin', 'direction', 'enseignant'], ['bulletins.update'])
            && (int) $user->tenant_id === (int) $bulletin->tenant_id;
    }

    public function delete(User $user, Bulletin $bulletin): bool
    {
        return $this->allows($user, ['admin'], ['bulletins.delete'])
            && (int) $user->tenant_id === (int) $bulletin->tenant_id;
    }
}
