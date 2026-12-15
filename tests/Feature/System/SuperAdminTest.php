<?php

use App\Enums\AuditAction;
use App\Enums\WorkspaceRole;
use App\Models\AuditLog;
use App\Models\RollImport;
use App\Models\User;
use App\Models\Voter;
use App\Models\Workspace;
use Inertia\Testing\AssertableInertia as Assert;

// The super admin runs the shared SPR roll import and nothing else. Fake data only.

beforeEach(function () {
    $this->pejabat = Workspace::factory()->create(['key' => 'pejabat_yb', 'name' => 'Pejabat YB']);
    $this->parti = Workspace::factory()->create(['key' => 'parti', 'name' => 'Parti']);

    $this->superAdmin = User::factory()->superAdmin()->create(['name' => 'Super Admin Contoh', 'email' => 'super@jejak171.test']);
    $this->admin = User::factory()->withTwoFactor()->inWorkspace($this->pejabat, WorkspaceRole::Admin)->create();
});

// --- who sees the import history ------------------------------------------------

it('shows the roll import history to a super admin only', function () {
    $this->actingAs($this->superAdmin)->get(route('roll-imports.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('roll-imports/index')->has('imports.data', 0)->where('voters_on_roll', 0));
});

it('does not let a workspace Pentadbir, or anyone else, see the roll imports', function (WorkspaceRole $role) {
    $user = User::factory()->withTwoFactor()->inWorkspace($this->pejabat, $role)->create();

    $this->actingAs($user)->get(route('roll-imports.index'))->assertForbidden();
})->with([WorkspaceRole::Admin, WorkspaceRole::Officer, WorkspaceRole::CounterStaff, WorkspaceRole::Viewer]);

it('sends a guest to the login page', function () {
    $this->get(route('roll-imports.index'))->assertRedirect(route('login'));
});

it('is not fooled by a super admin whose account was deactivated', function () {
    $this->superAdmin->forceFill(['deactivated_at' => now()])->save();

    expect($this->superAdmin->fresh()->isSuperAdmin())->toBeFalse();

    $this->actingAs($this->superAdmin->fresh())->get(route('roll-imports.index'))->assertRedirect(route('login'));
});

it('requires two-factor of a super admin, even with no workspace', function () {
    $noTwoFactor = User::factory()->create(['is_super_admin' => true]);

    expect($noTwoFactor->mustUseTwoFactor())->toBeTrue();

    $this->actingAs($noTwoFactor)->get(route('roll-imports.index'))->assertRedirect(route('security.edit'));
});

it('lists past imports with counts and a file name, and never the roll', function () {
    Voter::factory()->count(3)->create();

    RollImport::create([
        'file_name' => 'daftar-contoh.sql',
        'file_sha256' => str_repeat('a', 64),
        'imported_by' => $this->superAdmin->id,
        'status' => 'done',
        'rows_added' => 3,
        'rows_updated' => 1,
        'started_at' => now()->subMinute(),
        'finished_at' => now(),
    ]);

    $voter = Voter::first();

    $response = $this->actingAs($this->superAdmin)->get(route('roll-imports.index'));

    $response->assertInertia(fn (Assert $page) => $page
        ->where('voters_on_roll', 3)
        ->has('imports.data', 1)
        ->where('imports.data.0.file_name', 'daftar-contoh.sql')
        ->where('imports.data.0.status.label', 'Selesai')
        ->where('imports.data.0.rows_added', 3)
        ->where('imports.data.0.imported_by', 'Super Admin Contoh'));

    expect($response->getContent())
        ->not->toContain($voter->name)
        ->not->toContain($voter->ic_hash)
        ->not->toContain(str_repeat('a', 64));
});

it('shows the menu entry only to a super admin', function () {
    $this->actingAs($this->superAdmin)->get(route('roll-imports.index'))->assertInertia(fn (Assert $page) => $page->where('auth.is_super_admin', true));

    $this->actingAs($this->admin)->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page->where('auth.is_super_admin', false));
});

// --- it gives no access to any workspace ------------------------------------------

it('gives a super admin with no workspace nothing of any workspace', function () {
    $this->actingAs($this->superAdmin);

    foreach (['voters.index', 'programs.index', 'checkin.index', 'aid.index', 'participants.index', 'aid-types.index', 'workspace.users.index'] as $name) {
        $this->get(route($name))->assertForbidden();
    }
});

it('sends a super admin with no workspace from the dashboard to the import page', function () {
    $this->actingAs($this->superAdmin)->get(route('dashboard'))->assertRedirect(route('roll-imports.index'));
});

it('leaves a super admin who is also a Pegawai with a Pegawai\'s powers and no more', function () {
    $both = User::factory()->superAdmin()->inWorkspace($this->pejabat, WorkspaceRole::Viewer)->create();

    $this->actingAs($both);

    $this->get(route('dashboard'))->assertOk();
    $this->get(route('roll-imports.index'))->assertOk();
    $this->get(route('programs.index'))->assertForbidden();
});

// --- how the role is given ---------------------------------------------------------

it('cannot be set through mass assignment or from a form', function () {
    $user = new User;
    $user->fill(['name' => 'Contoh', 'email' => 'x@jejak171.test', 'password' => 'secret-password', 'is_super_admin' => true]);

    expect($user->is_super_admin)->toBeFalsy();

    // The profile update a user can make on themselves does not touch the flag either.
    $this->actingAs($this->admin)->patch(route('profile.update'), ['name' => 'Nama Baharu', 'email' => $this->admin->email, 'is_super_admin' => true]);

    expect($this->admin->fresh()->is_super_admin)->toBeFalse();
});

it('grants the role from the console and writes an audit row with no user', function () {
    $target = User::factory()->create(['email' => 'calon@jejak171.test']);

    $this->artisan('user:grant-superadmin', ['email' => 'calon@jejak171.test'])->assertSuccessful();

    expect($target->fresh()->is_super_admin)->toBeTrue();

    $row = AuditLog::withoutGlobalScopes()->where('action', AuditAction::SuperAdminGranted)->sole();

    expect($row->user_id)->toBeNull()
        ->and($row->workspace_id)->toBeNull()
        ->and($row->subject_id)->toBe($target->id)
        ->and($row->changes)->toBe(['by' => 'console']);
});

it('refuses to grant the role to an unknown or deactivated account', function () {
    $this->artisan('user:grant-superadmin', ['email' => 'tiada@jejak171.test'])->assertFailed();

    $gone = User::factory()->deactivated()->create(['email' => 'lama@jejak171.test']);

    $this->artisan('user:grant-superadmin', ['email' => 'lama@jejak171.test'])->assertFailed();

    expect($gone->fresh()->is_super_admin)->toBeFalse()
        ->and(AuditLog::withoutGlobalScopes()->where('action', AuditAction::SuperAdminGranted)->count())->toBe(0);
});

it('takes the role away from the console, with an audit row', function () {
    $this->artisan('user:revoke-superadmin', ['email' => 'super@jejak171.test'])->assertSuccessful();

    expect($this->superAdmin->fresh()->is_super_admin)->toBeFalse()
        ->and(AuditLog::withoutGlobalScopes()->where('action', AuditAction::SuperAdminRevoked)->sole()->subject_id)->toBe($this->superAdmin->id);

    $this->artisan('user:revoke-superadmin', ['email' => 'super@jejak171.test'])->assertFailed();
});
