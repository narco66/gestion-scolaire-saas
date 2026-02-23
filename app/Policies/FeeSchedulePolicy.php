<?php

namespace App\Policies;

use App\Models\FeeSchedule;
use App\Models\User;
use App\Policies\Concerns\ChecksRoleOrPermission;

class FeeSchedulePolicy
{
    use ChecksRoleOrPermission;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, ['admin', 'direction', 'comptable'], ['fees.view']);
    }

    public function view(User $user, FeeSchedule $feeSchedule): bool
    {
        return $this->viewAny($user) && (int) $user->tenant_id === (int) $feeSchedule->tenant_id;
    }

    public function create(User $user): bool
    {
        return $this->allows($user, ['admin', 'direction', 'comptable'], ['fees.manage']);
    }

    public function update(User $user, FeeSchedule $feeSchedule): bool
    {
        return $this->create($user) && (int) $user->tenant_id === (int) $feeSchedule->tenant_id;
    }

    public function delete(User $user, FeeSchedule $feeSchedule): bool
    {
        return $user->hasAnyRole(['admin', 'direction']) && (int) $user->tenant_id === (int) $feeSchedule->tenant_id;
    }
}

