<?php

namespace Database\Factories;

use App\Models\Dun;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Dun>
 */
class DunFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'N.'.fake()->unique()->numberBetween(19, 99),
            'name' => 'DUN Contoh '.fake()->unique()->lexify('???'),
            'map_color' => fake()->hexColor(),
        ];
    }
}
