<?php

namespace App\Policies;

use App\Models\SchoolYear;
use App\Models\User;

class SchoolYearPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'direction']);
    }

    public function view(User $user, SchoolYear $schoolYear): bool
    {
        return $this->viewAny($user) && (int) $user->tenant_id === (int) $schoolYear->tenant_id;
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, SchoolYear $schoolYear): bool
    {
        return $this->view($user, $schoolYear);
    }

    public function delete(User $user, SchoolYear $schoolYear): bool
    {
        return $user->hasRole('admin') && (int) $user->tenant_id === (int) $schoolYear->tenant_id;
    }
}
