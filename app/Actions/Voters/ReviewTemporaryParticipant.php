<?php

namespace App\Actions\Voters;

use App\Enums\AuditAction;
use App\Enums\ReviewStatus;
use App\Models\AuditLog;
use App\Models\TemporaryParticipant;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class ReviewTemporaryParticipant
{
    /**
     * After the event, an Officer confirms that this person is not on the P.171 roll. They stay valid
     * participants, and keep any aid. Linking to a roll record happens when a roll import contains their
     * IC, not here. The caller must already have authorised it (TemporaryParticipantPolicy::review).
     *
     * @throws ValidationException when the participant has already been reviewed
     */
    public function __invoke(User $actor, TemporaryParticipant $participant): void
    {
        if ($participant->review_status !== ReviewStatus::Pending) {
            throw ValidationException::withMessages(['participant' => 'Peserta ini sudah disemak.']);
        }

        $participant->update([
            'review_status' => ReviewStatus::ConfirmedNonVoter,
            'reviewed_by' => $actor->id,
            'reviewed_at' => now(),
        ]);

        AuditLog::record($actor, AuditAction::ParticipantReviewed, $participant, ['review_status' => ReviewStatus::ConfirmedNonVoter->value]);
    }
}
