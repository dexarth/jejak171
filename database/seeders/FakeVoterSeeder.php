<?php

namespace Database\Seeders;

use App\Models\Dun;
use App\Models\PollingDistrict;
use App\Models\Voter;
use Database\Factories\VoterFactory;
use Illuminate\Database\Seeder;
use RuntimeException;

class FakeVoterSeeder extends Seeder
{
    /**
     * Fake voters for local development and tests, spread over a few polling districts. The count is
     * FAKE_VOTER_COUNT (default 100), so a scale test is one command:
     *
     *   FAKE_VOTER_COUNT=130000 php artisan db:seed --class=FakeVoterSeeder
     *
     * Safe to run again: it only tops up to the target. Never runs in production.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Pengundi contoh tidak boleh disemai dalam production.');
        }

        $this->call(GeographySeeder::class);

        $districtIds = $this->districtIds();
        $existing = Voter::where('name', 'like', 'Pengundi Contoh %')->count();
        $target = (int) config('jejak.fake_voter_count');

        for ($index = $existing; $index < $target; $index += 500) {
            $rows = [];
            $now = now();

            for ($i = $index; $i < min($index + 500, $target); $i++) {
                $voter = new Voter([
                    ...VoterFactory::attributesFor($i),
                    'polling_district_id' => $districtIds[$i % count($districtIds)],
                ]);

                $rows[] = [...$voter->getAttributes(), 'created_at' => $now, 'updated_at' => $now];
            }

            Voter::insert($rows);
        }
    }

    /**
     * The real polling district we know (Kampong Likas) plus two placeholders in each DUN. The
     * placeholders use sequence numbers 91 and 92, which no real district has, and are named
     * "Daerah Contoh" so they are easy to remove once the official list of 26 arrives.
     *
     * @return list<int>
     */
    private function districtIds(): array
    {
        foreach (Dun::all() as $dun) {
            $number = substr($dun->code, 2);

            foreach ([91, 92] as $sequence) {
                PollingDistrict::updateOrCreate(
                    ['code' => "171/$number/$sequence"],
                    ['dun_id' => $dun->id, 'name' => "Daerah Contoh $dun->code-".($sequence - 90)],
                );
            }
        }

        return array_values(
            PollingDistrict::orderBy('code')->get()->map(fn (PollingDistrict $district) => $district->id)->all(),
        );
    }
}
