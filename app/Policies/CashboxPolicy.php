<?php

namespace App\Policies;

use App\Models\Cashbox;
use App\Models\User;
use App\Policies\Concerns\ChecksRoleOrPermission;

class CashboxPolicy
{
    use ChecksRoleOrPermission;

    public function viewAny(User $user): bool { return $this->allows($user, ['admin', 'direction', 'comptable'], ['cashboxes.view']); }
    public function view(User $user, Cashbox $cashbox): bool { return $this->viewAny($user) && (int) $user->tenant_id === (int) $cashbox->tenant_id; }
    public function create(User $user): bool { return $this->allows($user, ['admin', 'direction', 'comptable'], ['cashboxes.manage']); }
    public function update(User $user, Cashbox $cashbox): bool { return $this->create($user) && (int) $user->tenant_id === (int) $cashbox->tenant_id; }
    public function delete(User $user, Cashbox $cashbox): bool { return $user->hasAnyRole(['admin', 'direction']) && (int) $user->tenant_id === (int) $cashbox->tenant_id; }
}

