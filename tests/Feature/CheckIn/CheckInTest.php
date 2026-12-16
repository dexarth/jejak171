<?php

use App\Enums\AuditAction;
use App\Enums\Bangsa;
use App\Enums\ProgramStatus;
use App\Enums\ReviewStatus;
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
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

// Pendaftaran Peserta: the counter, temporary participants and the rules every attendance must meet.
// Every IC below has "00" place-of-birth digits, so none of them can belong to a real person.

beforeEach(function () {
    $this->pejabat = Workspace::factory()->create(['key' => 'pejabat_yb', 'name' => 'Pejabat YB']);
    $this->parti = Workspace::factory()->create(['key' => 'parti', 'name' => 'Parti']);

    $this->officer = User::factory()->withTwoFactor()->inWorkspace($this->pejabat, WorkspaceRole::Officer)->create(['name' => 'Pegawai Contoh']);
    $this->staff = User::factory()->inWorkspace($this->pejabat, WorkspaceRole::CounterStaff)->create(['name' => 'Petugas Contoh']);

    $this->program = Program::factory()->open()->create(['workspace_id' => $this->pejabat->id, 'name' => 'Program Contoh']);
    $this->counter = Counter::factory()->create(['workspace_id' => $this->pejabat->id, 'program_id' => $this->program->id, 'name' => 'Kaunter 01']);

    $this->ic = '900101001234';
    $this->voter = Voter::factory()->create(['ic' => $this->ic, 'name' => 'Pengundi Contoh A']);

    $this->outsiderIc = '800202007777'; // on nobody's roll
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function ciAttend(array $overrides = []): array
{
    return [
        'ic' => '900101001234',
        'counter_id' => test()->counter->id,
        'bangsa' => 'tidak_dinyatakan',
        'privacy_notice_confirmed' => true,
        ...$overrides,
    ];
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function ciRegister(array $overrides = []): array
{
    return ciAttend(['ic' => '800202007777', 'name' => 'Peserta Contoh B', ...$overrides]);
}

function ciAudit(AuditAction $action)
{
    return AuditLog::withoutGlobalScopes()->where('action', $action);
}

function ciUser(Workspace $workspace, WorkspaceRole $role): User
{
    return User::factory()->withTwoFactor()->inWorkspace($workspace, $role)->create();
}

// --- who may use the counter -------------------------------------------------

it('lets Admin, Officer and counter staff open the counter', function (WorkspaceRole $role) {
    $this->actingAs(ciUser($this->pejabat, $role));

    $this->get(route('checkin.index'))->assertOk()->assertInertia(fn (Assert $page) => $page->component('checkin/index'));
    $this->get(route('checkin.show', $this->program))->assertOk()->assertInertia(fn (Assert $page) => $page->component('checkin/show'));
})->with([WorkspaceRole::Admin, WorkspaceRole::Officer, WorkspaceRole::CounterStaff]);

it('forbids viewers everywhere at the counter', function () {
    $this->actingAs(ciUser($this->pejabat, WorkspaceRole::Viewer));

    $this->get(route('checkin.index'))->assertForbidden();
    $this->get(route('checkin.show', $this->program))->assertForbidden();
    $this->postJson(route('checkin.lookup', $this->program), ['ic' => $this->ic])->assertForbidden();
    $this->postJson(route('checkin.attendances.store', $this->program), ciAttend())->assertForbidden();
    $this->postJson(route('checkin.temporary.store', $this->program), ciRegister())->assertForbidden();

    expect(Attendance::withoutGlobalScopes()->count())->toBe(0)
        ->and(TemporaryParticipant::withoutGlobalScopes()->count())->toBe(0);
});

it('sends a guest to the login page', function () {
    $this->get(route('checkin.index'))->assertRedirect(route('login'));
    $this->post(route('checkin.lookup', $this->program), ['ic' => $this->ic])->assertRedirect(route('login'));
});

it('keeps an Officer without two-factor out of the counter, but not counter staff', function () {
    $officer = User::factory()->inWorkspace($this->pejabat, WorkspaceRole::Officer)->create();

    $this->actingAs($officer)->get(route('checkin.index'))->assertRedirect();
    $this->actingAs($this->staff)->get(route('checkin.index'))->assertOk();
});

it('takes attendance only while registration is open', function (ProgramStatus $status) {
    $program = Program::factory()->status($status)->create(['workspace_id' => $this->pejabat->id]);
    $counter = Counter::factory()->create(['workspace_id' => $this->pejabat->id, 'program_id' => $program->id]);

    $this->actingAs($this->staff);

    $this->get(route('checkin.show', $program))->assertForbidden();
    $this->postJson(route('checkin.lookup', $program), ['ic' => $this->ic])->assertForbidden();
    $this->postJson(route('checkin.attendances.store', $program), ciAttend(['counter_id' => $counter->id]))->assertForbidden();
    $this->postJson(route('checkin.temporary.store', $program), ciRegister(['counter_id' => $counter->id]))->assertForbidden();

    expect(Attendance::withoutGlobalScopes()->count())->toBe(0);
})->with([ProgramStatus::Draft, ProgramStatus::Completed, ProgramStatus::Cancelled]);

it('stops taking attendance the moment a program is finished', function () {
    $this->actingAs($this->staff);

    $this->postJson(route('checkin.attendances.store', $this->program), ciAttend())->assertCreated();

    $this->program->update(['status' => ProgramStatus::Completed]);

    $this->postJson(route('checkin.attendances.store', $this->program), ciAttend(['ic' => '900101-00-0001']))->assertForbidden();
});

it('lists only the open programs of the active workspace', function () {
    Program::factory()->create(['workspace_id' => $this->pejabat->id, 'name' => 'Draf Pejabat']);
    Program::factory()->open()->create(['workspace_id' => $this->parti->id, 'name' => 'Program Rahsia Parti']);

    $response = $this->actingAs($this->staff)->get(route('checkin.index'));

    $response->assertInertia(fn (Assert $page) => $page->has('programs', 1)->where('programs.0.name', 'Program Contoh')->where('programs.0.counters', 1));

    expect($response->getContent())->not->toContain('Rahsia Parti')->not->toContain('Draf Pejabat');
});

it('answers not found for a program of the other workspace', function () {
    $theirs = Program::factory()->open()->create(['workspace_id' => $this->parti->id]);

    $this->actingAs($this->staff);

    $this->get(route('checkin.show', $theirs))->assertNotFound();
    $this->postJson(route('checkin.lookup', $theirs), ['ic' => $this->ic])->assertNotFound();
    $this->postJson(route('checkin.attendances.store', $theirs), ciAttend())->assertNotFound();
});

it('uses the role in the active workspace, not in another one', function () {
    $user = User::factory()->withTwoFactor()
        ->inWorkspace($this->pejabat, WorkspaceRole::Viewer)
        ->inWorkspace($this->parti, WorkspaceRole::CounterStaff, active: false)
        ->create();

    $this->actingAs($user)->get(route('checkin.index'))->assertForbidden();

    $this->post(route('workspaces.switch', $this->parti));

    $this->get(route('checkin.index'))->assertOk();
});

it('gives the counter screen what it needs and nothing more', function () {
    Attendance::factory()->create(['workspace_id' => $this->pejabat->id, 'program_id' => $this->program->id, 'counter_id' => $this->counter->id, 'voter_id' => $this->voter->id, 'recorded_by' => $this->staff->id]);

    $content = $this->actingAs($this->staff)->get(route('checkin.show', $this->program))
        ->assertInertia(fn (Assert $page) => $page
            ->where('program.name', 'Program Contoh')
            ->has('counters', 1)
            ->where('counters.0.name', 'Kaunter 01')
            ->has('bangsa_options', count(Bangsa::cases()))
            ->where('attendance_count', 1)
            ->has('recent', 1)
            ->where('recent.0.name', 'Pengundi Contoh A')
            ->where('recent.0.masked_ic', '******-**-1234')
            ->where('recent.0.kind', 'voter')
        )->getContent();

    expect($content)->not->toContain($this->ic)->not->toContain($this->voter->ic_hash)->not->toContain($this->voter->ic_encrypted);
});

it('shows each person only what they recorded themselves', function () {
    $other = ciUser($this->pejabat, WorkspaceRole::CounterStaff);

    Attendance::factory()->create(['workspace_id' => $this->pejabat->id, 'program_id' => $this->program->id, 'counter_id' => $this->counter->id, 'voter_id' => $this->voter->id, 'recorded_by' => $other->id]);

    $this->actingAs($this->staff)->get(route('checkin.show', $this->program))
        ->assertInertia(fn (Assert $page) => $page->has('recent', 0)->where('attendance_count', 1));
});

// --- Semak rekod -------------------------------------------------------------

it('finds a voter by IC in any format and says who it is', function (string $input) {
    $this->actingAs($this->staff)
        ->postJson(route('checkin.lookup', $this->program), ['ic' => $input])
        ->assertOk()
        ->assertJson([
            'status' => 'voter',
            'name' => 'Pengundi Contoh A',
            'masked_ic' => '******-**-1234',
            'dun' => $this->voter->pollingDistrict->dun->code.' '.$this->voter->pollingDistrict->dun->name,
            'polling_district' => $this->voter->pollingDistrict->code.' '.$this->voter->pollingDistrict->name,
            'already_attended' => false,
        ]);
})->with(['plain' => '900101001234', 'dashes' => '900101-00-1234', 'spaces' => '900101 00 1234']);

it('never sends the IC, its hash, its ciphertext or the voter id back from a lookup', function () {
    $content = $this->actingAs($this->staff)->postJson(route('checkin.lookup', $this->program), ['ic' => $this->ic])->getContent();

    expect($content)->not->toContain($this->ic)
        ->and($content)->not->toContain('900101-00-1234')
        ->and($content)->not->toContain($this->voter->ic_hash)
        ->and($content)->not->toContain($this->voter->ic_encrypted)
        ->and(json_decode($content, true))->not->toHaveKey('id')->not->toHaveKey('voter_id');
});

it('says when an IC is not on the roll', function () {
    $this->actingAs($this->staff)
        ->postJson(route('checkin.lookup', $this->program), ['ic' => $this->outsiderIc])
        ->assertOk()
        ->assertExactJson(['status' => 'not_found']);
});

it('finds a temporary participant of this workspace, and not of the other', function () {
    TemporaryParticipant::factory()->create(['workspace_id' => $this->pejabat->id, 'ic' => $this->outsiderIc, 'name' => 'Peserta Pejabat']);

    $this->actingAs($this->staff)
        ->postJson(route('checkin.lookup', $this->program), ['ic' => $this->outsiderIc])
        ->assertJson(['status' => 'temporary', 'name' => 'Peserta Pejabat', 'masked_ic' => '******-**-7777', 'already_attended' => false]);

    $partiStaff = ciUser($this->parti, WorkspaceRole::CounterStaff);
    $partiProgram = Program::factory()->open()->create(['workspace_id' => $this->parti->id]);

    $this->actingAs($partiStaff)
        ->postJson(route('checkin.lookup', $partiProgram), ['ic' => $this->outsiderIc])
        ->assertExactJson(['status' => 'not_found']);
});

it('says when the person has already been recorded at this program', function () {
    $this->actingAs($this->staff)->postJson(route('checkin.attendances.store', $this->program), ciAttend())->assertCreated();

    $this->postJson(route('checkin.lookup', $this->program), ['ic' => $this->ic])->assertJson(['already_attended' => true]);
});

it('rejects input that is not a 12-digit IC and does not keep it', function (string $input) {
    $this->actingAs($this->staff)
        ->postJson(route('checkin.lookup', $this->program), ['ic' => $input])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['ic' => 'Nombor IC mesti 12 digit.']);

    expect(session()->get('_old_input', []))->not->toHaveKey('ic');
})->with(['too short' => '90010100123', 'letters' => 'ABCDEFGHIJKL', 'too long' => '9001010012345']);

it('does not leak an IC into the session when a counter form fails', function () {
    $this->actingAs($this->staff)->post(route('checkin.lookup', $this->program), ['ic' => '900101009999999'], ['Accept' => 'text/html']);

    expect(json_encode(session()->all()))->not->toContain('9001010099');
});

// --- Rekod kehadiran ---------------------------------------------------------

it('records a voter attending, with who, where and when', function () {
    $this->actingAs($this->staff)
        ->postJson(route('checkin.attendances.store', $this->program), ciAttend())
        ->assertCreated()
        ->assertJson(['status' => 'recorded', 'kind' => 'voter', 'name' => 'Pengundi Contoh A', 'masked_ic' => '******-**-1234', 'counter' => 'Kaunter 01', 'attendance_count' => 1]);

    $attendance = Attendance::sole();

    expect($attendance->workspace_id)->toBe($this->pejabat->id)
        ->and($attendance->program_id)->toBe($this->program->id)
        ->and($attendance->counter_id)->toBe($this->counter->id)
        ->and($attendance->voter_id)->toBe($this->voter->id)
        ->and($attendance->temporary_participant_id)->toBeNull()
        ->and($attendance->recorded_by)->toBe($this->staff->id)
        ->and($attendance->privacy_notice_confirmed_at)->not->toBeNull()
        ->and($attendance->recorded_at)->not->toBeNull();
});

it('audits an attendance without any IC', function () {
    $this->actingAs($this->staff)->postJson(route('checkin.attendances.store', $this->program), ciAttend(['ic' => '900101-00-1234']));

    $log = ciAudit(AuditAction::AttendanceRecorded)->sole();

    expect($log->user_id)->toBe($this->staff->id)
        ->and($log->workspace_id)->toBe($this->pejabat->id)
        ->and($log->subject_id)->toBe(Attendance::sole()->id)
        ->and($log->changes)->toBe(['program_id' => $this->program->id, 'counter_id' => $this->counter->id, 'subject' => 'voter'])
        ->and(json_encode($log->toArray()))->not->toContain('900101');
});

it('refuses to record attendance without the privacy notice', function (mixed $value) {
    $payload = ciAttend();

    if ($value === '__missing__') {
        unset($payload['privacy_notice_confirmed']);
    } else {
        $payload['privacy_notice_confirmed'] = $value;
    }

    $this->actingAs($this->staff)
        ->postJson(route('checkin.attendances.store', $this->program), $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['privacy_notice_confirmed' => 'Sahkan bahawa notis privasi telah disampaikan.']);

    expect(Attendance::count())->toBe(0);
})->with(['missing' => '__missing__', 'false' => false, 'zero' => 0, 'empty' => '']);

it('refuses an IC that is on no list and points to temporary registration', function () {
    $this->actingAs($this->staff)
        ->postJson(route('checkin.attendances.store', $this->program), ciAttend(['ic' => $this->outsiderIc]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['ic' => 'Tiada rekod untuk nombor IC ini. Daftar sebagai peserta sementara.']);

    expect(Attendance::count())->toBe(0);
});

it('refuses a counter that does not belong to this program', function () {
    $otherProgram = Program::factory()->open()->create(['workspace_id' => $this->pejabat->id]);
    $foreign = Counter::factory()->create(['workspace_id' => $this->pejabat->id, 'program_id' => $otherProgram->id]);
    $theirs = Counter::factory()->create(['workspace_id' => $this->parti->id, 'program_id' => Program::factory()->open()->create(['workspace_id' => $this->parti->id])->id]);

    $this->actingAs($this->staff);

    foreach ([$foreign->id, $theirs->id, 99999, ''] as $counterId) {
        $this->postJson(route('checkin.attendances.store', $this->program), ciAttend(['counter_id' => $counterId]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('counter_id');
    }

    expect(Attendance::count())->toBe(0);
});

it('records a person at a program only once', function () {
    $this->actingAs($this->staff);

    $this->postJson(route('checkin.attendances.store', $this->program), ciAttend())->assertCreated();

    $this->postJson(route('checkin.attendances.store', $this->program), ciAttend(['ic' => '900101 00 1234']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['ic' => 'Peserta ini sudah direkodkan hadir di program ini.']);

    expect(Attendance::count())->toBe(1)->and(ciAudit(AuditAction::AttendanceRecorded)->count())->toBe(1);
});

it('lets the same person attend different programs', function () {
    $second = Program::factory()->open()->create(['workspace_id' => $this->pejabat->id]);
    $secondCounter = Counter::factory()->create(['workspace_id' => $this->pejabat->id, 'program_id' => $second->id]);

    $this->actingAs($this->staff);

    $this->postJson(route('checkin.attendances.store', $this->program), ciAttend())->assertCreated();
    $this->postJson(route('checkin.attendances.store', $second), ciAttend(['counter_id' => $secondCounter->id]))->assertCreated();

    expect(Attendance::count())->toBe(2);
});

it('lets two workspaces record the same voter at their own programs', function () {
    $partiStaff = ciUser($this->parti, WorkspaceRole::CounterStaff);
    $partiProgram = Program::factory()->open()->create(['workspace_id' => $this->parti->id]);
    $partiCounter = Counter::factory()->create(['workspace_id' => $this->parti->id, 'program_id' => $partiProgram->id]);

    $this->actingAs($this->staff)->postJson(route('checkin.attendances.store', $this->program), ciAttend())->assertCreated();
    $this->actingAs($partiStaff)->postJson(route('checkin.attendances.store', $partiProgram), ciAttend(['counter_id' => $partiCounter->id]))->assertCreated();

    expect(Attendance::withoutGlobalScopes()->orderBy('workspace_id')->pluck('workspace_id')->all())->toBe([$this->pejabat->id, $this->parti->id]);
});

it('never counts the other workspace in the attendance total', function () {
    $partiProgram = Program::factory()->open()->create(['workspace_id' => $this->parti->id]);
    $partiCounter = Counter::factory()->create(['workspace_id' => $this->parti->id, 'program_id' => $partiProgram->id]);
    Attendance::factory()->create(['workspace_id' => $this->parti->id, 'program_id' => $partiProgram->id, 'counter_id' => $partiCounter->id, 'voter_id' => $this->voter->id]);

    $this->actingAs($this->staff)
        ->postJson(route('checkin.attendances.store', $this->program), ciAttend())
        ->assertJson(['attendance_count' => 1]);
});

it('ignores a workspace or recorder sent in the request', function () {
    $this->actingAs($this->staff)->postJson(route('checkin.attendances.store', $this->program), ciAttend([
        'workspace_id' => $this->parti->id,
        'recorded_by' => 999,
        'voter_id' => 999,
    ]))->assertCreated();

    $attendance = Attendance::sole();

    expect($attendance->workspace_id)->toBe($this->pejabat->id)
        ->and($attendance->recorded_by)->toBe($this->staff->id)
        ->and($attendance->voter_id)->toBe($this->voter->id);
});

// --- Bangsa declared at the counter -----------------------------------------

it('saves a declared Bangsa in the workspace profile and audits it', function () {
    $this->actingAs($this->staff)->postJson(route('checkin.attendances.store', $this->program), ciAttend(['bangsa' => 'kadazan_dusun']))->assertCreated();

    $profile = VoterProfile::sole();

    expect($profile->bangsa)->toBe(Bangsa::KadazanDusun)
        ->and($profile->workspace_id)->toBe($this->pejabat->id)
        ->and($profile->verified_by)->toBe($this->staff->id)
        ->and($profile->verified_address)->toBeNull()
        ->and($profile->remarks)->toBeNull();

    expect(ciAudit(AuditAction::ProfileUpdated)->sole()->changes)->toBe(['fields' => ['bangsa']]);
});

it('never overwrites a declared Bangsa when nothing is declared, nor the rest of the profile', function () {
    VoterProfile::factory()->create([
        'workspace_id' => $this->pejabat->id,
        'voter_id' => $this->voter->id,
        'bangsa' => Bangsa::Bajau,
        'verified_address' => 'Alamat disahkan contoh',
        'remarks' => 'Catatan contoh',
    ]);

    $this->actingAs($this->staff)->postJson(route('checkin.attendances.store', $this->program), ciAttend(['bangsa' => 'tidak_dinyatakan']))->assertCreated();

    $profile = VoterProfile::sole();

    expect($profile->bangsa)->toBe(Bangsa::Bajau)
        ->and(ciAudit(AuditAction::ProfileUpdated)->count())->toBe(0);
});

it('keeps the address and remarks when a Bangsa is declared', function () {
    VoterProfile::factory()->create([
        'workspace_id' => $this->pejabat->id,
        'voter_id' => $this->voter->id,
        'verified_address' => 'Alamat disahkan contoh',
        'remarks' => 'Catatan contoh',
    ]);

    $this->actingAs($this->staff)->postJson(route('checkin.attendances.store', $this->program), ciAttend(['bangsa' => 'murut']))->assertCreated();

    $profile = VoterProfile::sole();

    expect($profile->bangsa)->toBe(Bangsa::Murut)
        ->and($profile->verified_address)->toBe('Alamat disahkan contoh')
        ->and($profile->remarks)->toBe('Catatan contoh');
});

it('does not write a profile when no Bangsa is declared', function () {
    $this->actingAs($this->staff)->postJson(route('checkin.attendances.store', $this->program), ciAttend())->assertCreated();

    expect(VoterProfile::count())->toBe(0);
});

it('keeps a declared Bangsa inside the workspace that took it', function () {
    $this->actingAs($this->staff)->postJson(route('checkin.attendances.store', $this->program), ciAttend(['bangsa' => 'cina']))->assertCreated();

    $this->actingAs(ciUser($this->parti, WorkspaceRole::Officer));

    expect(VoterProfile::count())->toBe(0)
        ->and(VoterProfile::withoutGlobalScopes()->sole()->workspace_id)->toBe($this->pejabat->id);
});

it('rejects a Bangsa outside the list', function () {
    $this->actingAs($this->staff)
        ->postJson(route('checkin.attendances.store', $this->program), ciAttend(['bangsa' => 'tekaan']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('bangsa');

    expect(Attendance::count())->toBe(0);
});

// --- Daftar peserta sementara ------------------------------------------------

it('registers a temporary participant and records their attendance together', function () {
    $this->actingAs($this->staff)
        ->postJson(route('checkin.temporary.store', $this->program), ciRegister(['bangsa' => 'india']))
        ->assertCreated()
        ->assertJson(['status' => 'recorded', 'kind' => 'temporary', 'name' => 'Peserta Contoh B', 'masked_ic' => '******-**-7777', 'counter' => 'Kaunter 01', 'attendance_count' => 1]);

    $participant = TemporaryParticipant::sole();
    $attendance = Attendance::sole();

    expect($participant->workspace_id)->toBe($this->pejabat->id)
        ->and($participant->name)->toBe('Peserta Contoh B')
        ->and($participant->bangsa)->toBe(Bangsa::Indian)
        ->and($participant->review_status)->toBe(ReviewStatus::Pending)
        ->and($participant->linked_voter_id)->toBeNull()
        ->and($participant->created_by)->toBe($this->staff->id)
        ->and($attendance->temporary_participant_id)->toBe($participant->id)
        ->and($attendance->voter_id)->toBeNull()
        ->and($attendance->privacy_notice_confirmed_at)->not->toBeNull();

    expect(ciAudit(AuditAction::ParticipantRegistered)->sole()->subject_id)->toBe($participant->id)
        ->and(ciAudit(AuditAction::AttendanceRecorded)->sole()->changes['subject'])->toBe('temporary_participant');
});

it('never stores the IC of a temporary participant in plain text', function () {
    $this->actingAs($this->staff)->postJson(route('checkin.temporary.store', $this->program), ciRegister())->assertCreated();

    $row = DB::table('temporary_participants')->first();

    expect(json_encode($row))->not->toContain('800202007777')
        ->and(strlen($row->ic_hash))->toBe(64)
        ->and(json_encode(TemporaryParticipant::sole()))->not->toContain('ic_encrypted')->not->toContain('ic_hash')
        ->and(json_encode(ciAudit(AuditAction::ParticipantRegistered)->sole()->toArray()))->not->toContain('800202007777');
});

it('lets a temporary participant be found and recorded at a later program', function () {
    $this->actingAs($this->staff)->postJson(route('checkin.temporary.store', $this->program), ciRegister())->assertCreated();

    $second = Program::factory()->open()->create(['workspace_id' => $this->pejabat->id]);
    $secondCounter = Counter::factory()->create(['workspace_id' => $this->pejabat->id, 'program_id' => $second->id]);

    $this->postJson(route('checkin.lookup', $second), ['ic' => $this->outsiderIc])->assertJson(['status' => 'temporary', 'name' => 'Peserta Contoh B']);

    $this->postJson(route('checkin.attendances.store', $second), ciAttend(['ic' => $this->outsiderIc, 'counter_id' => $secondCounter->id, 'bangsa' => 'cina']))
        ->assertCreated()
        ->assertJson(['kind' => 'temporary']);

    expect(TemporaryParticipant::count())->toBe(1)
        ->and(Attendance::count())->toBe(2)
        ->and(TemporaryParticipant::sole()->bangsa)->toBe(Bangsa::Chinese);
});

it('refuses to register a temporary participant whose IC is on the roll', function () {
    $this->actingAs($this->staff)
        ->postJson(route('checkin.temporary.store', $this->program), ciRegister(['ic' => $this->ic]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('ic');

    expect(TemporaryParticipant::count())->toBe(0)->and(Attendance::count())->toBe(0);
});

it('refuses to register the same temporary participant twice', function () {
    $this->actingAs($this->staff);

    $this->postJson(route('checkin.temporary.store', $this->program), ciRegister())->assertCreated();

    $this->postJson(route('checkin.temporary.store', $this->program), ciRegister())
        ->assertUnprocessable()
        ->assertJsonValidationErrors('ic');

    expect(TemporaryParticipant::count())->toBe(1)->and(Attendance::count())->toBe(1);
});

it('registers nobody without a name or the privacy notice', function (array $overrides, string $field) {
    $this->actingAs($this->staff)
        ->postJson(route('checkin.temporary.store', $this->program), ciRegister($overrides))
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);

    expect(TemporaryParticipant::count())->toBe(0)->and(Attendance::count())->toBe(0);
})->with([
    'no name' => [['name' => ''], 'name'],
    'name too long' => [['name' => str_repeat('a', 256)], 'name'],
    'no privacy notice' => [['privacy_notice_confirmed' => false], 'privacy_notice_confirmed'],
    'foreign counter' => [['counter_id' => 99999], 'counter_id'],
    'bad IC' => [['ic' => '12345'], 'ic'],
    'bad Bangsa' => [['bangsa' => 'tekaan'], 'bangsa'],
]);

it('lets two workspaces each register the same person as their own temporary participant', function () {
    $partiStaff = ciUser($this->parti, WorkspaceRole::CounterStaff);
    $partiProgram = Program::factory()->open()->create(['workspace_id' => $this->parti->id]);
    $partiCounter = Counter::factory()->create(['workspace_id' => $this->parti->id, 'program_id' => $partiProgram->id]);

    $this->actingAs($this->staff)->postJson(route('checkin.temporary.store', $this->program), ciRegister(['name' => 'Nama Pejabat']))->assertCreated();
    $this->actingAs($partiStaff)->postJson(route('checkin.temporary.store', $partiProgram), ciRegister(['name' => 'Nama Parti', 'counter_id' => $partiCounter->id]))->assertCreated();

    expect(TemporaryParticipant::withoutGlobalScopes()->orderBy('workspace_id')->pluck('name')->all())->toBe(['Nama Pejabat', 'Nama Parti']);
});

it('records a temporary participant as present without any aid or voter status check', function () {
    $this->actingAs($this->staff)->postJson(route('checkin.temporary.store', $this->program), ciRegister())->assertCreated();

    expect(Attendance::sole()->voter_id)->toBeNull();
});

// --- the rules every attendance must meet -----------------------------------

it('refuses an attendance for both a voter and a temporary participant, or for neither', function (bool $voter, bool $participant) {
    $participantId = TemporaryParticipant::factory()->create(['workspace_id' => $this->pejabat->id])->id;

    Attendance::factory()->create([
        'workspace_id' => $this->pejabat->id,
        'program_id' => $this->program->id,
        'counter_id' => $this->counter->id,
        'voter_id' => $voter ? $this->voter->id : null,
        'temporary_participant_id' => $participant ? $participantId : null,
    ]);
})->with([
    'both' => [true, true],
    'neither' => [false, false],
])->throws(LogicException::class, 'tepat satu peserta');

it('refuses an attendance without the privacy notice at the model level', function () {
    Attendance::factory()->create([
        'workspace_id' => $this->pejabat->id,
        'program_id' => $this->program->id,
        'counter_id' => $this->counter->id,
        'voter_id' => $this->voter->id,
        'privacy_notice_confirmed_at' => null,
    ]);
})->throws(LogicException::class, 'notis privasi');

it('refuses an attendance at a program whose registration is not open, at the model level', function (ProgramStatus $status) {
    $program = Program::factory()->status($status)->create(['workspace_id' => $this->pejabat->id]);

    Attendance::factory()->create([
        'workspace_id' => $this->pejabat->id,
        'program_id' => $program->id,
        'counter_id' => Counter::factory()->create(['workspace_id' => $this->pejabat->id, 'program_id' => $program->id])->id,
        'voter_id' => $this->voter->id,
    ]);
})->with([ProgramStatus::Draft, ProgramStatus::Completed, ProgramStatus::Cancelled])->throws(LogicException::class, 'pendaftaran program dibuka');

it('lets the database stop a person attending a program twice', function () {
    $attributes = ['workspace_id' => $this->pejabat->id, 'program_id' => $this->program->id, 'counter_id' => $this->counter->id, 'voter_id' => $this->voter->id];

    Attendance::factory()->create($attributes);
    Attendance::factory()->create($attributes);
})->throws(UniqueConstraintViolationException::class);

it('lets the database stop a temporary participant attending a program twice', function () {
    $participant = TemporaryParticipant::factory()->create(['workspace_id' => $this->pejabat->id]);
    $attributes = ['workspace_id' => $this->pejabat->id, 'program_id' => $this->program->id, 'counter_id' => $this->counter->id, 'voter_id' => null, 'temporary_participant_id' => $participant->id];

    Attendance::factory()->create($attributes);
    Attendance::factory()->create($attributes);
})->throws(UniqueConstraintViolationException::class);

it('lets the database refuse a second temporary participant with the same IC in one workspace', function () {
    TemporaryParticipant::factory()->create(['workspace_id' => $this->pejabat->id, 'ic' => $this->outsiderIc]);
    TemporaryParticipant::factory()->create(['workspace_id' => $this->pejabat->id, 'ic' => $this->outsiderIc]);
})->throws(UniqueConstraintViolationException::class);

// --- isolation of the new models --------------------------------------------

it('shows a user only the counters, attendances and participants of their active workspace', function () {
    $partiProgram = Program::factory()->open()->create(['workspace_id' => $this->parti->id]);
    $partiCounter = Counter::factory()->create(['workspace_id' => $this->parti->id, 'program_id' => $partiProgram->id]);
    $mine = Attendance::factory()->create(['workspace_id' => $this->pejabat->id, 'program_id' => $this->program->id, 'counter_id' => $this->counter->id, 'voter_id' => $this->voter->id]);
    $theirs = Attendance::factory()->create(['workspace_id' => $this->parti->id, 'program_id' => $partiProgram->id, 'counter_id' => $partiCounter->id, 'voter_id' => $this->voter->id]);
    $myParticipant = TemporaryParticipant::factory()->create(['workspace_id' => $this->pejabat->id]);
    TemporaryParticipant::factory()->create(['workspace_id' => $this->parti->id]);

    $this->actingAs($this->staff);

    expect(Counter::pluck('id')->all())->toBe([$this->counter->id])
        ->and(Attendance::pluck('id')->all())->toBe([$mine->id])
        ->and(Attendance::find($theirs->id))->toBeNull()
        ->and(TemporaryParticipant::pluck('id')->all())->toBe([$myParticipant->id]);
});

it('returns nothing for a guest, a deactivated account or a user with no workspace', function () {
    Attendance::factory()->create(['workspace_id' => $this->pejabat->id, 'program_id' => $this->program->id, 'counter_id' => $this->counter->id, 'voter_id' => $this->voter->id]);
    TemporaryParticipant::factory()->create(['workspace_id' => $this->pejabat->id]);

    expect(Attendance::count() + Counter::count() + TemporaryParticipant::count())->toBe(0);

    $this->actingAs(User::factory()->deactivated()->inWorkspace($this->pejabat, WorkspaceRole::CounterStaff)->create());
    expect(Attendance::count() + Counter::count() + TemporaryParticipant::count())->toBe(0);

    $this->actingAs(User::factory()->create());
    expect(Attendance::count() + Counter::count() + TemporaryParticipant::count())->toBe(0);
});

it('stamps new counters, attendances and participants with the active workspace', function () {
    $this->actingAs($this->staff);

    // Reloaded, so the defaults the database filled in are there.
    $participant = TemporaryParticipant::create(['ic' => $this->outsiderIc, 'name' => 'Peserta Contoh C', 'created_by' => $this->staff->id])->fresh();

    expect($participant->workspace_id)->toBe($this->pejabat->id)
        ->and($participant->bangsa)->toBe(Bangsa::NotStated)
        ->and($participant->review_status)->toBe(ReviewStatus::Pending);
});

it('only describes the roles that may check people in', function () {
    expect(WorkspaceRole::Admin->canCheckIn())->toBeTrue()
        ->and(WorkspaceRole::Officer->canCheckIn())->toBeTrue()
        ->and(WorkspaceRole::CounterStaff->canCheckIn())->toBeTrue()
        ->and(WorkspaceRole::Viewer->canCheckIn())->toBeFalse();
});

// --- counters ----------------------------------------------------------------

it('gives a new program Kaunter 01', function () {
    $this->actingAs($this->officer)->post(route('programs.store'), [
        'name' => 'Program Baharu',
        'held_on' => '2027-03-20',
        'starts_at' => '09:00',
        'ends_at' => '12:00',
        'location' => 'Dewan Contoh',
        'activity_type' => 'program_only',
        'action' => 'open',
    ]);

    $program = Program::where('name', 'Program Baharu')->sole();

    expect($program->counters()->pluck('name')->all())->toBe(['Kaunter 01'])
        ->and($program->counters()->sole()->workspace_id)->toBe($this->pejabat->id);
});

it('lets an Officer add a counter to a program that is not finished', function (ProgramStatus $status) {
    $program = Program::factory()->status($status)->create(['workspace_id' => $this->pejabat->id]);

    $this->actingAs($this->officer)
        ->post(route('programs.counters.store', $program), ['name' => 'Kaunter 02'])
        ->assertRedirect(route('programs.show', $program));

    expect($program->counters()->pluck('name')->all())->toBe(['Kaunter 02']);
})->with([ProgramStatus::Draft, ProgramStatus::RegistrationOpen]);

it('refuses a counter with no name, a repeated name or a name that is too long', function (string $name) {
    Counter::factory()->create(['workspace_id' => $this->pejabat->id, 'program_id' => $this->program->id, 'name' => 'Kaunter 02']);

    $this->actingAs($this->officer)
        ->post(route('programs.counters.store', $this->program), ['name' => $name])
        ->assertSessionHasErrors('name');

    expect($this->program->counters()->count())->toBe(2);
})->with(['empty' => '', 'repeated' => 'Kaunter 02', 'too long' => str_repeat('a', 51)]);

it('lets the same counter name exist on different programs', function () {
    $other = Program::factory()->open()->create(['workspace_id' => $this->pejabat->id]);

    $this->actingAs($this->officer)->post(route('programs.counters.store', $other), ['name' => 'Kaunter 01'])->assertRedirect();

    expect($other->counters()->pluck('name')->all())->toBe(['Kaunter 01']);
});

it('forbids counter staff and viewers from managing counters', function (WorkspaceRole $role) {
    $this->actingAs(ciUser($this->pejabat, $role));

    $this->post(route('programs.counters.store', $this->program), ['name' => 'Kaunter 09'])->assertForbidden();
    $this->delete(route('programs.counters.destroy', [$this->program, $this->counter]))->assertForbidden();

    expect($this->program->counters()->count())->toBe(1);
})->with([WorkspaceRole::CounterStaff, WorkspaceRole::Viewer]);

it('never changes the counters of a finished or cancelled program', function (ProgramStatus $status) {
    $program = Program::factory()->status($status)->create(['workspace_id' => $this->pejabat->id]);
    $counters = Counter::factory()->count(2)->create(['workspace_id' => $this->pejabat->id, 'program_id' => $program->id]);

    $this->actingAs($this->officer);

    $this->post(route('programs.counters.store', $program), ['name' => 'Kaunter 09'])->assertForbidden();
    $this->delete(route('programs.counters.destroy', [$program, $counters[0]]))->assertForbidden();

    expect($program->counters()->count())->toBe(2);
})->with([ProgramStatus::Completed, ProgramStatus::Cancelled]);

it('removes a counter that has recorded nobody, while another remains', function () {
    $second = Counter::factory()->create(['workspace_id' => $this->pejabat->id, 'program_id' => $this->program->id, 'name' => 'Kaunter 02']);

    $this->actingAs($this->officer)
        ->delete(route('programs.counters.destroy', [$this->program, $second]))
        ->assertRedirect(route('programs.show', $this->program));

    expect($this->program->counters()->pluck('name')->all())->toBe(['Kaunter 01']);
});

it('refuses to remove the last counter of a program', function () {
    $this->actingAs($this->officer)
        ->delete(route('programs.counters.destroy', [$this->program, $this->counter]))
        ->assertSessionHasErrors(['counter' => 'Program mesti mempunyai sekurang-kurangnya satu kaunter.']);

    expect($this->program->counters()->count())->toBe(1);
});

it('refuses to remove a counter that has recorded attendance', function () {
    $second = Counter::factory()->create(['workspace_id' => $this->pejabat->id, 'program_id' => $this->program->id, 'name' => 'Kaunter 02']);
    Attendance::factory()->create(['workspace_id' => $this->pejabat->id, 'program_id' => $this->program->id, 'counter_id' => $second->id, 'voter_id' => $this->voter->id]);

    $this->actingAs($this->officer)
        ->delete(route('programs.counters.destroy', [$this->program, $second]))
        ->assertSessionHasErrors('counter');

    expect($this->program->counters()->count())->toBe(2);
});

it('does not let a counter of another program be removed through this program', function () {
    $otherProgram = Program::factory()->open()->create(['workspace_id' => $this->pejabat->id]);
    $other = Counter::factory()->count(2)->create(['workspace_id' => $this->pejabat->id, 'program_id' => $otherProgram->id]);

    $this->actingAs($this->officer)
        ->delete(route('programs.counters.destroy', [$this->program, $other[0]]))
        ->assertNotFound();

    expect($otherProgram->counters()->count())->toBe(2);
});

it('answers not found for the counters of the other workspace', function () {
    $partiProgram = Program::factory()->open()->create(['workspace_id' => $this->parti->id]);
    $partiCounters = Counter::factory()->count(2)->create(['workspace_id' => $this->parti->id, 'program_id' => $partiProgram->id]);

    $this->actingAs($this->officer);

    $this->post(route('programs.counters.store', $partiProgram), ['name' => 'Kaunter 09'])->assertNotFound();
    $this->delete(route('programs.counters.destroy', [$partiProgram, $partiCounters[0]]))->assertNotFound();

    expect(Counter::withoutGlobalScopes()->where('program_id', $partiProgram->id)->count())->toBe(2);
});

it('shows the counters and how many people each recorded on the program page', function () {
    $second = Counter::factory()->create(['workspace_id' => $this->pejabat->id, 'program_id' => $this->program->id, 'name' => 'Kaunter 02']);
    Attendance::factory()->create(['workspace_id' => $this->pejabat->id, 'program_id' => $this->program->id, 'counter_id' => $second->id, 'voter_id' => $this->voter->id]);

    $this->actingAs($this->officer)->get(route('programs.show', $this->program))
        ->assertInertia(fn (Assert $page) => $page
            ->has('counters', 2)
            ->where('counters.0.name', 'Kaunter 01')
            ->where('counters.0.attendances', 0)
            ->where('counters.1.name', 'Kaunter 02')
            ->where('counters.1.attendances', 1)
        );
});

// --- privacy notice switched off (PRIVACY_NOTICE_REQUIRED) -----------------------------

it('records attendance and registers a temporary participant without the privacy tick while the notice is not required', function () {
    config(['jejak.privacy_notice_required' => false]);

    $payload = ciAttend();
    unset($payload['privacy_notice_confirmed']);

    $this->actingAs($this->staff)
        ->postJson(route('checkin.attendances.store', $this->program), $payload)
        ->assertCreated();

    expect(Attendance::sole()->privacy_notice_confirmed_at)->toBeNull();

    $this->actingAs($this->staff)
        ->postJson(route('checkin.temporary.store', $this->program), [
            'ic' => $this->outsiderIc,
            'name' => 'Peserta Contoh B',
            'counter_id' => $this->counter->id,
            'bangsa' => 'tidak_dinyatakan',
        ])
        ->assertCreated();

    expect(Attendance::count())->toBe(2);
});

it('still stores the confirmation time when the notice is required', function () {
    config(['jejak.privacy_notice_required' => true]);

    $this->actingAs($this->staff)->postJson(route('checkin.attendances.store', $this->program), ciAttend())->assertCreated();

    expect(Attendance::sole()->privacy_notice_confirmed_at)->not->toBeNull();
});

it('lets the model save an attendance without the confirmation while the notice is not required', function () {
    config(['jejak.privacy_notice_required' => false]);

    $attendance = Attendance::factory()->create([
        'workspace_id' => $this->pejabat->id,
        'program_id' => $this->program->id,
        'counter_id' => $this->counter->id,
        'voter_id' => $this->voter->id,
        'privacy_notice_confirmed_at' => null,
    ]);

    expect($attendance->privacy_notice_confirmed_at)->toBeNull();
});

it('tells the counter screen whether the privacy tick is required', function () {
    $this->actingAs($this->staff);

    config(['jejak.privacy_notice_required' => false]);
    $this->get(route('checkin.show', $this->program))->assertInertia(fn ($page) => $page->where('privacy_notice_required', false));

    config(['jejak.privacy_notice_required' => true]);
    $this->get(route('checkin.show', $this->program))->assertInertia(fn ($page) => $page->where('privacy_notice_required', true));
});
