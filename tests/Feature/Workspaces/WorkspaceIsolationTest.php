<?php

use App\Enums\AuditAction;
use App\Enums\WorkspaceRole;
use App\Models\AuditLog;
use App\Models\Membership;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\Auth;

// AuditLog is the first workspace-owned model, so it stands in for every model that
// uses BelongsToWorkspace (programs, attendance, aid and so on).

beforeEach(function () {
    $this->pejabat = Workspace::factory()->create(['key' => 'pejabat_yb', 'name' => 'Pejabat YB']);
    $this->parti = Workspace::factory()->create(['key' => 'parti', 'name' => 'Parti']);

    $this->logPejabat = AuditLog::factory()->create(['workspace_id' => $this->pejabat->id]);
    $this->logParti = AuditLog::factory()->create(['workspace_id' => $this->parti->id]);
});

it('shows a user only the rows of their active workspace', function () {
    $user = User::factory()->inWorkspace($this->pejabat)->create();

    $this->actingAs($user);

    expect(AuditLog::pluck('id')->all())->toBe([$this->logPejabat->id]);
});

it('never shows the other workspace rows, whichever workspace is active', function () {
    $user = User::factory()->inWorkspace($this->parti)->create();

    $this->actingAs($user);

    expect(AuditLog::pluck('id')->all())->toBe([$this->logParti->id])
        ->and(AuditLog::find($this->logPejabat->id))->toBeNull();
});

it('follows the user when they switch workspace', function () {
    $user = User::factory()
        ->withTwoFactor()
        ->inWorkspace($this->pejabat, WorkspaceRole::Admin)
        ->inWorkspace($this->parti, WorkspaceRole::Officer, active: false)
        ->create();

    $this->actingAs($user);
    expect(AuditLog::pluck('workspace_id')->unique()->all())->toBe([$this->pejabat->id]);

    $this->post(route('workspaces.switch', $this->parti))->assertRedirect(route('dashboard'));

    expect(AuditLog::where('action', AuditAction::ProfileViewed)->pluck('workspace_id')->unique()->all())
        ->toBe([$this->parti->id]);
});

it('returns nothing when the user has no active workspace', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    expect($user->active_workspace_id)->toBeNull()
        ->and(AuditLog::count())->toBe(0);
});

it('returns nothing for a guest', function () {
    Auth::logout();

    expect(AuditLog::count())->toBe(0);
});

it('returns nothing when the user is no longer a member of their active workspace', function () {
    $user = User::factory()->inWorkspace($this->pejabat)->create();
    Membership::where('user_id', $user->id)->delete();

    // A fresh instance, as on the next request.
    $this->actingAs(User::find($user->id));

    expect(AuditLog::count())->toBe(0);
});

it('returns nothing for a deactivated account', function () {
    $user = User::factory()->deactivated()->inWorkspace($this->pejabat)->create();

    $this->actingAs($user);

    expect(AuditLog::count())->toBe(0);
});

it('does not let a member reach another workspace by setting the id to a workspace they do not belong to', function () {
    $user = User::factory()->inWorkspace($this->pejabat)->create();
    $user->forceFill(['active_workspace_id' => $this->parti->id])->save();

    $this->actingAs(User::find($user->id));

    expect(AuditLog::count())->toBe(0);
});

it('stamps new rows with the active workspace', function () {
    $user = User::factory()->inWorkspace($this->parti)->create();
    $this->actingAs($user);

    $log = AuditLog::create([
        'user_id' => $user->id,
        'action' => AuditAction::ProfileViewed,
    ]);

    expect($log->workspace_id)->toBe($this->parti->id);
});
