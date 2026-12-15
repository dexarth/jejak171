<?php

namespace Database\Seeders;

use App\Models\Dun;
use App\Models\PollingDistrict;
use Illuminate\Database\Seeder;

class GeographySeeder extends Seeder
{
    /**
     * The 3 DUNs of P.171 and its 26 polling districts (PDM): 7 in N.16, 8 in N.17, 11 in N.18.
     *
     * The codes and names come from the list the project owner supplied on 2026-12-15. It has not yet
     * been checked against the official SPR gazette, so confirm it with the client before go-live.
     * Polling centres (pusat mengundi) are not stored: nothing in the spec uses them.
     * Safe to run again: it updates names in place and never deletes a district.
     */
    public const POLLING_DISTRICTS = [
        'N.16' => [
            '171/16/01' => 'Karambunai',
            '171/16/02' => 'Gudon',
            '171/16/03' => 'Taman Indah Permai',
            '171/16/04' => 'Kibagu',
            '171/16/05' => 'Telipok Laut',
            '171/16/06' => 'Telipok Darat',
            '171/16/07' => 'Pulau Sepanggar',
        ],
        'N.17' => [
            '171/17/01' => 'Likas Baru',
            '171/17/02' => 'Likas Darat',
            '171/17/03' => 'Kampung Likas',
            '171/17/04' => 'Bangka-Bangka',
            '171/17/05' => 'Kurol Melangi',
            '171/17/06' => 'Darau',
            '171/17/07' => 'Warisan',
            '171/17/08' => 'Rampayan',
        ],
        'N.18' => [
            '171/18/01' => 'Inanam Laut',
            '171/18/02' => 'Tebobon',
            '171/18/03' => 'Kokol',
            '171/18/04' => 'Menggatal',
            '171/18/05' => 'Pulutan',
            '171/18/06' => 'Inanam Darat',
            '171/18/07' => 'Poring-Poring',
            '171/18/08' => 'Kolam Ayer',
            '171/18/09' => 'Cenderakasih',
            '171/18/10' => 'Pekan Inanam',
            '171/18/11' => 'Bantayan',
        ],
    ];

    public function run(): void
    {
        $duns = [
            'N.16' => ['name' => 'Karambunai', 'map_color' => '#2563eb'],
            'N.17' => ['name' => 'Darau', 'map_color' => '#16a34a'],
            'N.18' => ['name' => 'Inanam', 'map_color' => '#ea580c'],
        ];

        foreach ($duns as $code => $attributes) {
            Dun::updateOrCreate(['code' => $code], $attributes);
        }

        foreach (self::POLLING_DISTRICTS as $dunCode => $districts) {
            $dunId = Dun::where('code', $dunCode)->value('id');

            foreach ($districts as $code => $name) {
                PollingDistrict::updateOrCreate(['code' => $code], ['dun_id' => $dunId, 'name' => $name]);
            }
        }
    }
}
