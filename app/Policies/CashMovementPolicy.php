<?php

namespace App\Policies;

use App\Models\CashMovement;
use App\Models\User;
use App\Policies\Concerns\ChecksRoleOrPermission;

class CashMovementPolicy
{
    use ChecksRoleOrPermission;

    public function viewAny(User $user): bool { return $this->allows($user, ['admin', 'direction', 'comptable'], ['cash-movements.view']); }
    public function view(User $user, CashMovement $cashMovement): bool { return $this->viewAny($user) && (int) $user->tenant_id === (int) $cashMovement->tenant_id; }
}

