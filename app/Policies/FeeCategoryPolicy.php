<?php

namespace App\Policies;

use App\Models\FeeCategory;
use App\Models\User;
use App\Policies\Concerns\ChecksRoleOrPermission;

class FeeCategoryPolicy
{
    use ChecksRoleOrPermission;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, ['admin', 'direction', 'comptable'], ['fees.view']);
    }

    public function view(User $user, FeeCategory $feeCategory): bool
    {
        return $this->viewAny($user) && (int) $user->tenant_id === (int) $feeCategory->tenant_id;
    }

    public function create(User $user): bool
    {
        return $this->allows($user, ['admin', 'direction', 'comptable'], ['fees.manage']);
    }

    public function update(User $user, FeeCategory $feeCategory): bool
    {
        return $this->create($user) && (int) $user->tenant_id === (int) $feeCategory->tenant_id;
    }

    public function delete(User $user, FeeCategory $feeCategory): bool
    {
        return $user->hasAnyRole(['admin', 'direction']) && (int) $user->tenant_id === (int) $feeCategory->tenant_id;
    }
}

