<?php

namespace App\Actions\Aid;

use App\Enums\AidStatus;
use App\Enums\AuditAction;
use App\Models\AidHandoff;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class ConfirmAidHandoff
{
    /**
     * Confirm that the aid was physically handed over. From now on it counts as aid received, with who
     * confirmed it and when. The caller must already have authorised it (AidHandoffPolicy::confirm).
     *
     * @throws ValidationException when it is already confirmed
     */
    public function __invoke(User $actor, AidHandoff $handoff): void
    {
        if ($handoff->status !== AidStatus::Pending) {
            throw ValidationException::withMessages(['handoff' => 'Serahan ini sudah disahkan.']);
        }

        $handoff->update([
            'status' => AidStatus::Confirmed,
            'confirmed_by' => $actor->id,
            'confirmed_at' => now(),
        ]);

        AuditLog::record($actor, AuditAction::AidConfirmed, $handoff, [
            'program_id' => $handoff->program_id,
            'aid_type_id' => $handoff->aid_type_id,
            'quantity' => $handoff->quantity,
        ]);
    }
}
