<?php

namespace App\Policies;

use App\Models\Evaluation;
use App\Models\User;
use App\Policies\Concerns\ChecksRoleOrPermission;

class EvaluationPolicy
{
    use ChecksRoleOrPermission;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, ['admin', 'direction', 'secretaire', 'enseignant'], ['evaluations.view']);
    }

    public function view(User $user, Evaluation $evaluation): bool
    {
        return $this->viewAny($user) && $this->sameTenant($user, $evaluation);
    }

    public function create(User $user): bool
    {
        return $this->allows($user, ['admin', 'direction', 'enseignant'], ['evaluations.create']);
    }

    public function update(User $user, Evaluation $evaluation): bool
    {
        return $this->allows($user, ['admin', 'direction', 'enseignant'], ['evaluations.update'])
            && $this->sameTenant($user, $evaluation);
    }

    public function delete(User $user, Evaluation $evaluation): bool
    {
        return $this->allows($user, ['admin'], ['evaluations.delete'])
            && $this->sameTenant($user, $evaluation);
    }

    private function sameTenant(User $user, Evaluation $evaluation): bool
    {
        return (int) $user->tenant_id === (int) $evaluation->tenant_id;
    }
}
