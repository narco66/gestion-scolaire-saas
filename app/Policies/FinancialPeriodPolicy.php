<?php

namespace App\Policies;

use App\Models\FinancialPeriod;
use App\Models\User;
use App\Policies\Concerns\ChecksRoleOrPermission;

class FinancialPeriodPolicy
{
    use ChecksRoleOrPermission;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, ['admin', 'direction', 'comptable'], ['finance.periods.view']);
    }

    public function view(User $user, FinancialPeriod $financialPeriod): bool
    {
        return $this->viewAny($user) && (int) $user->tenant_id === (int) $financialPeriod->tenant_id;
    }

    public function create(User $user): bool
    {
        return $this->allows($user, ['admin', 'direction'], ['finance.periods.manage']);
    }

    public function close(User $user, FinancialPeriod $financialPeriod): bool
    {
        return $this->create($user) && (int) $user->tenant_id === (int) $financialPeriod->tenant_id;
    }

    public function reopen(User $user, FinancialPeriod $financialPeriod): bool
    {
        return $this->allows($user, ['admin'], ['finance.periods.reopen'])
            && (int) $user->tenant_id === (int) $financialPeriod->tenant_id;
    }
}

