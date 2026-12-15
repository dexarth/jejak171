<?php

namespace App\Policies;

use App\Models\TemporaryParticipant;
use App\Models\User;

/**
 * Pegawai and Pentadbir review temporary participants and read their history, as they do for voters.
 * A participant of the other workspace never reaches the policy: the workspace scope makes it not found.
 */
class TemporaryParticipantPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->mayManage($user);
    }

    public function view(User $user, TemporaryParticipant $participant): bool
    {
        return $this->mayManage($user);
    }

    /**
     * Only a participant still waiting for review can be reviewed.
     */
    public function review(User $user, TemporaryParticipant $participant): bool
    {
        return $this->mayManage($user) && $participant->review_status->value === 'pending';
    }

    private function mayManage(User $user): bool
    {
        return $user->deactivated_at === null
            && $user->currentRole()?->canManageVoterProfiles() === true;
    }
}
