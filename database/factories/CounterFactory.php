<?php

namespace Database\Factories;

use App\Models\Counter;
use App\Models\Program;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Counter>
 */
class CounterFactory extends Factory
{
    private static int $next = 1;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'program_id' => Program::factory(),
            'name' => 'Kaunter '.str_pad((string) self::$next++, 2, '0', STR_PAD_LEFT),
        ];
    }
}
