<?php

namespace App\Policies;

use App\Models\AidType;
use App\Models\User;

/**
 * Only a Pentadbir sets up the aid types of their workspace.
 */
class AidTypePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->mayManage($user);
    }

    public function create(User $user): bool
    {
        return $this->mayManage($user);
    }

    public function update(User $user, AidType $aidType): bool
    {
        return $this->mayManage($user);
    }

    private function mayManage(User $user): bool
    {
        return $user->deactivated_at === null
            && $user->currentRole()?->canManageAidTypes() === true;
    }
}
