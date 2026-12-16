<?php

namespace App\Actions\CheckIn;

use App\Enums\AuditAction;
use App\Enums\Bangsa;
use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\Counter;
use App\Models\Program;
use App\Models\TemporaryParticipant;
use App\Models\User;
use App\Models\Voter;
use App\Models\VoterProfile;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class RecordAttendance
{
    /**
     * Record that a person attended a program at a counter. The caller must already have authorised it
     * (ProgramPolicy::checkIn) and, when PRIVACY_NOTICE_REQUIRED is on, confirmed that the privacy notice was given.
     *
     * A declared Bangsa is saved where that person's Bangsa lives: the workspace profile for a voter, the
     * participant row for a temporary participant. "Tidak dinyatakan" never overwrites an earlier
     * declaration, because leaving the box alone is not a statement.
     *
     * $at is when the person really arrived, for an entry typed while the device was offline. It is null for
     * an entry made online, which is recorded as "now".
     *
     * @throws ValidationException when this person has already been recorded at this program
     */
    public function __invoke(User $actor, Program $program, Counter $counter, Voter|TemporaryParticipant $subject, Bangsa $declared = Bangsa::NotStated, ?Carbon $at = null): Attendance
    {
        $isVoter = $subject instanceof Voter;

        $alreadyThere = Attendance::where('program_id', $program->id)
            ->where($isVoter ? 'voter_id' : 'temporary_participant_id', $subject->id)
            ->exists();

        if ($alreadyThere) {
            throw $this->alreadyRecorded();
        }

        try {
            $attendance = Attendance::create([
                'program_id' => $program->id,
                'counter_id' => $counter->id,
                'voter_id' => $isVoter ? $subject->id : null,
                'temporary_participant_id' => $isVoter ? null : $subject->id,
                'privacy_notice_confirmed_at' => config('jejak.privacy_notice_required') ? now() : null,
                'recorded_by' => $actor->id,
                'recorded_at' => $at ?? now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            // Two counters recorded the same person at the same moment.
            throw $this->alreadyRecorded();
        }

        if ($declared !== Bangsa::NotStated) {
            $isVoter ? $this->declareForVoter($actor, $subject, $declared) : $subject->update(['bangsa' => $declared]);
        }

        AuditLog::record($actor, AuditAction::AttendanceRecorded, $attendance, [
            'program_id' => $program->id,
            'counter_id' => $counter->id,
            'subject' => $isVoter ? 'voter' : 'temporary_participant',
            ...($at === null ? [] : ['via' => 'offline_sync']),
        ]);

        return $attendance;
    }

    private function declareForVoter(User $actor, Voter $voter, Bangsa $declared): void
    {
        $profile = VoterProfile::where('voter_id', $voter->id)->first();

        if ($profile !== null && $profile->bangsa === $declared) {
            return;
        }

        $profile ??= new VoterProfile(['voter_id' => $voter->id]);

        $profile->fill(['bangsa' => $declared, 'verified_by' => $actor->id, 'verified_at' => now()])->save();

        AuditLog::record($actor, AuditAction::ProfileUpdated, $voter, ['fields' => ['bangsa']]);
    }

    private function alreadyRecorded(): ValidationException
    {
        return ValidationException::withMessages(['ic' => 'Peserta ini sudah direkodkan hadir di program ini.']);
    }
}
