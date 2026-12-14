<?php

namespace Database\Factories;

use App\Models\Dun;
use App\Models\PollingDistrict;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PollingDistrict>
 */
class PollingDistrictFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'dun_id' => Dun::factory(),
            'code' => sprintf('171/%02d/%02d', fake()->numberBetween(19, 99), fake()->unique()->numberBetween(1, 9999)),
            'name' => 'Daerah Contoh '.fake()->unique()->lexify('???'),
        ];
    }
}
