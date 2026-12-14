<?php

namespace Database\Seeders;

use App\Models\Dun;
use App\Models\PollingDistrict;
use Illuminate\Database\Seeder;

class GeographySeeder extends Seeder
{
    /**
     * The 3 DUNs of P.171 and the polling districts (PDM) whose codes are known.
     *
     * The official list of all 26 PDMs (7 in N.16, 8 in N.17, 11 in N.18) has not been
     * supplied yet. Add the rest to $pollingDistricts when it arrives. Do not invent them.
     * Safe to run again.
     */
    public function run(): void
    {
        $duns = [
            'N.16' => ['name' => 'Karambunai', 'map_color' => '#2563eb'],
            'N.17' => ['name' => 'Darau', 'map_color' => '#16a34a'],
            'N.18' => ['name' => 'Inanam', 'map_color' => '#ea580c'],
        ];

        $pollingDistricts = [
            ['dun' => 'N.17', 'code' => '171/17/03', 'name' => 'Kampong Likas'],
        ];

        foreach ($duns as $code => $attributes) {
            Dun::updateOrCreate(['code' => $code], $attributes);
        }

        foreach ($pollingDistricts as $district) {
            PollingDistrict::updateOrCreate(
                ['code' => $district['code']],
                ['dun_id' => Dun::where('code', $district['dun'])->value('id'), 'name' => $district['name']],
            );
        }
    }
}
