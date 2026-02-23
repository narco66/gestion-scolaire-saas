<?php

namespace App\Policies;

use App\Models\BankAccount;
use App\Models\User;
use App\Policies\Concerns\ChecksRoleOrPermission;

class BankAccountPolicy
{
    use ChecksRoleOrPermission;

    public function viewAny(User $user): bool { return $this->allows($user, ['admin', 'direction', 'comptable'], ['banks.view']); }
    public function view(User $user, BankAccount $bankAccount): bool { return $this->viewAny($user) && (int) $user->tenant_id === (int) $bankAccount->tenant_id; }
    public function create(User $user): bool { return $this->allows($user, ['admin', 'direction', 'comptable'], ['banks.manage']); }
    public function update(User $user, BankAccount $bankAccount): bool { return $this->create($user) && (int) $user->tenant_id === (int) $bankAccount->tenant_id; }
    public function delete(User $user, BankAccount $bankAccount): bool { return $user->hasAnyRole(['admin', 'direction']) && (int) $user->tenant_id === (int) $bankAccount->tenant_id; }
}

