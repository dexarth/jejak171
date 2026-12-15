<?php

namespace Database\Factories;

use App\Models\Attendance;
use App\Models\Counter;
use App\Models\Program;
use App\Models\User;
use App\Models\Voter;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A voter's attendance. Pass `temporary_participant_id` and `voter_id => null` for a temporary participant.
 * The program must have registration open, or the model refuses to save it. Use Program::factory()->open().
 *
 * @extends Factory<Attendance>
 */
class AttendanceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'program_id' => Program::factory()->open(),
            'counter_id' => Counter::factory(),
            'voter_id' => Voter::factory(),
            'temporary_participant_id' => null,
            'privacy_notice_confirmed_at' => now(),
            'recorded_by' => User::factory(),
            'recorded_at' => now(),
        ];
    }
}
