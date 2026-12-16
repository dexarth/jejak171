<?php

use App\Enums\AuditAction;
use App\Enums\Bangsa;
use App\Enums\WorkspaceRole;
use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\Counter;
use App\Models\Program;
use App\Models\TemporaryParticipant;
use App\Models\User;
use App\Models\Voter;
use App\Models\VoterProfile;
use App\Models\Workspace;

// Entries typed at a counter while the device had no connection, sent in a batch afterwards.
// Every IC has "00" place-of-birth digits, so none of them can belong to a real person.

beforeEach(function () {
    $this->pejabat = Workspace::factory()->create(['key' => 'pejabat_yb', 'name' => 'Pejabat YB']);
    $this->parti = Workspace::factory()->create(['key' => 'parti', 'name' => 'Parti']);

    $this->staff = User::factory()->inWorkspace($this->pejabat, WorkspaceRole::CounterStaff)->create();

    $this->program = Program::factory()->open()->create(['workspace_id' => $this->pejabat->id]);
    $this->counter = Counter::factory()->create(['workspace_id' => $this->pejabat->id, 'program_id' => $this->program->id]);

    $this->ic = '900101001234';
    $this->voter = Voter::factory()->create(['ic' => $this->ic, 'name' => 'Pengundi Contoh A']);

    $this->outsiderIc = '800202007777'; // on nobody's roll
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function offEntry(array $overrides = []): array
{
    static $n = 0;

    return [
        'client_id' => 'entri-'.++$n,
        'ic' => '900101001234',
        'name' => null,
        'bangsa' => 'tidak_dinyatakan',
        'privacy_notice_confirmed' => true,
        'counter_id' => test()->counter->id,
        'recorded_at' => now()->subMinutes(20)->toIso8601String(),
        ...$overrides,
    ];
}

/**
 * @param  list<array<string, mixed>>  $entries
 */
function offSync(array $entries, ?Program $program = null)
{
    return test()->postJson(route('checkin.sync', $program ?? test()->program), ['entries' => $entries]);
}

function offStatus($response, int $index = 0): string
{
    return $response->json("results.$index.status");
}

// --- the three outcomes ------------------------------------------------------------

it('records a voter on the roll and discards the name typed for them', function () {
    $this->actingAs($this->staff);

    $response = offSync([offEntry(['client_id' => 'a', 'name' => 'Nama Yang Ditaip'])])->assertOk();

    expect($response->json('results'))->toBe([['client_id' => 'a', 'status' => 'recorded', 'message' => null]])
        ->and($response->json('attendance_count'))->toBe(1);

    $attendance = Attendance::sole();

    expect($attendance)
        ->voter_id->toBe($this->voter->id)
        ->counter_id->toBe($this->counter->id)
        ->recorded_by->toBe($this->staff->id)
        ->and(TemporaryParticipant::withoutGlobalScopes()->count())->toBe(0);
});

it('registers a temporary participant for an IC that is not on the roll, using the typed name', function () {
    $this->actingAs($this->staff);

    expect(offStatus(offSync([offEntry(['ic' => $this->outsiderIc, 'name' => 'Peserta Contoh B', 'bangsa' => 'melayu'])])))->toBe('recorded');

    $participant = TemporaryParticipant::sole();

    expect($participant)->name->toBe('Peserta Contoh B')->bangsa->toBe(Bangsa::from('melayu'))
        ->and(Attendance::sole()->temporary_participant_id)->toBe($participant->id);
});

it('records someone already registered as a temporary participant without registering them again', function () {
    $participant = TemporaryParticipant::factory()->create(['workspace_id' => $this->pejabat->id, 'ic' => $this->outsiderIc, 'name' => 'Peserta Contoh B']);

    $this->actingAs($this->staff);

    expect(offStatus(offSync([offEntry(['ic' => $this->outsiderIc, 'name' => 'Nama Lain'])])))->toBe('recorded');

    expect(TemporaryParticipant::count())->toBe(1)
        ->and(Attendance::sole()->temporary_participant_id)->toBe($participant->id)
        ->and($participant->fresh()->name)->toBe('Peserta Contoh B');
});

it('asks for a review when an unknown IC came with no name', function () {
    $this->actingAs($this->staff);

    $response = offSync([offEntry(['ic' => $this->outsiderIc, 'name' => ''])]);

    expect(offStatus($response))->toBe('needs_review')
        ->and($response->json('results.0.message'))->toContain('tiada nama')
        ->and(Attendance::count())->toBe(0)
        ->and(TemporaryParticipant::count())->toBe(0);
});

// --- safe to send twice ------------------------------------------------------------

it('can be sent again after a lost answer without recording anyone twice', function () {
    $this->actingAs($this->staff);

    $batch = [offEntry(['client_id' => 'a']), offEntry(['client_id' => 'b', 'ic' => $this->outsiderIc, 'name' => 'Peserta Contoh B'])];

    $first = offSync($batch);
    $second = offSync($batch);

    expect(offStatus($first, 0))->toBe('recorded')->and(offStatus($first, 1))->toBe('recorded')
        ->and(offStatus($second, 0))->toBe('already_recorded')->and(offStatus($second, 1))->toBe('already_recorded')
        ->and(Attendance::count())->toBe(2)
        ->and(TemporaryParticipant::count())->toBe(1);
});

it('treats a person already recorded online as already recorded', function () {
    Attendance::factory()->create(['workspace_id' => $this->pejabat->id, 'program_id' => $this->program->id, 'counter_id' => $this->counter->id, 'voter_id' => $this->voter->id, 'recorded_by' => $this->staff->id]);

    $this->actingAs($this->staff);

    expect(offStatus(offSync([offEntry()])))->toBe('already_recorded')->and(Attendance::count())->toBe(1);
});

it('records a person once when two counters queued them', function () {
    $this->actingAs($this->staff);

    $response = offSync([offEntry(['client_id' => 'k1']), offEntry(['client_id' => 'k2'])]);

    expect(offStatus($response, 0))->toBe('recorded')->and(offStatus($response, 1))->toBe('already_recorded')->and(Attendance::count())->toBe(1);
});

// --- one bad entry does not hold up the others -------------------------------------

it('reports a bad entry on its own and still records the good ones', function (array $bad, string $expected) {
    $this->actingAs($this->staff);

    $response = offSync([offEntry($bad), offEntry(['client_id' => 'baik', 'ic' => '900102001111', 'name' => 'Peserta Contoh C'])]);

    expect(offStatus($response, 0))->toBe('needs_review')
        ->and($response->json('results.0.message'))->toContain($expected)
        ->and(offStatus($response, 1))->toBe('recorded')
        ->and(Attendance::count())->toBe(1);
})->with([
    'invalid IC' => [['ic' => '12345'], 'IC'],
    'privacy notice not confirmed' => [['privacy_notice_confirmed' => false], 'privasi'],
    'unknown Bangsa' => [['bangsa' => 'bukan-bangsa'], 'Bangsa'],
    'counter of another program' => [['counter_id' => 999999], 'Kaunter'],
]);

it('refuses a counter that belongs to another program', function () {
    $other = Program::factory()->open()->create(['workspace_id' => $this->pejabat->id]);
    $theirs = Counter::factory()->create(['workspace_id' => $this->pejabat->id, 'program_id' => $other->id]);

    $this->actingAs($this->staff);

    expect(offStatus(offSync([offEntry(['counter_id' => $theirs->id])])))->toBe('needs_review')->and(Attendance::count())->toBe(0);
});

// --- what is saved -----------------------------------------------------------------

it('keeps the time the device says the person arrived', function () {
    $arrived = now()->subHours(3)->startOfSecond();

    $this->actingAs($this->staff);

    offSync([offEntry(['recorded_at' => $arrived->toIso8601String()])]);

    expect(Attendance::sole()->recorded_at->equalTo($arrived))->toBeTrue();
});

it('does not believe a device clock that is far in the past or in the future', function (string $when) {
    $this->actingAs($this->staff);

    offSync([offEntry(['recorded_at' => $when])]);

    expect(Attendance::sole()->recorded_at->diffInSeconds(now(), absolute: true))->toBeLessThan(10);
})->with([
    'a year ago' => fn () => now()->subYear()->toIso8601String(),
    'next week' => fn () => now()->addWeek()->toIso8601String(),
    'nonsense' => fn () => 'bukan-tarikh',
]);

it('saves a declared Bangsa for a voter in the workspace profile, and audits the entry as offline', function () {
    $this->actingAs($this->staff);

    offSync([offEntry(['bangsa' => 'melayu'])]);

    expect(VoterProfile::where('voter_id', $this->voter->id)->sole()->bangsa)->toBe(Bangsa::from('melayu'));

    $row = AuditLog::withoutGlobalScopes()->where('action', AuditAction::AttendanceRecorded)->sole();

    expect($row->changes)->toMatchArray(['via' => 'offline_sync'])
        ->and(json_encode($row->toArray()))->not->toContain($this->ic);
});

it('never sends an IC or a name back', function () {
    $this->actingAs($this->staff);

    $content = offSync([offEntry(), offEntry(['ic' => $this->outsiderIc, 'name' => 'Peserta Rahsia Contoh'])])->getContent();

    expect($content)->not->toContain($this->ic)->not->toContain($this->outsiderIc)->not->toContain('Rahsia')->not->toContain('Pengundi Contoh A');
});

// --- who may sync, and what ---------------------------------------------------------

it('lets counter staff, Pegawai and Pentadbir sync', function (WorkspaceRole $role) {
    $user = User::factory()->withTwoFactor()->inWorkspace($this->pejabat, $role)->create();

    $this->actingAs($user);

    expect(offStatus(offSync([offEntry()])))->toBe('recorded');
})->with([WorkspaceRole::CounterStaff, WorkspaceRole::Officer, WorkspaceRole::Admin]);

it('forbids viewers and guests', function () {
    $viewer = User::factory()->inWorkspace($this->pejabat, WorkspaceRole::Viewer)->create();

    $this->actingAs($viewer);
    offSync([offEntry()])->assertForbidden();

    auth()->logout();
    $this->post(route('checkin.sync', $this->program), ['entries' => [offEntry()]])->assertRedirect(route('login'));

    expect(Attendance::count())->toBe(0);
});

it('refuses the whole batch once registration is closed', function () {
    $this->program->update(['status' => 'completed']);

    $this->actingAs($this->staff);

    offSync([offEntry()])->assertForbidden();

    expect(Attendance::count())->toBe(0);
});

it('answers not found for a program of the other workspace', function () {
    $theirs = Program::factory()->open()->create(['workspace_id' => $this->parti->id]);

    $this->actingAs($this->staff);

    offSync([offEntry()], $theirs)->assertNotFound();
});

it('does not match a temporary participant of the other workspace', function () {
    TemporaryParticipant::factory()->create(['workspace_id' => $this->parti->id, 'ic' => $this->outsiderIc, 'name' => 'Peserta Parti Contoh']);

    $this->actingAs($this->staff);

    expect(offStatus(offSync([offEntry(['ic' => $this->outsiderIc, 'name' => 'Peserta Contoh B'])])))->toBe('recorded');

    expect(TemporaryParticipant::count())->toBe(1)
        ->and(TemporaryParticipant::sole()->name)->toBe('Peserta Contoh B');
});

it('accepts batches of up to 50 entries and nothing outside that', function () {
    $this->actingAs($this->staff);

    $this->postJson(route('checkin.sync', $this->program), ['entries' => []])->assertUnprocessable();
    $this->postJson(route('checkin.sync', $this->program), [])->assertUnprocessable();
    $this->postJson(route('checkin.sync', $this->program), ['entries' => array_map(fn () => offEntry(), range(1, 51))])->assertUnprocessable();
    $this->postJson(route('checkin.sync', $this->program), ['entries' => [['ic' => '900101001234']]])->assertUnprocessable();

    expect(Attendance::count())->toBe(0);
});

it('records an offline entry with no privacy confirmation while the notice is not required, and sends it to review when it is', function () {
    $this->actingAs($this->staff);

    config(['jejak.privacy_notice_required' => false]);
    $response = offSync([offEntry(['privacy_notice_confirmed' => false])]);

    expect(offStatus($response))->toBe('recorded');

    config(['jejak.privacy_notice_required' => true]);
    $response = offSync([offEntry(['ic' => '800202007777', 'name' => 'Peserta Contoh B', 'privacy_notice_confirmed' => false])]);

    expect(offStatus($response))->toBe('needs_review');
});
