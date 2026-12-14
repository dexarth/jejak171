<?php

namespace Database\Factories;

use App\Enums\Gender;
use App\Models\PollingDistrict;
use App\Models\Voter;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Fake voters only. No real voter data ever goes in a factory, seeder, test or fixture.
 *
 * @extends Factory<Voter>
 */
class VoterFactory extends Factory
{
    private static int $next = 0;

    /**
     * A valid-looking IC that cannot belong to a real person: the place-of-birth digits (7th and 8th)
     * are "00", a code MyKad never uses. The same index always gives the same IC, and different indexes
     * never collide, so a seeder can top itself up without duplicates.
     */
    public static function fakeIc(int $index): string
    {
        $born = CarbonImmutable::create(1940, 1, 1)->addDays($index % 25000);
        $serial = intdiv($index, 25000);
        $oddForMale = crc32((string) $index) % 2;

        return $born->format('ymd').'00'.sprintf('%04d', $serial * 2 + $oddForMale);
    }

    /**
     * Everything for fake voter number $index (starting at 0), apart from the polling district.
     *
     * @return array{ic: string, name: string, gender: Gender, address: string, spr_race: null, last_import_id: null}
     */
    public static function attributesFor(int $index): array
    {
        $ic = self::fakeIc($index);

        return [
            'ic' => $ic,
            'name' => 'Pengundi Contoh '.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT),
            'gender' => (int) substr($ic, -1) % 2 === 1 ? Gender::Male : Gender::Female,
            'address' => 'No. '.($index % 40 + 1).', Jalan Contoh '.($index % 12 + 1).', Taman Contoh, Kota Kinabalu',
            'spr_race' => null,
            'last_import_id' => null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'polling_district_id' => PollingDistrict::factory(),
            ...self::attributesFor(self::$next++),
        ];
    }
}
