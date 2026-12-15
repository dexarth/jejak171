<?php

namespace Database\Factories;

use App\Enums\Bangsa;
use App\Models\User;
use App\Models\Voter;
use App\Models\VoterProfile;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Fake overlay rows only.
 *
 * @extends Factory<VoterProfile>
 */
class VoterProfileFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'voter_id' => Voter::factory(),
            'verified_address' => null,
            'remarks' => null,
            'bangsa' => Bangsa::NotStated,
            'verified_by' => null,
            'verified_at' => null,
        ];
    }

    public function verifiedBy(User $user): static
    {
        return $this->state(fn () => ['verified_by' => $user->id, 'verified_at' => now()]);
    }
}
