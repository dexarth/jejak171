<?php

use App\Models\Dun;
use App\Models\PollingDistrict;
use App\Models\Workspace;
use Database\Seeders\GeographySeeder;
use Database\Seeders\WorkspaceSeeder;

it('seeds the two workspaces and can run again without duplicates', function () {
    $this->seed(WorkspaceSeeder::class);
    $this->seed(WorkspaceSeeder::class);

    expect(Workspace::pluck('name', 'key')->all())->toBe([
        'pejabat_yb' => 'Pejabat YB',
        'parti' => 'Parti',
    ]);
});

it('seeds the three DUNs and the 26 polling districts under the right DUN', function () {
    $this->seed(GeographySeeder::class);
    $this->seed(GeographySeeder::class);

    expect(Dun::orderBy('code')->pluck('name', 'code')->all())->toBe([
        'N.16' => 'Karambunai',
        'N.17' => 'Darau',
        'N.18' => 'Inanam',
    ]);

    $likas = PollingDistrict::where('code', '171/17/03')->sole();

    expect($likas->name)->toBe('Kampung Likas')
        ->and($likas->dun->code)->toBe('N.17')
        ->and(PollingDistrict::count())->toBe(26)
        // 7 in Karambunai, 8 in Darau, 11 in Inanam.
        ->and(Dun::orderBy('code')->withCount('pollingDistricts')->pluck('polling_districts_count', 'code')->all())
        ->toBe(['N.16' => 7, 'N.17' => 8, 'N.18' => 11])
        // Every code is 171/<DUN number>/<sequence> and sits under the DUN it names.
        ->and(PollingDistrict::with('dun')->get()->every(fn (PollingDistrict $district) => str_starts_with($district->code, '171/'.substr($district->dun->code, 2).'/')))->toBeTrue();
});

it('has a boundary shape for every seeded DUN and polling district, and no others', function () {
    $shapes = fn (string $file) => collect(json_decode(file_get_contents(database_path("data/$file")), true)['features']);

    $dunCodes = $shapes('p171_duns.geojson')->pluck('properties.code')->sort()->values()->all();
    $pdmCodes = $shapes('p171_pdms.geojson')->pluck('properties.code')->sort()->values()->all();

    expect($dunCodes)->toBe(array_keys(GeographySeeder::POLLING_DISTRICTS))
        ->and($pdmCodes)->toBe(collect(GeographySeeder::POLLING_DISTRICTS)->flatMap(fn (array $districts) => array_keys($districts))->sort()->values()->all());
});
