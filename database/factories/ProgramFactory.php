<?php

namespace Database\Factories;

use App\Enums\ActivityType;
use App\Enums\ProgramStatus;
use App\Models\Program;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Program>
 */
class ProgramFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'name' => 'Program Contoh '.fake()->numberBetween(1, 999),
            'held_on' => now()->addWeek()->toDateString(),
            'starts_at' => '09:00',
            'ends_at' => '12:00',
            'location' => 'Dewan Contoh, Kota Kinabalu',
            'polling_district_id' => null,
            'activity_type' => ActivityType::ProgramAndAid,
            'status' => ProgramStatus::Draft,
            'created_by' => User::factory(),
        ];
    }

    public function status(ProgramStatus $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }

    public function open(): static
    {
        return $this->status(ProgramStatus::RegistrationOpen);
    }

    public function completed(): static
    {
        return $this->status(ProgramStatus::Completed);
    }

    public function cancelled(): static
    {
        return $this->status(ProgramStatus::Cancelled);
    }
}
