<?php

namespace App\Actions\CheckIn;

use App\Enums\AuditAction;
use App\Enums\Bangsa;
use App\Models\AuditLog;
use App\Models\TemporaryParticipant;
use App\Models\User;
use App\Models\Voter;
use App\Support\IcNumber;
use Illuminate\Validation\ValidationException;

class RegisterTemporaryParticipant
{
    /**
     * Register someone who is not on the P.171 roll, so they can attend and receive aid. The caller must
     * already have authorised it (ProgramPolicy::checkIn).
     *
     * @throws ValidationException when the IC is on the roll or already registered in this workspace
     */
    public function __invoke(User $actor, IcNumber $ic, string $name, Bangsa $bangsa): TemporaryParticipant
    {
        if (Voter::findByIcNumber($ic) !== null) {
            throw ValidationException::withMessages(['ic' => 'Nombor IC ini ada dalam daftar pemilih. Gunakan "Semak rekod".']);
        }

        if (TemporaryParticipant::findByIcNumber($ic) !== null) {
            throw ValidationException::withMessages(['ic' => 'Peserta sementara ini sudah berdaftar. Gunakan "Semak rekod".']);
        }

        $participant = TemporaryParticipant::create([
            'ic' => $ic,
            'name' => $name,
            'bangsa' => $bangsa,
            'created_by' => $actor->id,
        ]);

        AuditLog::record($actor, AuditAction::ParticipantRegistered, $participant);

        return $participant;
    }
}
