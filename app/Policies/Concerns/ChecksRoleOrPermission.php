<?php

namespace App\Policies\Concerns;

use App\Models\User;

trait ChecksRoleOrPermission
{
    protected function allows(User $user, array $roles, array $permissions = []): bool
    {
        if ($user->hasAnyRole($roles)) {
            return true;
        }

        foreach ($permissions as $permission) {
            if ($user->can($permission)) {
                return true;
            }
        }

        return false;
    }
}
