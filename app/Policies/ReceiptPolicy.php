<?php

namespace App\Policies;

use App\Models\Receipt;
use App\Models\User;
use App\Policies\Concerns\ChecksRoleOrPermission;

class ReceiptPolicy
{
    use ChecksRoleOrPermission;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, ['admin', 'direction', 'comptable', 'secretaire'], ['paiements.view', 'factures.view']);
    }

    public function view(User $user, Receipt $receipt): bool
    {
        return $this->viewAny($user) && (int) $user->tenant_id === (int) $receipt->tenant_id;
    }

    public function create(User $user): bool
    {
        return $this->allows($user, ['admin', 'direction', 'comptable'], ['paiements.create']);
    }

    public function update(User $user, Receipt $receipt): bool
    {
        return false;
    }

    public function delete(User $user, Receipt $receipt): bool
    {
        return false;
    }
}

