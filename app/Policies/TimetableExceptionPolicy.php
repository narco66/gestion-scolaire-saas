<?php

namespace App\Policies;

use App\Models\TimetableException;
use App\Models\User;
use App\Policies\Concerns\ChecksRoleOrPermission;

class TimetableExceptionPolicy
{
    use ChecksRoleOrPermission;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, ['admin', 'direction', 'secretaire', 'enseignant'], ['emplois.view']);
    }

    public function view(User $user, TimetableException $exception): bool
    {
        return $this->viewAny($user) && (int) $user->tenant_id === (int) $exception->tenant_id;
    }

    public function create(User $user): bool
    {
        return $this->allows($user, ['admin', 'direction', 'secretaire'], ['emplois.create']);
    }

    public function update(User $user, TimetableException $exception): bool
    {
        return $this->allows($user, ['admin', 'direction', 'secretaire'], ['emplois.update'])
            && (int) $user->tenant_id === (int) $exception->tenant_id;
    }
}

