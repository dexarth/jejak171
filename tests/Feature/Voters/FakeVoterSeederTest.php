<?php

use App\Models\Dun;
use App\Models\PollingDistrict;
use App\Models\Program;
use App\Models\Voter;
use App\Support\IcNumber;
use Database\Factories\VoterFactory;
use Database\Seeders\FakeVoterSeeder;

it('makes fake ICs that no real person can have', function () {
    foreach ([0, 1, 24999, 25000, 130000] as $index) {
        $ic = VoterFactory::fakeIc($index);

        expect($ic)->toMatch('/^\d{12}$/')
            ->and(substr($ic, 6, 2))->toBe('00')
            ->and(IcNumber::tryFrom($ic))->not->toBeNull()
            ->and(IcNumber::from($ic)->birthDate())->not->toBeNull();
    }
});

it('never repeats a fake IC, even at the size of the full roll', function () {
    $seen = [];

    for ($i = 0; $i < 135000; $i++) {
        $seen[VoterFactory::fakeIc($i)] = true;
    }

    expect($seen)->toHaveCount(135000);
});

it('gives each fake voter a gender that matches the IC', function () {
    foreach (range(0, 200) as $i) {
        $a = VoterFactory::attributesFor($i);

        expect($a['gender']->value)->toBe((int) substr($a['ic'], -1) % 2 === 1 ? 'L' : 'P');
    }
});

it('creates voters through the factory that can be found by IC', function () {
    $voters = Voter::factory()->count(3)->create();

    expect($voters->pluck('id')->unique())->toHaveCount(3);

    foreach ($voters as $voter) {
        expect(Voter::findByIc($voter->icNumber()->value())?->id)->toBe($voter->id);
    }
});

it('seeds 100 fake voters by default, spread over all 26 polling districts', function () {
    $this->seed(FakeVoterSeeder::class);

    expect(Voter::count())->toBe(100)
        ->and(Voter::where('name', 'not like', 'Pengundi Contoh %')->count())->toBe(0)
        ->and(PollingDistrict::count())->toBe(26)
        ->and(Voter::distinct()->count('polling_district_id'))->toBe(26);
});

it('uses only the official districts and creates no placeholders', function () {
    $this->seed(FakeVoterSeeder::class);

    expect(PollingDistrict::where('name', 'like', 'Daerah Contoh%')->count())->toBe(0)
        ->and(PollingDistrict::where('code', '171/17/03')->sole()->name)->toBe('Kampung Likas');
});

it('moves the fake voters off the old placeholder districts and removes them', function () {
    $this->seed(FakeVoterSeeder::class);

    // The database as an earlier version of the seeder left it: every voter on a placeholder district.
    $dun = Dun::where('code', 'N.17')->firstOrFail();
    $old = PollingDistrict::create(['dun_id' => $dun->id, 'code' => '171/17/91', 'name' => 'Daerah Contoh N.17-1']);
    Voter::query()->update(['polling_district_id' => $old->id]);

    $this->seed(FakeVoterSeeder::class);

    expect(PollingDistrict::where('name', 'like', 'Daerah Contoh%')->count())->toBe(0)
        ->and(PollingDistrict::count())->toBe(26)
        ->and(Voter::count())->toBe(100)
        ->and(Voter::distinct()->count('polling_district_id'))->toBe(26);
});
it('keeps a placeholder district that a program still uses', function () {
    $this->seed(FakeVoterSeeder::class);

    $dun = Dun::where('code', 'N.17')->firstOrFail();
    $old = PollingDistrict::create(['dun_id' => $dun->id, 'code' => '171/17/91', 'name' => 'Daerah Contoh N.17-1']);
    $spare = PollingDistrict::create(['dun_id' => $dun->id, 'code' => '171/17/92', 'name' => 'Daerah Contoh N.17-2']);
    Program::factory()->create(['polling_district_id' => $old->id]);

    $this->seed(FakeVoterSeeder::class);

    expect(PollingDistrict::find($old->id))->not->toBeNull()
        ->and(PollingDistrict::find($spare->id))->toBeNull()
        ->and(Program::withoutGlobalScopes()->sole()->polling_district_id)->toBe($old->id);
});

it('can run again without duplicating or changing anything', function () {
    $this->seed(FakeVoterSeeder::class);
    $before = Voter::orderBy('id')->pluck('ic_hash')->all();

    $this->seed(FakeVoterSeeder::class);

    expect(Voter::count())->toBe(100)
        ->and(Voter::orderBy('id')->pluck('ic_hash')->all())->toBe($before)
        ->and(PollingDistrict::count())->toBe(26);
});

it('tops up to a bigger count without touching the voters already there', function () {
    $this->seed(FakeVoterSeeder::class);
    $first = Voter::orderBy('id')->pluck('ic_hash')->all();

    config(['jejak.fake_voter_count' => 650]); // crosses the 500-row chunk size
    $this->seed(FakeVoterSeeder::class);

    expect(Voter::count())->toBe(650)
        ->and(Voter::orderBy('id')->limit(100)->pluck('ic_hash')->all())->toBe($first)
        ->and(Voter::distinct()->count('ic_hash'))->toBe(650);
});

it('never deletes voters when asked for fewer', function () {
    $this->seed(FakeVoterSeeder::class);

    config(['jejak.fake_voter_count' => 10]);
    $this->seed(FakeVoterSeeder::class);

    expect(Voter::count())->toBe(100);
});

it('stores the seeded ICs encrypted and hashed like any other voter', function () {
    $this->seed(FakeVoterSeeder::class);

    $voter = Voter::orderBy('id')->first();
    $ic = VoterFactory::fakeIc(0);

    expect($voter->getRawOriginal('ic_encrypted'))->not->toContain($ic)
        ->and(Voter::findByIc($ic)?->id)->toBe($voter->id);
});

it('refuses to run in production', function () {
    app()->detectEnvironment(fn () => 'production');

    // Called directly: in production the db:seed command asks for confirmation before reaching the seeder.
    app(FakeVoterSeeder::class)->run();
})->throws(RuntimeException::class, 'production');
