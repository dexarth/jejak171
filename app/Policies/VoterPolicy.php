<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Voter;

/**
 * The roll is shared, so access is decided by the user's role in the workspace they are working in,
 * not by who owns the row. Only Admin and Officer may look voters up and edit their profiles.
 */
class VoterPolicy
{
    /**
     * Search the roll by IC.
     */
    public function viewAny(User $user): bool
    {
        return $this->mayManageProfiles($user);
    }

    public function view(User $user, Voter $voter): bool
    {
        return $this->mayManageProfiles($user);
    }

    /**
     * Edit the workspace's own profile of the voter (never the roll row).
     */
    public function update(User $user, Voter $voter): bool
    {
        return $this->mayManageProfiles($user);
    }

    private function mayManageProfiles(User $user): bool
    {
        return $user->deactivated_at === null
            && $user->currentRole()?->canManageVoterProfiles() === true;
    }
}
