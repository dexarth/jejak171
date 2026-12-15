<?php

namespace App\Policies;

use App\Enums\AidStatus;
use App\Models\AidHandoff;
use App\Models\User;

/**
 * Counter staff, Pegawai and Pentadbir write down that aid was handed over. Only a Pegawai or Pentadbir
 * sees the aid list, confirms the physical handoff, or removes a mistaken one. With aid confirmation on, a
 * confirmed handoff is final; with it off, aid counts when recorded and any handoff may be removed.
 */
class AidHandoffPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->mayConfirm($user);
    }

    public function create(User $user): bool
    {
        return $user->deactivated_at === null
            && $user->currentRole()?->canRecordAid() === true;
    }

    public function confirm(User $user, AidHandoff $handoff): bool
    {
        return $this->mayConfirm($user) && $handoff->status->value === 'pending';
    }

    public function delete(User $user, AidHandoff $handoff): bool
    {
        return $this->mayConfirm($user)
            && ($handoff->status->value === 'pending' || ! AidStatus::confirmationRequired());
    }

    private function mayConfirm(User $user): bool
    {
        return $user->deactivated_at === null
            && $user->currentRole()?->canConfirmAid() === true;
    }
}
