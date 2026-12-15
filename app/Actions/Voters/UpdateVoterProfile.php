<?php

namespace App\Actions\Voters;

use App\Enums\AuditAction;
use App\Enums\Bangsa;
use App\Models\AuditLog;
use App\Models\User;
use App\Models\Voter;
use App\Models\VoterProfile;

class UpdateVoterProfile
{
    /**
     * Save the active workspace's profile of a voter. The roll row is never touched. The caller must
     * already have authorised it (VoterPolicy::update).
     *
     * Nothing is written, stamped or audited when the values are the same as what is already there.
     * The audit row names the fields that changed but not their values: the audit table is append-only,
     * so copying addresses or remarks into it would keep personal data that could never be removed.
     *
     * @param  array{verified_address: ?string, remarks: ?string, bangsa: Bangsa}  $values
     * @return list<string> the fields that changed
     */
    public function __invoke(User $actor, Voter $voter, array $values): array
    {
        $profile = VoterProfile::where('voter_id', $voter->id)->first();

        $current = [
            'verified_address' => $profile?->verified_address,
            'remarks' => $profile?->remarks,
            'bangsa' => $profile->bangsa ?? Bangsa::NotStated,
        ];

        $changed = array_keys(array_filter(
            $values,
            fn ($value, string $field) => $value !== $current[$field],
            ARRAY_FILTER_USE_BOTH,
        ));

        if ($changed === []) {
            return [];
        }

        $profile ??= new VoterProfile(['voter_id' => $voter->id]);

        $profile->fill($values + ['verified_by' => $actor->id, 'verified_at' => now()])->save();

        AuditLog::record($actor, AuditAction::ProfileUpdated, $voter, ['fields' => $changed]);

        return $changed;
    }
}
