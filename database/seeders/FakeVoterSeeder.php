<?php

namespace Database\Seeders;

use App\Models\PollingDistrict;
use App\Models\Voter;
use Database\Factories\VoterFactory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class FakeVoterSeeder extends Seeder
{
    /**
     * Fake voters for local development and tests, spread over the 26 polling districts. The count is
     * FAKE_VOTER_COUNT (default 100), so a scale test is one command:
     *
     *   FAKE_VOTER_COUNT=130000 php artisan db:seed --class=FakeVoterSeeder
     *
     * Safe to run again: it only tops up to the target. Never runs in production, except on a hosted demo
     * (JEJAK_DEMO), where DatabaseSeeder has already checked that no real voter is in the database.
     */
    public function run(): void
    {
        if (app()->isProduction() && ! config('jejak.demo')) {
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
     * The ids of the real polling districts, in code order. The fake voters are spread over all of them.
     *
     * Older local databases still hold the "Daerah Contoh" placeholders (sequence 91 and 92) that were used
     * before the official 26 were known. Their fake voters are moved onto the real districts, in the same
     * order a fresh seed would give them, and the placeholders are then removed (unless a program uses one).
     *
     * @return list<int>
     */
    private function districtIds(): array
    {
        $ids = array_values(PollingDistrict::where('name', 'not like', 'Daerah Contoh%')->orderBy('code')->pluck('id')->all());

        $placeholders = PollingDistrict::where('name', 'like', 'Daerah Contoh%')->pluck('id');

        if ($placeholders->isNotEmpty()) {
            Voter::whereIn('polling_district_id', $placeholders)->eachById(function (Voter $voter) use ($ids): void {
                $index = max(0, (int) substr($voter->name, strlen('Pengundi Contoh ')) - 1);

                DB::table('voters')->where('id', $voter->id)->update(['polling_district_id' => $ids[$index % count($ids)]]);
            });

            // A program still using a placeholder keeps it: programs belong to a workspace and are not the seeder's
            // to change. Move the program to a real district, then run the seeder again to drop the last one.
            $inUse = DB::table('programs')->whereIn('polling_district_id', $placeholders)->pluck('polling_district_id');

            PollingDistrict::whereIn('id', $placeholders)->whereNotIn('id', $inUse)->delete();
        }

        return $ids;
    }
}
