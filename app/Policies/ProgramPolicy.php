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

    private function mayManage(User $user): bool
    {
        return $user->deactivated_at === null
            && $user->currentRole()?->canManagePrograms() === true;
    }
}
