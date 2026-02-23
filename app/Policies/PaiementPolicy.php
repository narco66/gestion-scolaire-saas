<?php

namespace App\Policies;

use App\Models\Paiement;
use App\Models\User;
use App\Policies\Concerns\ChecksRoleOrPermission;

class PaiementPolicy
{
    use ChecksRoleOrPermission;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, ['admin', 'direction', 'comptable', 'secretaire'], ['paiements.view']);
    }

    public function view(User $user, Paiement $paiement): bool
    {
        return $this->viewAny($user) && $this->sameTenant($user, $paiement);
    }

    public function create(User $user): bool
    {
        return $this->allows($user, ['admin', 'direction', 'comptable'], ['paiements.create']);
    }

    public function update(User $user, Paiement $paiement): bool
    {
        return $this->allows($user, ['admin', 'direction', 'comptable'], ['paiements.update'])
            && $this->sameTenant($user, $paiement);
    }

    public function delete(User $user, Paiement $paiement): bool
    {
        return $this->allows($user, ['admin'], ['paiements.delete'])
            && $this->sameTenant($user, $paiement);
    }

    public function cancel(User $user, Paiement $paiement): bool
    {
        return $this->allows($user, ['admin', 'direction', 'comptable'], ['paiements.cancel', 'paiements.update'])
            && $this->sameTenant($user, $paiement);
    }

    private function sameTenant(User $user, Paiement $paiement): bool
    {
        return (int) $user->tenant_id === (int) $paiement->tenant_id;
    }
}
