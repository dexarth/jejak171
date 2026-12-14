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

it('seeds the three DUNs and the known polling district under the right DUN', function () {
    $this->seed(GeographySeeder::class);
    $this->seed(GeographySeeder::class);

    expect(Dun::orderBy('code')->pluck('name', 'code')->all())->toBe([
        'N.16' => 'Karambunai',
        'N.17' => 'Darau',
        'N.18' => 'Inanam',
    ]);

    $likas = PollingDistrict::where('code', '171/17/03')->sole();

    expect($likas->name)->toBe('Kampong Likas')
        ->and($likas->dun->code)->toBe('N.17')
        ->and(PollingDistrict::count())->toBe(1);
});
