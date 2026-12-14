<?php

use App\Enums\AuditAction;
use App\Enums\WorkspaceRole;
use App\Models\AuditLog;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\Gate;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->pejabat = Workspace::factory()->create(['key' => 'pejabat_yb', 'name' => 'Pejabat YB']);
    $this->parti = Workspace::factory()->create(['key' => 'parti', 'name' => 'Parti']);

    // Admin and Officer must have two-factor authentication to reach any page.
    $this->both = User::factory()
        ->withTwoFactor()
        ->inWorkspace($this->pejabat, WorkspaceRole::Admin)
        ->inWorkspace($this->parti, WorkspaceRole::Officer, active: false)
        ->create();
});

it('lets a member switch to another of their workspaces', function () {
    $this->actingAs($this->both)
        ->post(route('workspaces.switch', $this->parti))
        ->assertRedirect(route('dashboard'));

    expect($this->both->fresh()->active_workspace_id)->toBe($this->parti->id);
});

it('audits every switch with where it came from and went to', function () {
    $this->actingAs($this->both)->post(route('workspaces.switch', $this->parti));

    $log = AuditLog::withoutGlobalScopes()->where('action', AuditAction::WorkspaceSwitched)->sole();

    expect($log->user_id)->toBe($this->both->id)
        ->and($log->workspace_id)->toBe($this->parti->id)
        ->and($log->subject_type)->toBe((new Workspace)->getMorphClass())
        ->and($log->subject_id)->toBe($this->parti->id)
        ->and($log->changes)->toBe(['from' => $this->pejabat->id, 'to' => $this->parti->id]);
});

it('writes no audit row when switching to the workspace already active', function () {
    $this->actingAs($this->both)->post(route('workspaces.switch', $this->pejabat))->assertRedirect(route('dashboard'));

    expect(AuditLog::withoutGlobalScopes()->count())->toBe(0);
});

it('forbids switching to a workspace the user does not belong to', function () {
    $onlyPejabat = User::factory()->withTwoFactor()->inWorkspace($this->pejabat)->create();

    $this->actingAs($onlyPejabat)
        ->post(route('workspaces.switch', $this->parti))
        ->assertForbidden();

    expect($onlyPejabat->fresh()->active_workspace_id)->toBe($this->pejabat->id)
        ->and(AuditLog::withoutGlobalScopes()->count())->toBe(0);
});

it('signs out a deactivated account instead of switching', function () {
    $user = User::factory()->deactivated()->withTwoFactor()
        ->inWorkspace($this->pejabat)
        ->inWorkspace($this->parti, active: false)
        ->create();

    $this->actingAs($user)
        ->post(route('workspaces.switch', $this->parti))
        ->assertRedirect(route('login'));

    $this->assertGuest();
    expect($user->fresh()->active_workspace_id)->toBe($this->pejabat->id);
});

it('denies the switch policy to a deactivated account', function () {
    $user = User::factory()->deactivated()->inWorkspace($this->pejabat)->create();

    expect(Gate::forUser($user)->allows('switch', $this->pejabat))->toBeFalse();
});

it('sends a guest to the login page', function () {
    $this->post(route('workspaces.switch', $this->parti))->assertRedirect(route('login'));
});

it('shares the active workspace, the role label and the switcher list with the page', function () {
    $this->actingAs($this->both)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('workspace.name', 'Pejabat YB')
            ->where('workspace.role.label', 'Pentadbir')
            ->has('workspaces', 2)
            ->where('workspaces.0.name', 'Parti')
            ->where('workspaces.0.role.label', 'Pegawai')
        );
});

it('shares no workspace when the user has none active', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('workspace', null)
            ->where('workspaces', [])
        );
});
