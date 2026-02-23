<?php

namespace App\Policies;

use App\Models\PreEnrollment;
use App\Models\User;

class PreEnrollmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'direction', 'secretaire']);
    }

    public function view(User $user, PreEnrollment $preEnrollment): bool
    {
        return $this->viewAny($user) && (int) $user->tenant_id === (int) $preEnrollment->tenant_id;
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, PreEnrollment $preEnrollment): bool
    {
        return $this->view($user, $preEnrollment);
    }

    public function delete(User $user, PreEnrollment $preEnrollment): bool
    {
        return $user->hasRole('admin') && (int) $user->tenant_id === (int) $preEnrollment->tenant_id;
    }
}
