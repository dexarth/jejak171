<?php

use App\Enums\ActivityType;
use App\Enums\AidStatus;
use App\Enums\AuditAction;
use App\Enums\ReviewStatus;
use App\Enums\WorkspaceRole;
use App\Models\AidHandoff;
use App\Models\AidType;
use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\Counter;
use App\Models\Program;
use App\Models\TemporaryParticipant;
use App\Models\User;
use App\Models\Voter;
use App\Models\Workspace;
use Inertia\Testing\AssertableInertia as Assert;

// Bantuan, Sejarah Individu and the review of temporary participants.
// Every IC below has "00" place-of-birth digits, so none of them can belong to a real person.

// These tests cover aid with confirmation switched on (a handoff is pending until a Pegawai or Pentadbir confirms it).
// The tests at the end of the file cover the default, with confirmation off.
beforeEach(function () {
    config()->set('jejak.aid_requires_confirmation', true);

    $this->pejabat = Workspace::factory()->create(['key' => 'pejabat_yb', 'name' => 'Pejabat YB']);
    $this->parti = Workspace::factory()->create(['key' => 'parti', 'name' => 'Parti']);

    $this->admin = User::factory()->withTwoFactor()->inWorkspace($this->pejabat, WorkspaceRole::Admin)->create(['name' => 'Pentadbir Contoh']);
    $this->officer = User::factory()->withTwoFactor()->inWorkspace($this->pejabat, WorkspaceRole::Officer)->create(['name' => 'Pegawai Contoh']);
    $this->staff = User::factory()->inWorkspace($this->pejabat, WorkspaceRole::CounterStaff)->create(['name' => 'Petugas Contoh']);
    $this->viewer = User::factory()->inWorkspace($this->pejabat, WorkspaceRole::Viewer)->create(['name' => 'Pemerhati Contoh']);

    $this->program = Program::factory()->open()->create(['workspace_id' => $this->pejabat->id, 'name' => 'Program Contoh']);
    $this->counter = Counter::factory()->create(['workspace_id' => $this->pejabat->id, 'program_id' => $this->program->id, 'name' => 'Kaunter 01']);

    $this->ic = '900101001234';
    $this->voter = Voter::factory()->create(['ic' => $this->ic, 'name' => 'Pengundi Contoh A']);

    $this->participantIc = '800202007777'; // on nobody's roll
    $this->participant = TemporaryParticipant::factory()->create(['workspace_id' => $this->pejabat->id, 'ic' => $this->participantIc, 'name' => 'Peserta Contoh B']);

    $this->bakul = AidType::factory()->create(['workspace_id' => $this->pejabat->id, 'name' => 'Bakul Contoh']);
});

function aidAudit(AuditAction $action)
{
    return AuditLog::withoutGlobalScopes()->where('action', $action);
}

function aidAttend(Voter|TemporaryParticipant $subject, ?Program $program = null): Attendance
{
    $program ??= test()->program;
    $counter = Counter::withoutGlobalScopes()->where('program_id', $program->id)->first()
        ?? Counter::factory()->create(['workspace_id' => $program->workspace_id, 'program_id' => $program->id]);

    return Attendance::factory()->create([
        'workspace_id' => $program->workspace_id,
        'program_id' => $program->id,
        'counter_id' => $counter->id,
        'voter_id' => $subject instanceof Voter ? $subject->id : null,
        'temporary_participant_id' => $subject instanceof TemporaryParticipant ? $subject->id : null,
        'recorded_by' => test()->staff->id,
    ]);
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function aidInput(array $overrides = []): array
{
    return ['aid_type_id' => test()->bakul->id, 'quantity' => 2, 'program_id' => test()->program->id, ...$overrides];
}

function aidHandoff(array $state = [], ?User $confirmedBy = null): AidHandoff
{
    $factory = AidHandoff::factory();

    if ($confirmedBy !== null) {
        $factory = $factory->confirmedBy($confirmedBy);
    }

    return $factory->create([
        'workspace_id' => test()->pejabat->id,
        'voter_id' => test()->voter->id,
        'aid_type_id' => test()->bakul->id,
        'recorded_by' => test()->staff->id,
        ...$state,
    ]);
}

// --- Jenis Bantuan -------------------------------------------------------------

it('lets only the Pentadbir manage aid types', function (WorkspaceRole $role, bool $allowed) {
    $user = User::factory()->withTwoFactor()->inWorkspace($this->pejabat, $role)->create();

    $this->actingAs($user);

    $statuses = [
        $this->get(route('aid-types.index'))->status(),
        $this->post(route('aid-types.store'), ['name' => 'Beras Contoh'])->status(),
        $this->patch(route('aid-types.update', $this->bakul), ['is_active' => false])->status(),
    ];

    if ($allowed) {
        expect($statuses[0])->toBe(200)->and($statuses[1])->toBe(302);
        expect(AidType::where('name', 'Beras Contoh')->exists())->toBeTrue();
    } else {
        expect($statuses)->each->toBe(403);
        expect(AidType::where('name', 'Beras Contoh')->exists())->toBeFalse()
            ->and($this->bakul->fresh()->is_active)->toBeTrue();
    }
})->with([
    'Pentadbir' => [WorkspaceRole::Admin, true],
    'Pegawai' => [WorkspaceRole::Officer, false],
    'Petugas Kaunter' => [WorkspaceRole::CounterStaff, false],
    'Pemerhati' => [WorkspaceRole::Viewer, false],
]);

it('starts with no aid types and lists them with how often they were used', function () {
    AidType::withoutGlobalScopes()->delete();

    $this->actingAs($this->admin)->get(route('aid-types.index'))
        ->assertInertia(fn (Assert $page) => $page->component('aid-types/index')->has('aid_types', 0));

    $type = AidType::factory()->create(['workspace_id' => $this->pejabat->id, 'name' => 'Beras Contoh']);
    aidHandoff(['aid_type_id' => $type->id]);

    $this->get(route('aid-types.index'))
        ->assertInertia(fn (Assert $page) => $page->has('aid_types', 1)->where('aid_types.0.name', 'Beras Contoh')->where('aid_types.0.handoffs', 1));
});

it('renames and switches off an aid type without deleting it', function () {
    $this->actingAs($this->admin);

    $this->patch(route('aid-types.update', $this->bakul), ['name' => 'Bakul Makanan'])->assertRedirect();
    $this->patch(route('aid-types.update', $this->bakul), ['is_active' => false])->assertRedirect();

    expect($this->bakul->fresh())->name->toBe('Bakul Makanan')->is_active->toBeFalse();
});

it('keeps aid type names unique inside a workspace only', function () {
    AidType::factory()->create(['workspace_id' => $this->parti->id, 'name' => 'Beras Contoh']);

    $this->actingAs($this->admin);

    $this->post(route('aid-types.store'), ['name' => 'Bakul Contoh'])->assertSessionHasErrors('name');
    $this->post(route('aid-types.store'), ['name' => 'Beras Contoh'])->assertSessionDoesntHaveErrors();

    expect(AidType::where('name', 'Beras Contoh')->count())->toBe(1);
});

it('answers not found for an aid type of the other workspace', function () {
    $theirs = AidType::factory()->create(['workspace_id' => $this->parti->id]);

    $this->actingAs($this->admin)->patch(route('aid-types.update', $theirs), ['is_active' => false])->assertNotFound();

    expect($theirs->fresh()->is_active)->toBeTrue();
});

// --- recording a handoff -------------------------------------------------------

it('lets a Pegawai record aid for a voter, pending until confirmed', function () {
    $this->actingAs($this->officer)
        ->post(route('voters.aid.store', $this->voter), aidInput(['notes' => 'Diserahkan di pintu']))
        ->assertRedirect(route('voters.history', $this->voter));

    $handoff = AidHandoff::sole();

    expect($handoff)
        ->voter_id->toBe($this->voter->id)
        ->temporary_participant_id->toBeNull()
        ->program_id->toBe($this->program->id)
        ->quantity->toBe(2)
        ->status->toBe(AidStatus::Pending)
        ->recorded_by->toBe($this->officer->id)
        ->confirmed_by->toBeNull()
        ->confirmed_at->toBeNull();
});

it('treats a temporary participant exactly like a voter when recording aid', function () {
    $this->actingAs($this->officer)
        ->post(route('participants.aid.store', $this->participant), aidInput())
        ->assertRedirect(route('participants.history', $this->participant));

    expect(AidHandoff::sole())
        ->voter_id->toBeNull()
        ->temporary_participant_id->toBe($this->participant->id)
        ->status->toBe(AidStatus::Pending);
});

it('links the handoff to the attendance at that program', function () {
    $attendance = aidAttend($this->voter);

    $this->actingAs($this->officer)->post(route('voters.aid.store', $this->voter), aidInput());

    expect(AidHandoff::sole()->attendance_id)->toBe($attendance->id);
});

it('records aid with no program at all', function () {
    $this->actingAs($this->officer)->post(route('voters.aid.store', $this->voter), aidInput(['program_id' => null]))->assertSessionDoesntHaveErrors();

    expect(AidHandoff::sole())->program_id->toBeNull()->attendance_id->toBeNull();
});

it('writes an audit row for a recorded handoff that holds no personal data', function () {
    $this->actingAs($this->officer)->post(route('voters.aid.store', $this->voter), aidInput());

    $row = aidAudit(AuditAction::AidRecorded)->sole();

    expect($row->user_id)->toBe($this->officer->id)
        ->and($row->changes)->toBe(['program_id' => $this->program->id, 'aid_type_id' => $this->bakul->id, 'quantity' => 2, 'subject' => 'voter', 'counted_on_record' => false]);

    $dump = json_encode($row->toArray());

    expect($dump)->not->toContain($this->ic)->not->toContain('Pengundi Contoh A');
});

it('refuses aid when the aid type is switched off', function () {
    $this->bakul->update(['is_active' => false]);

    $this->actingAs($this->officer)->post(route('voters.aid.store', $this->voter), aidInput())->assertSessionHasErrors('aid_type_id');

    expect(AidHandoff::count())->toBe(0);
});

it('refuses an aid type of the other workspace', function () {
    $theirs = AidType::factory()->create(['workspace_id' => $this->parti->id]);

    $this->actingAs($this->officer)->post(route('voters.aid.store', $this->voter), aidInput(['aid_type_id' => $theirs->id]))->assertSessionHasErrors('aid_type_id');

    expect(AidHandoff::withoutGlobalScopes()->count())->toBe(0);
});

it('refuses aid at a program that hands out none', function () {
    $programOnly = Program::factory()->open()->create(['workspace_id' => $this->pejabat->id, 'activity_type' => ActivityType::ProgramOnly]);

    $this->actingAs($this->officer)->post(route('voters.aid.store', $this->voter), aidInput(['program_id' => $programOnly->id]))->assertSessionHasErrors('program_id');

    expect(AidHandoff::count())->toBe(0);
});

it('refuses aid at a draft program or a program of the other workspace', function () {
    $draft = Program::factory()->create(['workspace_id' => $this->pejabat->id]);
    $theirs = Program::factory()->open()->create(['workspace_id' => $this->parti->id]);

    $this->actingAs($this->officer);

    $this->post(route('voters.aid.store', $this->voter), aidInput(['program_id' => $draft->id]))->assertSessionHasErrors('program_id');
    $this->post(route('voters.aid.store', $this->voter), aidInput(['program_id' => $theirs->id]))->assertSessionHasErrors('program_id');

    expect(AidHandoff::withoutGlobalScopes()->count())->toBe(0);
});

it('refuses the same aid type twice for one person at one program', function () {
    $this->actingAs($this->officer);

    $this->post(route('voters.aid.store', $this->voter), aidInput())->assertSessionDoesntHaveErrors();
    $this->post(route('voters.aid.store', $this->voter), aidInput())->assertSessionHasErrors();

    $other = AidType::factory()->create(['workspace_id' => $this->pejabat->id]);

    $this->post(route('voters.aid.store', $this->voter), aidInput(['aid_type_id' => $other->id]))->assertSessionDoesntHaveErrors();

    expect(AidHandoff::count())->toBe(2);
});

it('refuses a quantity below one or above the limit', function (mixed $quantity) {
    $this->actingAs($this->officer)->post(route('voters.aid.store', $this->voter), aidInput(['quantity' => $quantity]))->assertSessionHasErrors('quantity');

    expect(AidHandoff::count())->toBe(0);
})->with([0, -1, 1001, 'banyak', '']);

it('lets only Pegawai and Pentadbir use the history pages', function (WorkspaceRole $role) {
    $user = User::factory()->withTwoFactor()->inWorkspace($this->pejabat, $role)->create();

    $this->actingAs($user);

    $this->get(route('voters.history', $this->voter))->assertForbidden();
    $this->get(route('participants.history', $this->participant))->assertForbidden();
    $this->post(route('voters.aid.store', $this->voter), aidInput())->assertForbidden();
    $this->post(route('participants.aid.store', $this->participant), aidInput())->assertForbidden();

    expect(AidHandoff::count())->toBe(0);
})->with([WorkspaceRole::CounterStaff, WorkspaceRole::Viewer]);

it('lets both Pentadbir and Pegawai read a history', function (WorkspaceRole $role) {
    $user = User::factory()->withTwoFactor()->inWorkspace($this->pejabat, $role)->create();

    $this->actingAs($user);

    $this->get(route('voters.history', $this->voter))->assertOk()->assertInertia(fn (Assert $page) => $page->component('history/show'));
    $this->get(route('participants.history', $this->participant))->assertOk();
})->with([WorkspaceRole::Admin, WorkspaceRole::Officer]);

// --- confirming ----------------------------------------------------------------

it('lets a Pegawai or Pentadbir confirm, recording who and when', function (string $actor) {
    $handoff = aidHandoff();

    $this->actingAs($this->{$actor})->post(route('aid.confirm', $handoff))->assertRedirect();

    expect($handoff->fresh())
        ->status->toBe(AidStatus::Confirmed)
        ->confirmed_by->toBe($this->{$actor}->id)
        ->confirmed_at->not->toBeNull();

    $row = aidAudit(AuditAction::AidConfirmed)->sole();

    expect($row->user_id)->toBe($this->{$actor}->id)
        ->and(json_encode($row->toArray()))->not->toContain($this->ic);
})->with(['admin', 'officer']);

it('does not let counter staff or viewers confirm or see the aid list', function (string $actor) {
    $handoff = aidHandoff();

    $this->actingAs($this->{$actor});

    $this->get(route('aid.index'))->assertForbidden();
    $this->post(route('aid.confirm', $handoff))->assertForbidden();
    $this->delete(route('aid.destroy', $handoff))->assertForbidden();

    expect($handoff->fresh()->status)->toBe(AidStatus::Pending)
        ->and(aidAudit(AuditAction::AidConfirmed)->count())->toBe(0);
})->with(['staff', 'viewer']);

it('cannot confirm the same handoff twice', function () {
    $handoff = aidHandoff();

    $this->actingAs($this->officer);

    $this->post(route('aid.confirm', $handoff))->assertRedirect();
    $this->actingAs($this->admin)->post(route('aid.confirm', $handoff))->assertForbidden();

    expect($handoff->fresh()->confirmed_by)->toBe($this->officer->id)
        ->and(aidAudit(AuditAction::AidConfirmed)->count())->toBe(1);
});

it('never removes a confirmed handoff', function () {
    $handoff = aidHandoff(confirmedBy: $this->officer);

    $this->actingAs($this->admin)->delete(route('aid.destroy', $handoff))->assertForbidden();

    expect(AidHandoff::count())->toBe(1);
});

it('removes a pending handoff recorded by mistake and says so in the audit trail', function () {
    $handoff = aidHandoff();

    $this->actingAs($this->officer)->delete(route('aid.destroy', $handoff))->assertRedirect();

    expect(AidHandoff::count())->toBe(0)
        ->and(aidAudit(AuditAction::AidRemoved)->sole()->user_id)->toBe($this->officer->id);
});

it('answers not found for a handoff of the other workspace', function () {
    $theirs = AidHandoff::factory()->create(['workspace_id' => $this->parti->id]);

    $this->actingAs($this->officer);

    $this->post(route('aid.confirm', $theirs))->assertNotFound();
    $this->delete(route('aid.destroy', $theirs))->assertNotFound();

    expect($theirs->fresh()->status)->toBe(AidStatus::Pending);
});

// --- the aid list --------------------------------------------------------------

it('lists pending handoffs first and filters by status', function () {
    aidHandoff();
    aidHandoff(['aid_type_id' => AidType::factory()->create(['workspace_id' => $this->pejabat->id])->id], $this->officer);

    $this->actingAs($this->officer);

    $this->get(route('aid.index'))->assertInertia(fn (Assert $page) => $page
        ->component('aid/index')
        ->where('filter', 'pending')
        ->has('handoffs.data', 1)
        ->where('handoffs.data.0.status.value', 'pending'));

    $this->get(route('aid.index', ['status' => 'confirmed']))->assertInertia(fn (Assert $page) => $page->has('handoffs.data', 1)->where('handoffs.data.0.status.value', 'confirmed'));
    $this->get(route('aid.index', ['status' => 'all']))->assertInertia(fn (Assert $page) => $page->where('filter', null)->has('handoffs.data', 2));
});

it('shows only the handoffs of the active workspace, with no IC in the page', function () {
    aidHandoff();
    AidHandoff::factory()->create(['workspace_id' => $this->parti->id]);

    $response = $this->actingAs($this->officer)->get(route('aid.index', ['status' => 'all']));

    $response->assertInertia(fn (Assert $page) => $page->has('handoffs.data', 1)->where('handoffs.data.0.person.masked_ic', '******-**-1234'));

    $content = $response->getContent();

    expect($content)->not->toContain($this->ic)->not->toContain($this->voter->ic_hash)->not->toContain($this->voter->ic_encrypted);
});

it('gives a temporary participant a history link of their own in the list', function () {
    aidHandoff(['voter_id' => null, 'temporary_participant_id' => $this->participant->id]);

    $this->actingAs($this->officer)->get(route('aid.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('handoffs.data.0.person.kind', 'temporary')
            ->where('handoffs.data.0.person.name', 'Peserta Contoh B')
            ->where('handoffs.data.0.person.history_url', route('participants.history', $this->participant)));
});

// --- Sejarah Individu ----------------------------------------------------------

it('counts only confirmed aid as received', function () {
    $attendance = aidAttend($this->voter);

    $other = AidType::factory()->create(['workspace_id' => $this->pejabat->id]);

    aidHandoff(['program_id' => $this->program->id, 'attendance_id' => $attendance->id], $this->officer);
    aidHandoff(['program_id' => $this->program->id, 'attendance_id' => $attendance->id, 'aid_type_id' => $other->id]);

    $this->actingAs($this->officer)->get(route('voters.history', $this->voter))
        ->assertInertia(fn (Assert $page) => $page
            ->where('kpis.programs_attended', 1)
            ->where('kpis.aid_received', 1)
            ->where('kpis.aid_pending', 1)
            ->whereNot('kpis.latest_attendance', null)
            ->has('rows', 1)
            ->where('rows.0.program.name', 'Program Contoh')
            ->where('rows.0.attendance.counter', 'Kaunter 01')
            ->has('rows.0.aid', 2));
});

it('shows aid recorded without an attendance as a row of its own', function () {
    aidHandoff();

    $this->actingAs($this->officer)->get(route('voters.history', $this->voter))
        ->assertInertia(fn (Assert $page) => $page
            ->where('kpis.programs_attended', 0)
            ->where('kpis.aid_received', 0)
            ->where('kpis.aid_pending', 1)
            ->where('kpis.latest_attendance', null)
            ->has('rows', 1)
            ->where('rows.0.attendance', null)
            ->has('rows.0.aid', 1));
});

it('shows a temporary participant history the same way', function () {
    aidAttend($this->participant);
    aidHandoff(['voter_id' => null, 'temporary_participant_id' => $this->participant->id, 'program_id' => $this->program->id], $this->officer);

    $this->actingAs($this->officer)->get(route('participants.history', $this->participant))
        ->assertInertia(fn (Assert $page) => $page
            ->where('person.kind', 'temporary')
            ->where('kpis.programs_attended', 1)
            ->where('kpis.aid_received', 1));
});

it('keeps another workspace out of a history', function () {
    $theirs = Program::factory()->open()->create(['workspace_id' => $this->parti->id]);
    aidAttend($this->voter, $theirs);
    AidHandoff::factory()->confirmedBy($this->officer)->create(['workspace_id' => $this->parti->id, 'voter_id' => $this->voter->id]);

    $this->actingAs($this->officer)->get(route('voters.history', $this->voter))
        ->assertInertia(fn (Assert $page) => $page
            ->where('kpis.programs_attended', 0)
            ->where('kpis.aid_received', 0)
            ->has('rows', 0));
});

it('answers not found for a temporary participant of the other workspace', function () {
    $theirs = TemporaryParticipant::factory()->create(['workspace_id' => $this->parti->id]);

    $this->actingAs($this->officer);

    $this->get(route('participants.history', $theirs))->assertNotFound();
    $this->post(route('participants.aid.store', $theirs), aidInput())->assertNotFound();
    $this->post(route('participants.review', $theirs))->assertNotFound();
});

it('audits reading a history and keeps the IC out of the page and the audit row', function () {
    $response = $this->actingAs($this->officer)->get(route('voters.history', $this->voter));

    $row = aidAudit(AuditAction::ProfileViewed)->latest('id')->first();

    expect($row->changes)->toBe(['section' => 'history'])
        ->and($row->user_id)->toBe($this->officer->id);

    $response->assertInertia(fn (Assert $page) => $page->where('person.masked_ic', '******-**-1234')->where('person.name', 'Pengundi Contoh A'));

    expect($response->getContent())->not->toContain($this->ic)->not->toContain($this->voter->ic_hash)->not->toContain($this->voter->ic_encrypted);
});

it('offers only active aid types and aid-giving programs on the history page', function () {
    AidType::factory()->inactive()->create(['workspace_id' => $this->pejabat->id, 'name' => 'Lama Contoh']);
    Program::factory()->open()->create(['workspace_id' => $this->pejabat->id, 'name' => 'Tanpa Bantuan', 'activity_type' => ActivityType::ProgramOnly]);
    Program::factory()->create(['workspace_id' => $this->pejabat->id, 'name' => 'Masih Draf']);

    $response = $this->actingAs($this->officer)->get(route('voters.history', $this->voter));

    $response->assertInertia(fn (Assert $page) => $page->has('aid_types', 1)->where('aid_types.0.name', 'Bakul Contoh')->has('programs', 1)->where('programs.0.name', 'Program Contoh'));

    expect($response->getContent())->not->toContain('Lama Contoh')->not->toContain('Tanpa Bantuan')->not->toContain('Masih Draf');
});

// --- the counter -----------------------------------------------------------------

function aidCounterPost(string $ic, array $overrides = [])
{
    return test()->postJson(route('checkin.aid.store', test()->program), ['ic' => $ic, 'aid_type_id' => test()->bakul->id, 'quantity' => 1, ...$overrides]);
}

it('lets counter staff record aid for someone who attended', function () {
    aidAttend($this->voter);

    $this->actingAs($this->staff);

    aidCounterPost($this->ic)->assertCreated()->assertJson([
        'status' => 'aid_recorded',
        'aid_type' => 'Bakul Contoh',
        'quantity' => 1,
        'handoff_status' => 'Menunggu pengesahan',
        'aid_given' => [['aid_type' => 'Bakul Contoh', 'quantity' => 1, 'status' => 'Menunggu pengesahan']],
    ]);

    expect(AidHandoff::sole())
        ->voter_id->toBe($this->voter->id)
        ->program_id->toBe($this->program->id)
        ->status->toBe(AidStatus::Pending)
        ->recorded_by->toBe($this->staff->id)
        ->attendance_id->not->toBeNull();
});

it('lets counter staff record aid for a temporary participant', function () {
    aidAttend($this->participant);

    $this->actingAs($this->staff);

    aidCounterPost($this->participantIc)->assertCreated();

    expect(AidHandoff::sole())->temporary_participant_id->toBe($this->participant->id)->voter_id->toBeNull();
});

it('refuses counter aid for someone who has not attended', function () {
    $this->actingAs($this->staff);

    aidCounterPost($this->ic)->assertUnprocessable()->assertJsonValidationErrors('ic');
    aidCounterPost($this->participantIc)->assertUnprocessable()->assertJsonValidationErrors('ic');
    aidCounterPost('700303003333')->assertUnprocessable()->assertJsonValidationErrors('ic');

    expect(AidHandoff::count())->toBe(0);
});

it('refuses counter aid for the same type twice', function () {
    aidAttend($this->voter);

    $this->actingAs($this->staff);

    aidCounterPost($this->ic)->assertCreated();
    aidCounterPost($this->ic)->assertUnprocessable();

    expect(AidHandoff::count())->toBe(1);
});

it('refuses counter aid at a program that hands out none', function () {
    $this->program->update(['activity_type' => ActivityType::ProgramOnly]);
    aidAttend($this->voter);

    $this->actingAs($this->staff);

    aidCounterPost($this->ic)->assertForbidden();

    expect(AidHandoff::count())->toBe(0);
});

it('refuses counter aid once registration has closed', function () {
    aidAttend($this->voter);
    $this->program->update(['status' => 'completed']);

    $this->actingAs($this->staff);

    aidCounterPost($this->ic)->assertForbidden();
});

it('refuses counter aid for viewers and for an inactive aid type', function () {
    aidAttend($this->voter);

    $this->actingAs($this->viewer);
    aidCounterPost($this->ic)->assertForbidden();

    $this->bakul->update(['is_active' => false]);

    $this->actingAs($this->staff);
    aidCounterPost($this->ic)->assertUnprocessable()->assertJsonValidationErrors('aid_type_id');

    expect(AidHandoff::count())->toBe(0);
});

it('does not let the counter reach a program of the other workspace', function () {
    $theirs = Program::factory()->open()->create(['workspace_id' => $this->parti->id]);

    $this->actingAs($this->staff)
        ->postJson(route('checkin.aid.store', $theirs), ['ic' => $this->ic, 'aid_type_id' => $this->bakul->id, 'quantity' => 1])
        ->assertNotFound();
});

it('tells the counter what a person was already given, without any IC', function () {
    aidAttend($this->voter);
    aidHandoff(['program_id' => $this->program->id, 'quantity' => 2], $this->officer);

    $response = $this->actingAs($this->staff)->postJson(route('checkin.lookup', $this->program), ['ic' => $this->ic]);

    $response->assertOk()->assertJson(['already_attended' => true, 'aid_given' => [['aid_type' => 'Bakul Contoh', 'quantity' => 2, 'status' => 'Disahkan']]]);

    expect($response->getContent())->not->toContain($this->ic);
});

it('tells the counter whether aid is on offer and which types', function () {
    $this->actingAs($this->staff)->get(route('checkin.show', $this->program))
        ->assertInertia(fn (Assert $page) => $page->where('aid.enabled', true)->has('aid.types', 1)->where('aid.types.0.name', 'Bakul Contoh'));

    $this->program->update(['activity_type' => ActivityType::ProgramOnly]);

    $this->get(route('checkin.show', $this->program))->assertInertia(fn (Assert $page) => $page->where('aid.enabled', false));
});

it('treats a voter on the roll and a temporary participant alike at the counter', function () {
    aidAttend($this->voter);
    aidAttend($this->participant);

    $this->actingAs($this->staff);

    $a = aidCounterPost($this->ic);
    $b = aidCounterPost($this->participantIc);

    expect($a->status())->toBe($b->status())->and($a->json('handoff_status'))->toBe($b->json('handoff_status'));
});

// --- Peserta Sementara -------------------------------------------------------------

it('lists participants waiting for review first', function () {
    TemporaryParticipant::factory()->create(['workspace_id' => $this->pejabat->id, 'review_status' => ReviewStatus::ConfirmedNonVoter]);
    TemporaryParticipant::factory()->create(['workspace_id' => $this->parti->id]);

    $response = $this->actingAs($this->officer)->get(route('participants.index'));

    $response->assertInertia(fn (Assert $page) => $page
        ->component('participants/index')
        ->where('filter', 'pending')
        ->has('participants.data', 1)
        ->where('participants.data.0.name', 'Peserta Contoh B')
        ->where('participants.data.0.masked_ic', '******-**-7777')
        ->where('participants.data.0.can_review', true));

    expect($response->getContent())->not->toContain($this->participantIc);

    $this->get(route('participants.index', ['status' => 'all']))->assertInertia(fn (Assert $page) => $page->has('participants.data', 2));
});

it('lets a Pegawai or Pentadbir review a participant, recording who and when', function (string $actor) {
    $this->actingAs($this->{$actor})->post(route('participants.review', $this->participant))->assertRedirect();

    expect($this->participant->fresh())
        ->review_status->toBe(ReviewStatus::ConfirmedNonVoter)
        ->reviewed_by->toBe($this->{$actor}->id)
        ->reviewed_at->not->toBeNull();

    $row = aidAudit(AuditAction::ParticipantReviewed)->sole();

    expect($row->user_id)->toBe($this->{$actor}->id)
        ->and($row->changes)->toBe(['review_status' => 'confirmed_non_voter'])
        ->and(json_encode($row->toArray()))->not->toContain($this->participantIc)->not->toContain('Peserta Contoh B');
})->with(['admin', 'officer']);

it('does not let counter staff or viewers review or list participants', function (string $actor) {
    $this->actingAs($this->{$actor});

    $this->get(route('participants.index'))->assertForbidden();
    $this->post(route('participants.review', $this->participant))->assertForbidden();

    expect($this->participant->fresh()->review_status)->toBe(ReviewStatus::Pending);
})->with(['staff', 'viewer']);

it('cannot review a participant twice and keeps the aid they received', function () {
    aidHandoff(['voter_id' => null, 'temporary_participant_id' => $this->participant->id], $this->officer);

    $this->actingAs($this->officer);

    $this->post(route('participants.review', $this->participant))->assertRedirect();
    $this->post(route('participants.review', $this->participant))->assertForbidden();

    expect(aidAudit(AuditAction::ParticipantReviewed)->count())->toBe(1)
        ->and(AidHandoff::sole()->status)->toBe(AidStatus::Confirmed);
});

it('shows the review panel on the history of a temporary participant only', function () {
    $this->actingAs($this->officer);

    $this->get(route('participants.history', $this->participant))
        ->assertInertia(fn (Assert $page) => $page->where('review.status.value', 'pending')->where('review.can_review', true));

    $this->get(route('voters.history', $this->voter))->assertInertia(fn (Assert $page) => $page->where('review', null));
});

// --- the rules in the model --------------------------------------------------------

it('refuses a handoff with no recipient or with two', function () {
    expect(fn () => aidHandoff(['voter_id' => null]))->toThrow(LogicException::class);
    expect(fn () => aidHandoff(['temporary_participant_id' => $this->participant->id]))->toThrow(LogicException::class);
});

it('refuses a confirmed handoff that does not say who confirmed it, and the reverse', function () {
    expect(fn () => aidHandoff(['status' => AidStatus::Confirmed]))->toThrow(LogicException::class);
    expect(fn () => aidHandoff(['confirmed_by' => $this->officer->id, 'confirmed_at' => now()]))->toThrow(LogicException::class);
});

it('never changes or deletes a confirmed handoff', function () {
    $handoff = aidHandoff(confirmedBy: $this->officer);

    expect(fn () => $handoff->update(['quantity' => 99]))->toThrow(LogicException::class);
    expect(fn () => $handoff->delete())->toThrow(LogicException::class);

    expect($handoff->fresh()->quantity)->toBe(1);
});

it('files aid for a voter of the shared roll under the active workspace', function () {
    // The roll is shared by both workspaces, but the handoff belongs to the workspace that recorded it.
    $this->actingAs($this->officer)->post(route('voters.aid.store', $this->voter), aidInput())->assertSessionDoesntHaveErrors();

    expect(AidHandoff::sole()->workspace_id)->toBe($this->pejabat->id);
});

// --- aid confirmation switched off (the default) ----------------------------------

it('counts aid as soon as it is recorded when confirmation is off', function () {
    config()->set('jejak.aid_requires_confirmation', false);

    $this->actingAs($this->officer)->post(route('voters.aid.store', $this->voter), aidInput());

    expect(AidHandoff::sole())
        ->status->toBe(AidStatus::Confirmed)
        ->recorded_by->toBe($this->officer->id)
        ->confirmed_by->toBe($this->officer->id)
        ->confirmed_at->not->toBeNull();

    expect(aidAudit(AuditAction::AidRecorded)->sole()->changes)->toMatchArray(['counted_on_record' => true]);

    $this->get(route('voters.history', $this->voter))->assertInertia(fn (Assert $page) => $page
        ->where('kpis.aid_received', 1)
        ->where('kpis.aid_pending', 0)
        ->where('rows.0.aid.0.status.label', 'Direkodkan')
        ->where('aid_requires_confirmation', false));
});

it('records counter aid as counted, labelled "Direkodkan", when confirmation is off', function () {
    config()->set('jejak.aid_requires_confirmation', false);
    aidAttend($this->voter);

    $this->actingAs($this->staff);

    aidCounterPost($this->ic)->assertCreated()->assertJson([
        'handoff_status' => 'Direkodkan',
        'aid_given' => [['aid_type' => 'Bakul Contoh', 'quantity' => 1, 'status' => 'Direkodkan']],
    ]);

    expect(AidHandoff::sole())->status->toBe(AidStatus::Confirmed)->recorded_by->toBe($this->staff->id);
});

it('still stops the same person getting the same aid twice at one program when confirmation is off', function () {
    config()->set('jejak.aid_requires_confirmation', false);
    aidAttend($this->voter);

    $this->actingAs($this->staff);

    aidCounterPost($this->ic)->assertCreated();
    aidCounterPost($this->ic)->assertUnprocessable()->assertJsonValidationErrors('aid_type_id');

    expect(AidHandoff::count())->toBe(1);
});

it('lets a Pegawai or Pentadbir remove a recorded handoff when confirmation is off, and audits it', function (string $actor) {
    config()->set('jejak.aid_requires_confirmation', false);
    $handoff = aidHandoff(['status' => AidStatus::Confirmed, 'confirmed_by' => $this->officer->id, 'confirmed_at' => now()]);

    $this->actingAs($this->{$actor})->delete(route('aid.destroy', $handoff))->assertRedirect();

    expect(AidHandoff::count())->toBe(0)
        ->and(aidAudit(AuditAction::AidRemoved)->sole()->user_id)->toBe($this->{$actor}->id);
})->with(['officer', 'admin']);

it('does not let counter staff or a viewer remove a handoff when confirmation is off', function (string $actor) {
    config()->set('jejak.aid_requires_confirmation', false);
    $handoff = aidHandoff(['status' => AidStatus::Confirmed, 'confirmed_by' => $this->officer->id, 'confirmed_at' => now()]);

    $this->actingAs($this->{$actor})->delete(route('aid.destroy', $handoff))->assertForbidden();

    expect(AidHandoff::count())->toBe(1);
})->with(['staff', 'viewer']);

it('lists every handoff by default when confirmation is off', function () {
    config()->set('jejak.aid_requires_confirmation', false);
    aidHandoff(['status' => AidStatus::Confirmed, 'confirmed_by' => $this->officer->id, 'confirmed_at' => now()]);

    $this->actingAs($this->officer)->get(route('aid.index'))->assertInertia(fn (Assert $page) => $page
        ->component('aid/index')
        ->has('handoffs.data', 1)
        ->where('aid_requires_confirmation', false));
});

it('shares whether aid confirmation is on with every page', function () {
    $this->actingAs($this->officer)->get(route('aid.index'))->assertInertia(fn (Assert $page) => $page->where('aid_requires_confirmation', true));
});
