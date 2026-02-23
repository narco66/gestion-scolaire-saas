<?php

namespace App\Policies;

use App\Models\ExpenseCategory;
use App\Models\User;
use App\Policies\Concerns\ChecksRoleOrPermission;

class ExpenseCategoryPolicy
{
    use ChecksRoleOrPermission;

    public function viewAny(User $user): bool { return $this->allows($user, ['admin', 'direction', 'comptable'], ['expenses.view']); }
    public function view(User $user, ExpenseCategory $expenseCategory): bool { return $this->viewAny($user) && (int) $user->tenant_id === (int) $expenseCategory->tenant_id; }
    public function create(User $user): bool { return $this->allows($user, ['admin', 'direction', 'comptable'], ['expenses.manage']); }
    public function update(User $user, ExpenseCategory $expenseCategory): bool { return $this->create($user) && (int) $user->tenant_id === (int) $expenseCategory->tenant_id; }
    public function delete(User $user, ExpenseCategory $expenseCategory): bool { return $user->hasAnyRole(['admin', 'direction']) && (int) $user->tenant_id === (int) $expenseCategory->tenant_id; }
}

