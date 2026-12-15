<?php

namespace Database\Factories;

use App\Enums\AidStatus;
use App\Models\AidHandoff;
use App\Models\AidType;
use App\Models\User;
use App\Models\Voter;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A pending handoff to a voter, with no program. Pass `temporary_participant_id` and `voter_id => null` for
 * a temporary participant. Use confirmedBy() for a confirmed one.
 *
 * @extends Factory<AidHandoff>
 */
class AidHandoffFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'attendance_id' => null,
            'program_id' => null,
            'voter_id' => Voter::factory(),
            'temporary_participant_id' => null,
            'aid_type_id' => AidType::factory(),
            'quantity' => 1,
            'status' => AidStatus::Pending,
            'recorded_by' => User::factory(),
            'confirmed_by' => null,
            'confirmed_at' => null,
            'notes' => null,
        ];
    }

    public function confirmedBy(User $user): static
    {
        return $this->state(fn () => [
            'status' => AidStatus::Confirmed,
            'confirmed_by' => $user->id,
            'confirmed_at' => now(),
        ]);
    }
}
