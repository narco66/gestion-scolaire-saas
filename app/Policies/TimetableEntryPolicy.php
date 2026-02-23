<?php

namespace App\Policies;

use App\Models\TimetableEntry;
use App\Models\User;
use App\Policies\Concerns\ChecksRoleOrPermission;

class TimetableEntryPolicy
{
    use ChecksRoleOrPermission;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, ['admin', 'direction', 'secretaire', 'enseignant'], ['emplois.view']);
    }

    public function view(User $user, TimetableEntry $entry): bool
    {
        if ((int) $user->tenant_id !== (int) $entry->tenant_id) {
            return false;
        }

        // Enseignant: lecture limitee a ses propres seances
        if ($user->hasAnyRole(['enseignant'])) {
            return $this->viewAny($user) && $this->teacherMatchesUser($user, $entry);
        }

        return $this->viewAny($user);
    }

    public function createEntry(User $user): bool
    {
        return $this->allows($user, ['admin', 'direction', 'secretaire'], ['emplois.create']);
    }

    public function updateEntry(User $user, TimetableEntry $entry): bool
    {
        return $this->allows($user, ['admin', 'direction', 'secretaire'], ['emplois.update'])
            && (int) $user->tenant_id === (int) $entry->tenant_id;
    }

    public function delete(User $user, TimetableEntry $entry): bool
    {
        return $this->allows($user, ['admin'], ['emplois.delete'])
            && (int) $user->tenant_id === (int) $entry->tenant_id;
    }

    private function teacherMatchesUser(User $user, TimetableEntry $entry): bool
    {
        $enseignant = $entry->enseignant;
        if (! $enseignant) {
            return false;
        }

        if ($enseignant->utilisateur_id && (int) $enseignant->utilisateur_id === (int) ($user->legacy_utilisateur_id ?? 0)) {
            return true;
        }

        return strcasecmp((string) $user->email, (string) $enseignant->email) === 0;
    }
}
