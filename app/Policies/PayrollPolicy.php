<?php

namespace App\Policies;

use App\Models\Payroll;
use App\Models\User;
use App\Policies\Concerns\ChecksRoleOrPermission;

class PayrollPolicy
{
    use ChecksRoleOrPermission;

    public function viewAny(User $user): bool { return $this->allows($user, ['admin','direction','comptable'], ['payroll.view']); }
    public function view(User $user, Payroll $payroll): bool { return $this->viewAny($user) && (int) $user->tenant_id === (int) $payroll->tenant_id; }
    public function create(User $user): bool { return $this->allows($user, ['admin','direction','comptable'], ['payroll.create']); }
    public function pay(User $user, Payroll $payroll): bool { return $this->create($user) && (int) $user->tenant_id === (int) $payroll->tenant_id; }
}

