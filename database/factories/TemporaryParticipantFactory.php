<?php

namespace Database\Factories;

use App\Enums\Bangsa;
use App\Enums\ReviewStatus;
use App\Models\TemporaryParticipant;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Fake temporary participants only. The IC uses the same "00" place-of-birth digits as the fake voters,
 * so it can never be a real person's. The indexes start far above the fake voter range, so a fake
 * participant is never accidentally also a fake voter.
 *
 * @extends Factory<TemporaryParticipant>
 */
class TemporaryParticipantFactory extends Factory
{
    private static int $next = 1_000_000;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $index = self::$next++;

        return [
            'workspace_id' => Workspace::factory(),
            'ic' => VoterFactory::fakeIc($index),
            'name' => 'Peserta Contoh '.($index - 999_999),
            'bangsa' => Bangsa::NotStated,
            'review_status' => ReviewStatus::Pending,
            'created_by' => User::factory(),
        ];
    }
}
