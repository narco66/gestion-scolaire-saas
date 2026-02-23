<?php

namespace App\Policies;

use App\Models\Facture;
use App\Models\User;
use App\Policies\Concerns\ChecksRoleOrPermission;

class FacturePolicy
{
    use ChecksRoleOrPermission;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, ['admin', 'direction', 'comptable', 'secretaire'], ['factures.view']);
    }

    public function view(User $user, Facture $facture): bool
    {
        return $this->viewAny($user) && $this->sameTenant($user, $facture);
    }

    public function create(User $user): bool
    {
        return $this->allows($user, ['admin', 'direction', 'comptable'], ['factures.create']);
    }

    public function update(User $user, Facture $facture): bool
    {
        return $this->allows($user, ['admin', 'direction', 'comptable'], ['factures.update'])
            && $this->sameTenant($user, $facture);
    }

    public function delete(User $user, Facture $facture): bool
    {
        return $this->allows($user, ['admin'], ['factures.delete'])
            && $this->sameTenant($user, $facture);
    }

    public function restore(User $user, Facture $facture): bool
    {
        return $this->delete($user, $facture);
    }

    public function forceDelete(User $user, Facture $facture): bool
    {
        return false;
    }

    private function sameTenant(User $user, Facture $facture): bool
    {
        return (int) $user->tenant_id === (int) $facture->tenant_id;
    }
}
