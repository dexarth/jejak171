<?php

use App\Enums\Gender;
use App\Models\PollingDistrict;
use App\Models\User;
use App\Models\Voter;
use App\Models\Workspace;
use App\Support\IcNumber;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

const FAKE_IC = '900101001234';

function rawVoterRow(): stdClass
{
    return DB::table('voters')->first();
}

it('never stores the IC in plain text', function () {
    Voter::factory()->create(['ic' => '900101-00-1234']);

    $row = rawVoterRow();

    expect($row->ic_encrypted)->not->toBe(FAKE_IC)
        ->and(json_encode($row))->not->toContain(FAKE_IC)
        ->and(Crypt::decryptString($row->ic_encrypted))->toBe(FAKE_IC);
});

it('stores the keyed hash next to the encrypted IC', function () {
    Voter::factory()->create(['ic' => '900101-00-1234']);

    expect(rawVoterRow()->ic_hash)->toBe(IcNumber::from(FAKE_IC)->hash())
        ->and(strlen(rawVoterRow()->ic_hash))->toBe(64);
});

it('keeps the IC and its hash out of arrays and JSON', function () {
    $voter = Voter::factory()->create(['ic' => FAKE_IC]);
    $hash = IcNumber::from(FAKE_IC)->hash();

    expect(array_keys($voter->toArray()))->not->toContain('ic_encrypted', 'ic_hash', 'ic')
        ->and($voter->toJson())->not->toContain(FAKE_IC)->not->toContain($hash)
        ->and(json_encode($voter->fresh()))->not->toContain(FAKE_IC)->not->toContain($hash);
});

it('does not leak the IC through a page prop shaped like the profile screen will be', function () {
    $voter = Voter::factory()->create(['ic' => FAKE_IC, 'name' => 'Pengundi Contoh 900']);

    $props = ['voter' => [...$voter->only(['id', 'name']), 'ic' => $voter->maskedIc(), 'age' => $voter->age()]];

    expect(json_encode($props))->not->toContain(FAKE_IC)->toContain('******-**-1234');
});

it('finds a voter by IC in any format', function (string $raw) {
    $voter = Voter::factory()->create(['ic' => FAKE_IC]);

    expect(Voter::findByIc($raw)?->id)->toBe($voter->id);
})->with(['900101001234', '900101-00-1234', ' 900101 00 1234 ']);

it('finds nobody for an unknown or malformed IC', function () {
    Voter::factory()->create(['ic' => FAKE_IC]);

    expect(Voter::findByIc('900101001299'))->toBeNull()
        ->and(Voter::findByIc('not an ic'))->toBeNull()
        ->and(Voter::findByIc(''))->toBeNull();
});

it('refuses two voters with the same IC, whatever the format', function () {
    Voter::factory()->create(['ic' => FAKE_IC]);

    Voter::factory()->create(['ic' => '900101-00-1234']);
})->throws(UniqueConstraintViolationException::class);

it('refuses to store something that is not an IC', function () {
    Voter::factory()->create(['ic' => '12345']);
})->throws(InvalidArgumentException::class);

it('shows the masked IC and the computed age', function () {
    Carbon::setTestNow('2026-12-14');

    $voter = Voter::factory()->create(['ic' => '900101-00-0042']);

    expect($voter->maskedIc())->toBe('******-**-0042')
        ->and($voter->age())->toBe(36);

    Carbon::setTestNow();
});

it('stores no age column', function () {
    expect(Schema::hasColumn('voters', 'age'))->toBeFalse();
});

it('cannot find anyone once the IC key is lost or changed, which is why it is backed up', function () {
    Voter::factory()->create(['ic' => FAKE_IC]);

    config(['jejak.ic_hash_key' => 'a-completely-different-key-of-enough-length']);

    expect(Voter::findByIc(FAKE_IC))->toBeNull();
});

it('is shared by both workspaces: it has no workspace column and no workspace scope', function () {
    $voter = Voter::factory()->create(['ic' => FAKE_IC]);
    $pejabat = Workspace::factory()->create();
    $parti = Workspace::factory()->create();

    expect(Schema::hasColumn('voters', 'workspace_id'))->toBeFalse();

    foreach ([$pejabat, $parti] as $workspace) {
        $this->actingAs(User::factory()->inWorkspace($workspace)->create());

        expect(Voter::findByIc(FAKE_IC)?->id)->toBe($voter->id);
    }
});

it('belongs to a polling district and casts gender', function () {
    $district = PollingDistrict::factory()->create();
    $voter = Voter::factory()->create(['polling_district_id' => $district->id, 'gender' => 'P']);

    expect($voter->pollingDistrict->is($district))->toBeTrue()
        ->and($voter->gender)->toBe(Gender::Female)
        ->and($voter->gender->label())->toBe('Perempuan')
        ->and(Voter::inPollingDistrict($district)->count())->toBe(1)
        ->and(Voter::inPollingDistrict(PollingDistrict::factory()->create())->count())->toBe(0);
});

it('can be searched by name with an index in place', function () {
    Voter::factory()->create(['name' => 'Pengundi Contoh Cari']);
    Voter::factory()->create(['name' => 'Pengundi Lain']);

    expect(Voter::where('name', 'like', 'Pengundi Contoh%')->count())->toBe(1);
});
