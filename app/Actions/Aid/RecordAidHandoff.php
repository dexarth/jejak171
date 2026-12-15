<?php

namespace App\Actions\Aid;

use App\Enums\AidStatus;
use App\Enums\AuditAction;
use App\Models\AidHandoff;
use App\Models\AidType;
use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\Program;
use App\Models\TemporaryParticipant;
use App\Models\User;
use App\Models\Voter;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

class RecordAidHandoff
{
    /**
     * Write down that aid was handed to someone. With aid confirmation on it starts Pending and counts only
     * once confirmed; with it off (the default) it counts straight away, recorded by the actor.
     * The caller must already have authorised it (AidHandoffPolicy::create).
     *
     * Voter status never decides aid: a voter on the roll and a temporary participant are treated alike.
     * A handoff at a program is linked to that person's attendance there, when there is one.
     *
     * @throws ValidationException when the aid type is switched off, the program hands out no aid, or the
     *                             person already has this aid type at this program
     */
    public function __invoke(User $actor, Voter|TemporaryParticipant $subject, AidType $type, int $quantity, ?Program $program = null, ?string $notes = null): AidHandoff
    {
        if (! $type->is_active) {
            throw ValidationException::withMessages(['aid_type_id' => 'Jenis bantuan ini tidak lagi aktif.']);
        }

        if ($program !== null && ! $program->activity_type->includesAid()) {
            throw ValidationException::withMessages(['program_id' => 'Program ini tidak mengagihkan bantuan.']);
        }

        $isVoter = $subject instanceof Voter;
        $subjectColumn = $isVoter ? 'voter_id' : 'temporary_participant_id';

        if ($program !== null) {
            $alreadyGiven = AidHandoff::where('program_id', $program->id)
                ->where($subjectColumn, $subject->id)
                ->where('aid_type_id', $type->id)
                ->exists();

            if ($alreadyGiven) {
                throw $this->duplicate();
            }
        }

        $attendanceId = $program === null ? null : Attendance::where('program_id', $program->id)
            ->where($subjectColumn, $subject->id)
            ->value('id');

        $needsConfirmation = AidStatus::confirmationRequired();

        try {
            $handoff = AidHandoff::create([
                'attendance_id' => $attendanceId,
                'program_id' => $program?->id,
                'voter_id' => $isVoter ? $subject->id : null,
                'temporary_participant_id' => $isVoter ? null : $subject->id,
                'aid_type_id' => $type->id,
                'quantity' => $quantity,
                'status' => $needsConfirmation ? AidStatus::Pending : AidStatus::Confirmed,
                'recorded_by' => $actor->id,
                'confirmed_by' => $needsConfirmation ? null : $actor->id,
                'confirmed_at' => $needsConfirmation ? null : now(),
                'notes' => $notes,
            ]);
        } catch (UniqueConstraintViolationException) {
            // Two people recorded the same handoff at the same moment.
            throw $this->duplicate();
        }

        AuditLog::record($actor, AuditAction::AidRecorded, $handoff, [
            'program_id' => $program?->id,
            'aid_type_id' => $type->id,
            'quantity' => $quantity,
            'subject' => $isVoter ? 'voter' : 'temporary_participant',
            'counted_on_record' => ! $needsConfirmation,
        ]);

        return $handoff;
    }

    private function duplicate(): ValidationException
    {
        return ValidationException::withMessages(['aid_type_id' => 'Bantuan jenis ini sudah direkodkan untuk peserta ini di program ini.']);
    }
}
