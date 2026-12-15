<?php

namespace App\Policies;

use App\Models\Program;
use App\Models\User;

/**
 * Admin and Officer manage programs. A program of another workspace never reaches the policy: the
 * workspace scope makes it not found first. Counter staff will get read access to programs with
 * open registration when check-in is built.
 */
class ProgramPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->mayManage($user);
    }

    public function view(User $user, Program $program): bool
    {
        return $this->mayManage($user);
    }

    public function create(User $user): bool
    {
        return $this->mayManage($user);
    }

    /**
     * A finished or cancelled program is never edited.
     */
    public function update(User $user, Program $program): bool
    {
        return $this->mayManage($user) && $program->status->isEditable();
    }

    public function changeStatus(User $user, Program $program): bool
    {
        return $this->mayManage($user) && $program->status->next() !== [];
    }

    /**
     * Counters can be added and removed while the program can still be edited.
     */
    public function manageCounters(User $user, Program $program): bool
    {
        return $this->mayManage($user) && $program->status->isEditable();
    }

    /**
     * See the programs that are taking attendance. Open to everyone who may check people in.
     */
    public function checkInAny(User $user): bool
    {
        return $this->mayCheckIn($user);
    }

    /**
     * Record attendance at a program. Only while its registration is open.
     */
    public function checkIn(User $user, Program $program): bool
    {
        return $this->mayCheckIn($user) && $program->status->acceptsCheckIn();
    }

    private function mayCheckIn(User $user): bool
    {
        return $user->deactivated_at === null
            && $user->currentRole()?->canCheckIn() === true;
    }

    private function mayManage(User $user): bool
    {
        return $user->deactivated_at === null
            && $user->currentRole()?->canManagePrograms() === true;
    }
}
