<?php

use App\Enums\ActivityType;
use App\Enums\AuditAction;
use App\Enums\ProgramStatus;
use App\Enums\WorkspaceRole;
use App\Models\AuditLog;
use App\Models\PollingDistrict;
use App\Models\Program;
use App\Models\User;
use App\Models\Workspace;
use Inertia\Testing\AssertableInertia as Assert;

// Pengurusan Program: create, edit and move programs through Draf → Pendaftaran dibuka → Selesai.

beforeEach(function () {
    $this->pejabat = Workspace::factory()->create(['key' => 'pejabat_yb', 'name' => 'Pejabat YB']);
    $this->parti = Workspace::factory()->create(['key' => 'parti', 'name' => 'Parti']);

    $this->officer = User::factory()->withTwoFactor()->inWorkspace($this->pejabat, WorkspaceRole::Officer)->create(['name' => 'Pegawai Contoh']);
});

function programUser(Workspace $workspace, WorkspaceRole $role): User
{
    return User::factory()->withTwoFactor()->inWorkspace($workspace, $role)->create();
}

function programAudit()
{
    return AuditLog::withoutGlobalScopes()->where('action', AuditAction::ProgramStatusChanged);
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function programInput(array $overrides = []): array
{
    return [
        'name' => 'Program Santuni Contoh',
        'held_on' => '2027-03-20',
        'starts_at' => '09:00',
        'ends_at' => '12:30',
        'location' => 'Dewan Contoh, Kampung Contoh',
        'polling_district_id' => null,
        'activity_type' => 'program_and_aid',
        'action' => 'draft',
        ...$overrides,
    ];
}

function programIn(Workspace $workspace, ?ProgramStatus $status = null, array $attributes = []): Program
{
    return Program::factory()->create([
        'workspace_id' => $workspace->id,
        'created_by' => User::factory()->create()->id,
        ...($status ? ['status' => $status] : []),
        ...$attributes,
    ]);
}

// --- who may use it ----------------------------------------------------------

it('lets an Admin and an Officer open the program pages', function (WorkspaceRole $role) {
    $program = programIn($this->pejabat);

    $this->actingAs(programUser($this->pejabat, $role));

    $this->get(route('programs.index'))->assertOk()->assertInertia(fn (Assert $page) => $page->component('programs/index'));
    $this->get(route('programs.create'))->assertOk()->assertInertia(fn (Assert $page) => $page->component('programs/create'));
    $this->get(route('programs.show', $program))->assertOk()->assertInertia(fn (Assert $page) => $page->component('programs/show'));
    $this->get(route('programs.edit', $program))->assertOk()->assertInertia(fn (Assert $page) => $page->component('programs/edit'));
})->with([WorkspaceRole::Admin, WorkspaceRole::Officer]);

it('forbids counter staff and viewers everywhere in Pengurusan Program', function (WorkspaceRole $role) {
    $program = programIn($this->pejabat);

    $this->actingAs(programUser($this->pejabat, $role));

    $this->get(route('programs.index'))->assertForbidden();
    $this->get(route('programs.create'))->assertForbidden();
    $this->post(route('programs.store'), programInput())->assertForbidden();
    $this->get(route('programs.show', $program))->assertForbidden();
    $this->get(route('programs.edit', $program))->assertForbidden();
    $this->patch(route('programs.update', $program), programInput(['name' => 'Diubah']))->assertForbidden();
    $this->post(route('programs.status', $program), ['status' => 'registration_open'])->assertForbidden();

    expect(Program::count())->toBe(1)
        ->and($program->fresh()->status)->toBe(ProgramStatus::Draft)
        ->and($program->fresh()->name)->not->toBe('Diubah');
})->with([WorkspaceRole::CounterStaff, WorkspaceRole::Viewer]);

it('sends a guest to the login page', function () {
    $this->get(route('programs.index'))->assertRedirect(route('login'));
    $this->post(route('programs.store'), programInput())->assertRedirect(route('login'));
});

it('keeps an Officer without two-factor out until it is on', function () {
    $officer = User::factory()->inWorkspace($this->pejabat, WorkspaceRole::Officer)->create();

    $this->actingAs($officer)->get(route('programs.index'))->assertRedirect();
});

it('uses the role in the active workspace, not in another one', function () {
    $user = User::factory()->withTwoFactor()
        ->inWorkspace($this->pejabat, WorkspaceRole::Viewer)
        ->inWorkspace($this->parti, WorkspaceRole::Officer, active: false)
        ->create();

    $this->actingAs($user)->get(route('programs.index'))->assertForbidden();

    $this->post(route('workspaces.switch', $this->parti));

    $this->get(route('programs.index'))->assertOk();
});

// --- creating ----------------------------------------------------------------

it('saves a new program as a draft for the active workspace', function () {
    $response = $this->actingAs($this->officer)->post(route('programs.store'), programInput(['action' => 'draft']));

    $program = Program::sole();

    $response->assertRedirect(route('programs.show', $program));

    expect($program->workspace_id)->toBe($this->pejabat->id)
        ->and($program->created_by)->toBe($this->officer->id)
        ->and($program->status)->toBe(ProgramStatus::Draft)
        ->and($program->name)->toBe('Program Santuni Contoh')
        ->and($program->held_on->toDateString())->toBe('2027-03-20')
        ->and(substr($program->starts_at, 0, 5))->toBe('09:00')
        ->and(substr($program->ends_at, 0, 5))->toBe('12:30')
        ->and($program->activity_type)->toBe(ActivityType::ProgramAndAid)
        ->and(programAudit()->count())->toBe(0);
});

it('opens registration straight away when Buka pendaftaran is pressed', function () {
    $this->actingAs($this->officer)->post(route('programs.store'), programInput(['action' => 'open']));

    $program = Program::sole();

    expect($program->status)->toBe(ProgramStatus::RegistrationOpen);

    $log = programAudit()->sole();

    expect($log->changes)->toBe(['from' => 'draft', 'to' => 'registration_open'])
        ->and($log->user_id)->toBe($this->officer->id)
        ->and($log->workspace_id)->toBe($this->pejabat->id)
        ->and($log->subject_id)->toBe($program->id);
});

it('saves a draft when no button value is sent', function () {
    $this->actingAs($this->officer)->post(route('programs.store'), Arr::except(programInput(), 'action'));

    expect(Program::sole()->status)->toBe(ProgramStatus::Draft);
});

it('keeps the polling district when one is chosen', function () {
    $district = PollingDistrict::factory()->create();

    $this->actingAs($this->officer)->post(route('programs.store'), programInput(['polling_district_id' => $district->id]));

    expect(Program::sole()->polling_district_id)->toBe($district->id);
});

it('cannot be given a status, workspace or creator through the request', function () {
    $this->actingAs($this->officer)->post(route('programs.store'), programInput([
        'status' => 'completed',
        'workspace_id' => $this->parti->id,
        'created_by' => 999,
    ]));

    $program = Program::sole();

    expect($program->status)->toBe(ProgramStatus::Draft)
        ->and($program->workspace_id)->toBe($this->pejabat->id)
        ->and($program->created_by)->toBe($this->officer->id);
});

it('validates a new program', function (array $overrides, string $field) {
    $this->actingAs($this->officer)
        ->post(route('programs.store'), programInput($overrides))
        ->assertSessionHasErrors($field);

    expect(Program::count())->toBe(0);
})->with([
    'no name' => [['name' => ''], 'name'],
    'name too long' => [['name' => str_repeat('a', 256)], 'name'],
    'no date' => [['held_on' => ''], 'held_on'],
    'date in the wrong format' => [['held_on' => '20/03/2027'], 'held_on'],
    'no start time' => [['starts_at' => ''], 'starts_at'],
    'time in the wrong format' => [['starts_at' => '9 pagi'], 'starts_at'],
    'ends before it starts' => [['starts_at' => '12:00', 'ends_at' => '09:00'], 'ends_at'],
    'ends when it starts' => [['starts_at' => '09:00', 'ends_at' => '09:00'], 'ends_at'],
    'no location' => [['location' => ''], 'location'],
    'unknown polling district' => [['polling_district_id' => 99999], 'polling_district_id'],
    'unknown activity type' => [['activity_type' => 'lain'], 'activity_type'],
    'unknown button' => [['action' => 'hapus'], 'action'],
]);

// --- editing -----------------------------------------------------------------

it('lets every field of a draft be changed', function () {
    $program = programIn($this->pejabat, ProgramStatus::Draft);
    $district = PollingDistrict::factory()->create();

    $this->actingAs($this->officer)
        ->patch(route('programs.update', $program), programInput([
            'name' => 'Nama Baharu',
            'held_on' => '2027-05-01',
            'starts_at' => '14:00',
            'ends_at' => '16:00',
            'location' => 'Lokasi Baharu',
            'polling_district_id' => $district->id,
            'activity_type' => 'aid_only',
        ]))
        ->assertRedirect(route('programs.show', $program));

    $program->refresh();

    expect($program->name)->toBe('Nama Baharu')
        ->and($program->held_on->toDateString())->toBe('2027-05-01')
        ->and(substr($program->starts_at, 0, 5))->toBe('14:00')
        ->and($program->location)->toBe('Lokasi Baharu')
        ->and($program->polling_district_id)->toBe($district->id)
        ->and($program->activity_type)->toBe(ActivityType::AidOnly)
        ->and($program->status)->toBe(ProgramStatus::Draft);
});

it('opens registration from the edit form of a draft', function () {
    $program = programIn($this->pejabat, ProgramStatus::Draft);

    $this->actingAs($this->officer)->patch(route('programs.update', $program), programInput(['action' => 'open']));

    expect($program->fresh()->status)->toBe(ProgramStatus::RegistrationOpen)
        ->and(programAudit()->count())->toBe(1);
});

it('keeps a program a draft when it is saved again as a draft', function () {
    $program = programIn($this->pejabat, ProgramStatus::Draft);

    $this->actingAs($this->officer)->patch(route('programs.update', $program), programInput(['action' => 'draft']));

    expect($program->fresh()->status)->toBe(ProgramStatus::Draft)
        ->and(programAudit()->count())->toBe(0);
});

it('lets the name, times, place and district change once registration is open', function () {
    $program = programIn($this->pejabat, ProgramStatus::RegistrationOpen);
    $district = PollingDistrict::factory()->create();

    $this->actingAs($this->officer)->patch(route('programs.update', $program), [
        'name' => 'Nama Dibetulkan',
        'starts_at' => '10:00',
        'ends_at' => '13:00',
        'location' => 'Dewan Lain',
        'polling_district_id' => $district->id,
    ])->assertRedirect(route('programs.show', $program));

    $program->refresh();

    expect($program->name)->toBe('Nama Dibetulkan')
        ->and(substr($program->starts_at, 0, 5))->toBe('10:00')
        ->and($program->location)->toBe('Dewan Lain')
        ->and($program->polling_district_id)->toBe($district->id)
        ->and($program->status)->toBe(ProgramStatus::RegistrationOpen);
});

it('refuses to change the date or the activity type once registration is open', function (string $field, mixed $value) {
    $program = programIn($this->pejabat, ProgramStatus::RegistrationOpen, ['held_on' => '2027-03-20', 'activity_type' => ActivityType::ProgramOnly]);

    $this->actingAs($this->officer)
        ->patch(route('programs.update', $program), [
            'name' => 'Nama Lain',
            'starts_at' => '09:00',
            'ends_at' => '12:00',
            'location' => 'Dewan',
            $field => $value,
        ])
        ->assertSessionHasErrors($field);

    $program->refresh();

    expect($program->held_on->toDateString())->toBe('2027-03-20')
        ->and($program->activity_type)->toBe(ActivityType::ProgramOnly)
        ->and($program->name)->not->toBe('Nama Lain');
})->with([
    'date' => ['held_on', '2027-04-01'],
    'activity type' => ['activity_type', 'aid_only'],
]);

it('never lets a finished or cancelled program be edited', function (ProgramStatus $status) {
    $program = programIn($this->pejabat, $status, ['name' => 'Rekod Asal']);

    $this->actingAs($this->officer);

    $this->get(route('programs.edit', $program))->assertForbidden();
    $this->patch(route('programs.update', $program), programInput(['name' => 'Diubah']))->assertForbidden();

    expect($program->fresh()->name)->toBe('Rekod Asal');
})->with([ProgramStatus::Completed, ProgramStatus::Cancelled]);

// --- moving through the stages ----------------------------------------------

it('follows the allowed stages', function (ProgramStatus $from, ProgramStatus $to) {
    $program = programIn($this->pejabat, $from);

    $this->actingAs($this->officer)
        ->post(route('programs.status', $program), ['status' => $to->value])
        ->assertRedirect(route('programs.show', $program));

    expect($program->fresh()->status)->toBe($to);

    $log = programAudit()->sole();

    expect($log->changes)->toBe(['from' => $from->value, 'to' => $to->value])
        ->and($log->user_id)->toBe($this->officer->id)
        ->and($log->workspace_id)->toBe($this->pejabat->id)
        ->and($log->subject_id)->toBe($program->id);
})->with([
    'open registration' => [ProgramStatus::Draft, ProgramStatus::RegistrationOpen],
    'finish' => [ProgramStatus::RegistrationOpen, ProgramStatus::Completed],
    'cancel a draft' => [ProgramStatus::Draft, ProgramStatus::Cancelled],
    'cancel while open' => [ProgramStatus::RegistrationOpen, ProgramStatus::Cancelled],
]);

it('refuses a move that skips or reverses a stage', function (ProgramStatus $from, ProgramStatus $to) {
    $program = programIn($this->pejabat, $from);

    $this->actingAs($this->officer)
        ->post(route('programs.status', $program), ['status' => $to->value])
        ->assertSessionHasErrors('status');

    expect($program->fresh()->status)->toBe($from)
        ->and(programAudit()->count())->toBe(0);
})->with([
    'draft straight to finished' => [ProgramStatus::Draft, ProgramStatus::Completed],
    'open back to draft' => [ProgramStatus::RegistrationOpen, ProgramStatus::Draft],
    'open to open' => [ProgramStatus::RegistrationOpen, ProgramStatus::RegistrationOpen],
    'draft to draft' => [ProgramStatus::Draft, ProgramStatus::Draft],
]);

it('never moves a finished or cancelled program again', function (ProgramStatus $from, ProgramStatus $to) {
    $program = programIn($this->pejabat, $from);

    $this->actingAs($this->officer)
        ->post(route('programs.status', $program), ['status' => $to->value])
        ->assertForbidden();

    expect($program->fresh()->status)->toBe($from)
        ->and(programAudit()->count())->toBe(0);
})->with([
    'finished back to open' => [ProgramStatus::Completed, ProgramStatus::RegistrationOpen],
    'finished to cancelled' => [ProgramStatus::Completed, ProgramStatus::Cancelled],
    'cancelled back to draft' => [ProgramStatus::Cancelled, ProgramStatus::Draft],
    'cancelled to open' => [ProgramStatus::Cancelled, ProgramStatus::RegistrationOpen],
]);

it('rejects a status that does not exist', function () {
    $program = programIn($this->pejabat);

    $this->actingAs($this->officer)
        ->post(route('programs.status', $program), ['status' => 'dipadam'])
        ->assertSessionHasErrors('status');

    expect($program->fresh()->status)->toBe(ProgramStatus::Draft);
});

it('describes the stages in the lifecycle rules', function () {
    expect(ProgramStatus::Draft->next())->toBe([ProgramStatus::RegistrationOpen, ProgramStatus::Cancelled])
        ->and(ProgramStatus::RegistrationOpen->next())->toBe([ProgramStatus::Completed, ProgramStatus::Cancelled])
        ->and(ProgramStatus::Completed->next())->toBe([])
        ->and(ProgramStatus::Cancelled->next())->toBe([])
        ->and(collect(ProgramStatus::cases())->filter->acceptsCheckIn()->values()->all())->toBe([ProgramStatus::RegistrationOpen])
        ->and(collect(ProgramStatus::cases())->filter->isEditable()->count())->toBe(2);
});

// --- the pages ---------------------------------------------------------------

it('lists the newest programs first with their stage and details', function () {
    programIn($this->pejabat, ProgramStatus::Draft, ['name' => 'Lama', 'held_on' => '2027-01-10']);
    programIn($this->pejabat, ProgramStatus::RegistrationOpen, ['name' => 'Baharu', 'held_on' => '2027-06-10']);

    $this->actingAs($this->officer)
        ->get(route('programs.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('programs/index')
            ->has('programs.data', 2)
            ->where('programs.data.0.name', 'Baharu')
            ->where('programs.data.0.status.label', 'Pendaftaran dibuka')
            ->where('programs.data.0.starts_at', '09:00')
            ->where('programs.data.1.name', 'Lama')
            ->where('programs.data.1.status.value', 'draft')
            ->where('filter', null)
            ->has('statuses', 4)
        );
});

it('filters the list by status and ignores a status that does not exist', function () {
    programIn($this->pejabat, ProgramStatus::Draft, ['name' => 'Draf']);
    programIn($this->pejabat, ProgramStatus::Completed, ['name' => 'Selesai']);

    $this->actingAs($this->officer);

    $this->get(route('programs.index', ['status' => 'completed']))
        ->assertInertia(fn (Assert $page) => $page->has('programs.data', 1)->where('programs.data.0.name', 'Selesai')->where('filter', 'completed'));

    $this->get(route('programs.index', ['status' => 'tidak-wujud']))
        ->assertInertia(fn (Assert $page) => $page->has('programs.data', 2)->where('filter', null));
});

it('pages the list', function () {
    Program::factory()->count(16)->create(['workspace_id' => $this->pejabat->id, 'created_by' => $this->officer->id]);

    $this->actingAs($this->officer)
        ->get(route('programs.index'))
        ->assertInertia(fn (Assert $page) => $page->has('programs.data', 15)->whereNot('programs.next_page_url', null)->where('programs.prev_page_url', null));
});

it('says what a program may do next', function () {
    $program = programIn($this->pejabat, ProgramStatus::RegistrationOpen);

    $this->actingAs($this->officer)
        ->get(route('programs.show', $program))
        ->assertInertia(fn (Assert $page) => $page
            ->where('program.can_edit', true)
            ->where('program.fixed_date_and_type', true)
            ->where('program.created_by', $program->creator->name)
            ->where('program.transitions.0.value', 'completed')
            ->where('program.transitions.1.value', 'cancelled')
        );

    $final = programIn($this->pejabat, ProgramStatus::Cancelled);

    $this->get(route('programs.show', $final))
        ->assertInertia(fn (Assert $page) => $page->where('program.can_edit', false)->where('program.transitions', []));
});

// --- isolation between workspaces -------------------------------------------

it('lists only the programs of the active workspace', function () {
    programIn($this->pejabat, null, ['name' => 'Program Pejabat']);
    programIn($this->parti, null, ['name' => 'Program Rahsia Parti']);

    $response = $this->actingAs($this->officer)->get(route('programs.index'));

    $response->assertInertia(fn (Assert $page) => $page->has('programs.data', 1)->where('programs.data.0.name', 'Program Pejabat'));

    expect($response->getContent())->not->toContain('Rahsia Parti');
});

it('answers not found for a program of the other workspace, and changes nothing', function () {
    $theirs = programIn($this->parti, ProgramStatus::Draft, ['name' => 'Program Parti']);

    $this->actingAs($this->officer);

    $this->get(route('programs.show', $theirs))->assertNotFound();
    $this->get(route('programs.edit', $theirs))->assertNotFound();
    $this->patch(route('programs.update', $theirs), programInput(['name' => 'Dirampas']))->assertNotFound();
    $this->post(route('programs.status', $theirs), ['status' => 'registration_open'])->assertNotFound();

    $theirs = Program::withoutGlobalScopes()->find($theirs->id);

    expect($theirs->name)->toBe('Program Parti')
        ->and($theirs->status)->toBe(ProgramStatus::Draft)
        ->and(programAudit()->count())->toBe(0);
});

it('follows the user when they switch workspace', function () {
    programIn($this->pejabat, null, ['name' => 'Program Pejabat']);
    programIn($this->parti, null, ['name' => 'Program Parti']);

    $user = User::factory()->withTwoFactor()
        ->inWorkspace($this->pejabat, WorkspaceRole::Officer)
        ->inWorkspace($this->parti, WorkspaceRole::Officer, active: false)
        ->create();

    $this->actingAs($user)->get(route('programs.index'))
        ->assertInertia(fn (Assert $page) => $page->where('programs.data.0.name', 'Program Pejabat'));

    $this->post(route('workspaces.switch', $this->parti));

    $this->get(route('programs.index'))
        ->assertInertia(fn (Assert $page) => $page->has('programs.data', 1)->where('programs.data.0.name', 'Program Parti'));
});

it('shows a user only the program rows of their active workspace', function () {
    $mine = programIn($this->pejabat);
    $theirs = programIn($this->parti);

    $this->actingAs($this->officer);

    expect(Program::pluck('id')->all())->toBe([$mine->id])
        ->and(Program::find($theirs->id))->toBeNull();
});

it('returns no program rows for a guest, a deactivated account or a user with no workspace', function () {
    programIn($this->pejabat);

    expect(Program::count())->toBe(0);

    $this->actingAs(User::factory()->deactivated()->inWorkspace($this->pejabat, WorkspaceRole::Officer)->create());
    expect(Program::count())->toBe(0);

    $this->actingAs(User::factory()->create());
    expect(Program::count())->toBe(0);
});

it('writes the audit row of a stage change to the workspace the user was in', function () {
    $partiOfficer = programUser($this->parti, WorkspaceRole::Officer);
    $program = programIn($this->parti);

    $this->actingAs($partiOfficer)->post(route('programs.status', $program), ['status' => 'registration_open']);

    expect(programAudit()->sole()->workspace_id)->toBe($this->parti->id);
});
