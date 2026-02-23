<?php

namespace App\Policies;

use App\Models\TeacherPayrollProfile;
use App\Models\User;
use App\Policies\Concerns\ChecksRoleOrPermission;

class TeacherPayrollProfilePolicy
{
    use ChecksRoleOrPermission;

    public function viewAny(User $user): bool { return $this->allows($user, ['admin','direction','comptable'], ['payroll.view']); }
    public function view(User $user, TeacherPayrollProfile $profile): bool { return $this->viewAny($user) && (int) $user->tenant_id === (int) $profile->tenant_id; }
    public function create(User $user): bool { return $this->allows($user, ['admin','direction','comptable'], ['payroll.manage']); }
    public function update(User $user, TeacherPayrollProfile $profile): bool { return $this->create($user) && (int) $user->tenant_id === (int) $profile->tenant_id; }
}

