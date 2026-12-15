<?php

use App\Enums\WorkspaceRole;
use App\Models\AidHandoff;
use App\Models\AidType;
use App\Models\Attendance;
use App\Models\Counter;
use App\Models\PollingDistrict;
use App\Models\Program;
use App\Models\TemporaryParticipant;
use App\Models\User;
use App\Models\Voter;
use App\Models\Workspace;
use Database\Seeders\GeographySeeder;
use Inertia\Testing\AssertableInertia as Assert;

// Dashboard Liputan: coverage counts only. Fake people only ("Pengundi Contoh", "Peserta Contoh").

beforeEach(function () {
    $this->seed(GeographySeeder::class);

    $this->pejabat = Workspace::factory()->create(['key' => 'pejabat_yb', 'name' => 'Pejabat YB']);
    $this->parti = Workspace::factory()->create(['key' => 'parti', 'name' => 'Parti']);

    $this->admin = User::factory()->withTwoFactor()->inWorkspace($this->pejabat, WorkspaceRole::Admin)->create();
    $this->officer = User::factory()->withTwoFactor()->inWorkspace($this->pejabat, WorkspaceRole::Officer)->create();
    $this->viewer = User::factory()->inWorkspace($this->pejabat, WorkspaceRole::Viewer)->create();
    $this->staff = User::factory()->inWorkspace($this->pejabat, WorkspaceRole::CounterStaff)->create();

    $this->likas = PollingDistrict::where('code', '171/17/03')->firstOrFail();
    $this->gudon = PollingDistrict::where('code', '171/16/02')->firstOrFail();

    $this->bakul = AidType::factory()->create(['workspace_id' => $this->pejabat->id]);
});

function dashProgram(?Workspace $workspace = null, array $attributes = []): Program
{
    return Program::factory()->open()->create(['workspace_id' => ($workspace ?? test()->pejabat)->id, ...$attributes]);
}

function dashVoter(?PollingDistrict $district = null, string $name = 'Pengundi Contoh'): Voter
{
    return Voter::factory()->create(['polling_district_id' => ($district ?? test()->likas)->id, 'name' => $name]);
}

function dashAttend(Voter|TemporaryParticipant $who, Program $program): Attendance
{
    $counter = Counter::withoutGlobalScopes()->where('program_id', $program->id)->first()
        ?? Counter::factory()->create(['workspace_id' => $program->workspace_id, 'program_id' => $program->id]);

    return Attendance::factory()->create([
        'workspace_id' => $program->workspace_id,
        'program_id' => $program->id,
        'counter_id' => $counter->id,
        'voter_id' => $who instanceof Voter ? $who->id : null,
        'temporary_participant_id' => $who instanceof TemporaryParticipant ? $who->id : null,
        'recorded_by' => test()->staff->id,
    ]);
}

/**
 * @param  array<string, mixed>  $attributes
 */
function dashAid(Voter|TemporaryParticipant $who, ?Program $program, bool $confirmed = true, array $attributes = []): AidHandoff
{
    $factory = AidHandoff::factory();

    if ($confirmed) {
        $factory = $factory->confirmedBy(test()->officer);
    }

    return $factory->create([
        'workspace_id' => ($program?->workspace_id ?? test()->pejabat->id),
        'program_id' => $program?->id,
        'voter_id' => $who instanceof Voter ? $who->id : null,
        'temporary_participant_id' => $who instanceof TemporaryParticipant ? $who->id : null,
        'aid_type_id' => test()->bakul->id,
        'recorded_by' => test()->staff->id,
        ...$attributes,
    ]);
}

function dashGet(array $query = [])
{
    return test()->get(route('dashboard', $query));
}

// --- who sees it -------------------------------------------------------------

it('shows the dashboard to Pentadbir, Pegawai and Pemerhati', function (string $who) {
    $this->actingAs($this->{$who});

    dashGet()->assertOk()->assertInertia(fn (Assert $page) => $page->component('dashboard')->has('kpis')->has('districts', 26)->has('duns', 3));
})->with(['admin', 'officer', 'viewer']);

it('sends counter staff to the counter instead', function () {
    $this->actingAs($this->staff);

    dashGet()->assertRedirect(route('checkin.index'));
});

it('sends a guest to the login page', function () {
    dashGet()->assertRedirect(route('login'));
});

// --- the four numbers --------------------------------------------------------

it('counts a voter once however many programs they attend, but every attendance', function () {
    $voter = dashVoter();

    dashAttend($voter, dashProgram());
    dashAttend($voter, dashProgram());
    dashAttend(dashVoter(), dashProgram());

    $this->actingAs($this->officer);

    dashGet()->assertInertia(fn (Assert $page) => $page->where('kpis.voters_reached', 2)->where('kpis.attendances', 3));
});

it('keeps temporary participants out of the voter count and the districts', function () {
    $participant = TemporaryParticipant::factory()->create(['workspace_id' => $this->pejabat->id]);

    dashAttend(dashVoter(), dashProgram());
    dashAttend($participant, dashProgram());

    $this->actingAs($this->officer);

    dashGet()->assertInertia(fn (Assert $page) => $page
        ->where('kpis.voters_reached', 1)
        ->where('kpis.temporary_reached', 1)
        ->where('kpis.attendances', 2)
        ->where('duns', fn ($duns) => collect($duns)->sum('reached') === 1));
});

it('counts only confirmed aid', function () {
    $program = dashProgram();
    $a = dashVoter();
    $b = dashVoter();

    dashAid($a, $program);
    dashAid($b, $program, confirmed: false);

    $this->actingAs($this->officer);

    dashGet()->assertInertia(fn (Assert $page) => $page
        ->where('kpis.aid_recipients', 1)
        ->where('kpis.aid_deliveries', 1)
        ->where('districts', fn ($rows) => collect($rows)->sum('aid_recipients') === 1));
});

it('counts a recipient once but every delivery, and adds up the quantity', function () {
    $voter = dashVoter();
    $program = dashProgram();
    $other = AidType::factory()->create(['workspace_id' => $this->pejabat->id]);

    dashAid($voter, $program, attributes: ['quantity' => 3]);
    dashAid($voter, $program, attributes: ['quantity' => 2, 'aid_type_id' => $other->id]);

    $this->actingAs($this->officer);

    dashGet()->assertInertia(fn (Assert $page) => $page
        ->where('kpis.aid_recipients', 1)
        ->where('kpis.aid_deliveries', 2)
        ->where('kpis.aid_quantity', 5));
});

it('treats a temporary participant as an aid recipient like anyone else', function () {
    $participant = TemporaryParticipant::factory()->create(['workspace_id' => $this->pejabat->id]);

    dashAid($participant, dashProgram());
    dashAid(dashVoter(), dashProgram());

    $this->actingAs($this->officer);

    dashGet()->assertInertia(fn (Assert $page) => $page
        ->where('kpis.aid_recipients', 2)
        ->where('kpis.aid_recipients_voters', 1)
        ->where('kpis.aid_recipients_temporary', 1));
});

it('shows zeros when nothing has happened yet', function () {
    $this->actingAs($this->viewer);

    dashGet()->assertInertia(fn (Assert $page) => $page
        ->where('kpis.voters_reached', 0)
        ->where('kpis.attendances', 0)
        ->where('kpis.aid_recipients', 0)
        ->where('kpis.aid_deliveries', 0)
        ->where('districts', fn ($rows) => collect($rows)->sum('reached') === 0));
});

// --- districts and DUNs ------------------------------------------------------

it('groups unique voters by polling district and lists every district, even with none', function () {
    $program = dashProgram();
    $repeat = dashVoter($this->likas);

    dashAttend($repeat, $program);
    dashAttend($repeat, dashProgram());
    dashAttend(dashVoter($this->likas), $program);
    dashAttend(dashVoter($this->gudon), $program);
    dashAid($repeat, $program);

    $this->actingAs($this->officer);

    dashGet()->assertInertia(fn (Assert $page) => $page
        ->has('districts', 26)
        ->where('districts.0.code', '171/16/01')
        ->where('districts', function ($rows) {
            $rows = collect($rows)->keyBy('code');

            return $rows['171/17/03']['reached'] === 2
                && $rows['171/17/03']['aid_recipients'] === 1
                && $rows['171/17/03']['name'] === 'Kampung Likas'
                && $rows['171/17/03']['dun_code'] === 'N.17'
                && $rows['171/16/02']['reached'] === 1
                && $rows['171/18/11']['reached'] === 0;
        }));
});

it('adds the districts up per DUN', function () {
    $program = dashProgram();

    dashAttend(dashVoter($this->likas), $program);
    dashAttend(dashVoter($this->likas), $program);
    dashAttend(dashVoter($this->gudon), $program);

    $this->actingAs($this->officer);

    dashGet()->assertInertia(fn (Assert $page) => $page
        ->has('duns', 3)
        ->where('duns', fn ($rows) => collect($rows)->pluck('reached', 'code')->all() === ['N.16' => 1, 'N.17' => 2, 'N.18' => 0]));
});

// --- one workspace at a time -------------------------------------------------

it('never counts the other workspace', function () {
    $theirProgram = dashProgram($this->parti);
    $voter = dashVoter();

    dashAttend($voter, $theirProgram);
    AidHandoff::factory()->confirmedBy($this->officer)->create(['workspace_id' => $this->parti->id, 'program_id' => $theirProgram->id, 'voter_id' => $voter->id]);

    dashAttend(dashVoter(), dashProgram());

    $this->actingAs($this->officer);

    dashGet()->assertInertia(fn (Assert $page) => $page
        ->where('kpis.voters_reached', 1)
        ->where('kpis.attendances', 1)
        ->where('kpis.aid_deliveries', 0));
});

it('puts only its own programs in the filter list, and no drafts', function () {
    dashProgram(attributes: ['name' => 'Program Pejabat']);
    dashProgram($this->parti, ['name' => 'Program Rahsia Parti']);
    Program::factory()->create(['workspace_id' => $this->pejabat->id, 'name' => 'Masih Draf']);

    $this->actingAs($this->officer);

    $response = dashGet();

    $response->assertInertia(fn (Assert $page) => $page->has('programs', 1)->where('programs.0.name', 'Program Pejabat'));

    expect($response->getContent())->not->toContain('Rahsia Parti')->not->toContain('Masih Draf');
});

// --- filters -----------------------------------------------------------------

it('filters by program', function () {
    $one = dashProgram();
    $two = dashProgram();

    dashAttend(dashVoter(), $one);
    dashAttend(dashVoter(), $two);
    dashAttend(dashVoter(), $two);
    dashAid(dashVoter(), $two);

    $this->actingAs($this->officer);

    dashGet(['program_id' => $two->id])->assertInertia(fn (Assert $page) => $page
        ->where('filters.program_id', $two->id)
        ->where('kpis.attendances', 2)
        ->where('kpis.voters_reached', 2)
        ->where('kpis.aid_deliveries', 1));

    dashGet(['program_id' => $one->id])->assertInertia(fn (Assert $page) => $page->where('kpis.attendances', 1)->where('kpis.aid_deliveries', 0));
});

it('filters by program date, and dates loose aid by the day it was confirmed', function () {
    $early = dashProgram(attributes: ['held_on' => '2026-03-10']);
    $late = dashProgram(attributes: ['held_on' => '2026-09-10']);

    dashAttend(dashVoter(), $early);
    dashAttend(dashVoter(), $late);
    dashAid(dashVoter(), $late);
    dashAid(dashVoter(), null, attributes: ['confirmed_at' => '2026-03-15 10:00:00']);
    dashAid(dashVoter(), null, attributes: ['confirmed_at' => '2026-09-15 10:00:00']);

    $this->actingAs($this->officer);

    dashGet(['from' => '2026-03-01', 'to' => '2026-03-31'])->assertInertia(fn (Assert $page) => $page
        ->where('kpis.attendances', 1)
        ->where('kpis.aid_deliveries', 1));

    dashGet(['from' => '2026-09-01'])->assertInertia(fn (Assert $page) => $page
        ->where('kpis.attendances', 1)
        ->where('kpis.aid_deliveries', 2));

    dashGet()->assertInertia(fn (Assert $page) => $page->where('kpis.attendances', 2)->where('kpis.aid_deliveries', 3));
});

it('refuses a program of the other workspace and a backwards date range', function () {
    $theirs = dashProgram($this->parti);

    $this->actingAs($this->officer);

    dashGet(['program_id' => $theirs->id])->assertSessionHasErrors('program_id');
    dashGet(['from' => '2026-05-01', 'to' => '2026-04-01'])->assertSessionHasErrors('to');
    dashGet(['from' => 'bukan-tarikh'])->assertSessionHasErrors('from');
});

// --- privacy -----------------------------------------------------------------

it('sends counts only: no names and no ICs', function () {
    $voter = dashVoter(name: 'Pengundi Rahsia Contoh');
    $participant = TemporaryParticipant::factory()->create(['workspace_id' => $this->pejabat->id, 'name' => 'Peserta Rahsia Contoh']);
    $program = dashProgram();

    dashAttend($voter, $program);
    dashAttend($participant, $program);
    dashAid($voter, $program);

    $this->actingAs($this->viewer);

    $content = dashGet()->getContent();

    expect($content)
        ->not->toContain('Rahsia Contoh')
        ->not->toContain($voter->ic_hash)
        ->not->toContain($voter->ic_encrypted)
        ->not->toContain($participant->ic_hash);
});

// --- the boundary shapes -----------------------------------------------------

it('serves the boundary shapes to people who may see the dashboard', function (string $layer, int $shapes) {
    $this->actingAs($this->viewer);

    $response = $this->get(route('dashboard.boundaries', $layer))->assertOk();

    expect($response->headers->get('Content-Type'))->toContain('geo+json')
        ->and(json_decode($response->getFile()->getContent(), true)['features'])->toHaveCount($shapes);
})->with([['duns', 3], ['pdms', 26]]);

it('keeps the boundary shapes from counter staff, guests and unknown layers', function () {
    $this->get(route('dashboard.boundaries', 'duns'))->assertRedirect(route('login'));

    $this->actingAs($this->staff)->get(route('dashboard.boundaries', 'duns'))->assertForbidden();

    $this->actingAs($this->viewer)->get('/dashboard/boundaries/rahsia')->assertNotFound();
});
