<?php

namespace App\Policies;

use App\Models\AcademicPeriod;
use App\Models\User;

class AcademicPeriodPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'direction']);
    }

    public function view(User $user, AcademicPeriod $academicPeriod): bool
    {
        return $this->viewAny($user) && (int) $user->tenant_id === (int) $academicPeriod->tenant_id;
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, AcademicPeriod $academicPeriod): bool
    {
        return $this->view($user, $academicPeriod);
    }

    public function delete(User $user, AcademicPeriod $academicPeriod): bool
    {
        return $user->hasRole('admin') && (int) $user->tenant_id === (int) $academicPeriod->tenant_id;
    }
}
