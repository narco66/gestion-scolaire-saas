<?php

namespace App\Policies;

use App\Models\SalaryAdvance;
use App\Models\User;
use App\Policies\Concerns\ChecksRoleOrPermission;

class SalaryAdvancePolicy
{
    use ChecksRoleOrPermission;

    public function viewAny(User $user): bool { return $this->allows($user, ['admin','direction','comptable'], ['payroll.view']); }
    public function view(User $user, SalaryAdvance $salaryAdvance): bool { return $this->viewAny($user) && (int) $user->tenant_id === (int) $salaryAdvance->tenant_id; }
    public function create(User $user): bool { return $this->allows($user, ['admin','direction','comptable'], ['payroll.create']); }
}

