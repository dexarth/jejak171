<?php

use App\Enums\WorkspaceRole;
use App\Models\Membership;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\UniqueConstraintViolationException;

beforeEach(function () {
    $this->pejabat = Workspace::factory()->create();
    $this->parti = Workspace::factory()->create();
});

it('gives a user a different role in each workspace', function () {
    $user = User::factory()
        ->inWorkspace($this->pejabat, WorkspaceRole::Admin)
        ->inWorkspace($this->parti, WorkspaceRole::Viewer, active: false)
        ->create();

    expect($user->roleIn($this->pejabat))->toBe(WorkspaceRole::Admin)
        ->and($user->roleIn($this->parti))->toBe(WorkspaceRole::Viewer)
        ->and($user->currentRole())->toBe(WorkspaceRole::Admin);
});

it('returns no role for a workspace the user does not belong to', function () {
    $user = User::factory()->inWorkspace($this->pejabat)->create();

    expect($user->roleIn($this->parti))->toBeNull()
        ->and($user->isMemberOf($this->parti))->toBeFalse()
        ->and($user->isMemberOf($this->pejabat))->toBeTrue();
});

it('lists a user workspaces with the role on the pivot', function () {
    $user = User::factory()->inWorkspace($this->pejabat, WorkspaceRole::CounterStaff)->create();

    $workspace = $user->workspaces()->sole();

    expect($workspace->is($this->pejabat))->toBeTrue()
        ->and($workspace->pivot->role)->toBe(WorkspaceRole::CounterStaff);
});

it('refuses a second membership for the same user in the same workspace', function () {
    $user = User::factory()->inWorkspace($this->pejabat)->create();

    Membership::create([
        'workspace_id' => $this->pejabat->id,
        'user_id' => $user->id,
        'role' => WorkspaceRole::Viewer,
    ]);
})->throws(UniqueConstraintViolationException::class);

it('has no current workspace or role without an active workspace', function () {
    $user = User::factory()->create();

    expect($user->currentWorkspaceId())->toBeNull()
        ->and($user->currentRole())->toBeNull();
});
