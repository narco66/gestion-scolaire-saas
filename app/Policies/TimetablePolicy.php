<?php

namespace App\Policies;

use App\Models\Timetable;
use App\Models\User;
use App\Policies\Concerns\ChecksRoleOrPermission;

class TimetablePolicy
{
    use ChecksRoleOrPermission;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, ['admin', 'direction', 'secretaire', 'enseignant'], ['emplois.view']);
    }

    public function view(User $user, Timetable $timetable): bool
    {
        return $this->viewAny($user) && (int) $user->tenant_id === (int) $timetable->tenant_id;
    }

    public function create(User $user): bool
    {
        return $this->allows($user, ['admin', 'direction', 'secretaire'], ['emplois.create']);
    }

    public function update(User $user, Timetable $timetable): bool
    {
        return $this->allows($user, ['admin', 'direction', 'secretaire'], ['emplois.update'])
            && (int) $user->tenant_id === (int) $timetable->tenant_id;
    }

    public function publishTimetable(User $user, Timetable $timetable): bool
    {
        return $this->allows($user, ['admin', 'direction'], ['emplois.update'])
            && (int) $user->tenant_id === (int) $timetable->tenant_id;
    }

    public function exportTimetable(User $user, Timetable $timetable): bool
    {
        return $this->view($user, $timetable);
    }
}
