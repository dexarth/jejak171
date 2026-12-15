<?php

namespace App\Actions\Aid;

use App\Enums\AuditAction;
use App\Models\AidHandoff;
use App\Models\AuditLog;
use App\Models\User;

class RemoveAidHandoff
{
    /**
     * Remove a handoff that was recorded by mistake. The caller must already have authorised it
     * (AidHandoffPolicy::delete). With aid confirmation on, only a pending one can go: the model refuses to
     * delete a confirmed one.
     *
     * The audit row is written first and names what was removed, but nothing about the person.
     */
    public function __invoke(User $actor, AidHandoff $handoff): void
    {
        AuditLog::record($actor, AuditAction::AidRemoved, $handoff, [
            'program_id' => $handoff->program_id,
            'aid_type_id' => $handoff->aid_type_id,
            'quantity' => $handoff->quantity,
            'subject' => $handoff->voter_id !== null ? 'voter' : 'temporary_participant',
        ]);

        $handoff->delete();
    }
}
