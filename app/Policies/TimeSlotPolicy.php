<?php

namespace App\Policies;

use App\Models\TimeSlot;
use App\Models\User;
use App\Policies\Concerns\ChecksRoleOrPermission;

class TimeSlotPolicy
{
    use ChecksRoleOrPermission;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, ['admin', 'direction', 'secretaire'], ['emplois.view']);
    }

    public function view(User $user, TimeSlot $timeSlot): bool
    {
        return $this->viewAny($user) && (int) $user->tenant_id === (int) $timeSlot->tenant_id;
    }

    public function create(User $user): bool
    {
        return $this->allows($user, ['admin', 'direction', 'secretaire'], ['emplois.create']);
    }

    public function update(User $user, TimeSlot $timeSlot): bool
    {
        return $this->create($user) && (int) $user->tenant_id === (int) $timeSlot->tenant_id;
    }

    public function delete(User $user, TimeSlot $timeSlot): bool
    {
        return $this->allows($user, ['admin'], ['emplois.delete']) && (int) $user->tenant_id === (int) $timeSlot->tenant_id;
    }
}
