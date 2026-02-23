<?php

namespace App\Policies;

use App\Models\TimetableReplacement;
use App\Models\User;
use App\Policies\Concerns\ChecksRoleOrPermission;

class TimetableReplacementPolicy
{
    use ChecksRoleOrPermission;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, ['admin', 'direction', 'secretaire', 'enseignant'], ['emplois.view']);
    }

    public function view(User $user, TimetableReplacement $replacement): bool
    {
        return $this->viewAny($user) && (int) $user->tenant_id === (int) $replacement->tenant_id;
    }

    public function create(User $user): bool
    {
        return $this->allows($user, ['admin', 'direction', 'secretaire'], ['emplois.create']);
    }

    public function update(User $user, TimetableReplacement $replacement): bool
    {
        return $this->allows($user, ['admin', 'direction', 'secretaire'], ['emplois.update'])
            && (int) $user->tenant_id === (int) $replacement->tenant_id;
    }
}

