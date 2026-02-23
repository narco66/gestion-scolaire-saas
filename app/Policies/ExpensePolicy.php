<?php

namespace App\Policies;

use App\Models\Expense;
use App\Models\User;
use App\Policies\Concerns\ChecksRoleOrPermission;

class ExpensePolicy
{
    use ChecksRoleOrPermission;

    public function viewAny(User $user): bool { return $this->allows($user, ['admin', 'direction', 'comptable'], ['expenses.view']); }
    public function view(User $user, Expense $expense): bool { return $this->viewAny($user) && (int) $user->tenant_id === (int) $expense->tenant_id; }
    public function create(User $user): bool { return $this->allows($user, ['admin', 'direction', 'comptable'], ['expenses.create', 'expenses.manage']); }
    public function update(User $user, Expense $expense): bool { return $this->create($user) && (int) $user->tenant_id === (int) $expense->tenant_id; }
    public function cancel(User $user, Expense $expense): bool { return $this->allows($user, ['admin', 'direction', 'comptable'], ['expenses.cancel', 'expenses.update']) && (int) $user->tenant_id === (int) $expense->tenant_id; }
}

