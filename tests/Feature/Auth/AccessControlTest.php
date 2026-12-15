<?php

use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\Auth;

beforeEach(function () {
    $this->pejabat = Workspace::factory()->create();
    $this->parti = Workspace::factory()->create();
});

it('sends an Admin without two-factor to the security settings', function () {
    $admin = User::factory()->inWorkspace($this->pejabat, WorkspaceRole::Admin)->create();

    $this->actingAs($admin)->get(route('dashboard'))->assertRedirect(route('security.edit'));
});

it('sends an Officer without two-factor to the security settings', function () {
    $officer = User::factory()->inWorkspace($this->pejabat, WorkspaceRole::Officer)->create();

    $this->actingAs($officer)->get(route('dashboard'))->assertRedirect(route('security.edit'));
});

it('lets an Admin or Officer with two-factor use the app', function (WorkspaceRole $role) {
    $user = User::factory()->withTwoFactor()->inWorkspace($this->pejabat, $role)->create();

    $this->actingAs($user)->get(route('dashboard'))->assertOk();
})->with([WorkspaceRole::Admin, WorkspaceRole::Officer]);

it('does not require two-factor of counter staff or viewers', function (WorkspaceRole $role) {
    $user = User::factory()->inWorkspace($this->pejabat, $role)->create();

    $response = $this->actingAs($user)->get(route('dashboard'));

    // A viewer sees the dashboard. Counter staff are sent on to the counter. Neither is sent to the security settings.
    $role === WorkspaceRole::CounterStaff ? $response->assertRedirect(route('checkin.index')) : $response->assertOk();
})->with([WorkspaceRole::CounterStaff, WorkspaceRole::Viewer]);

it('requires two-factor when the user is an Officer in any workspace, even if working as a Viewer in another', function () {
    $user = User::factory()
        ->inWorkspace($this->pejabat, WorkspaceRole::Viewer)
        ->inWorkspace($this->parti, WorkspaceRole::Officer, active: false)
        ->create();

    $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('security.edit'));
});

it('still lets a user without two-factor reach the page where they turn it on', function () {
    $admin = User::factory()->inWorkspace($this->pejabat, WorkspaceRole::Admin)->create();

    $this->actingAs($admin)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('security.edit'))
        ->assertOk();
});

it('signs out a deactivated account on its next request', function () {
    $user = User::factory()->deactivated()->withTwoFactor()->inWorkspace($this->pejabat, WorkspaceRole::Admin)->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('does not let a deactivated account log in again', function () {
    $user = User::factory()->deactivated()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);

    $this->get(route('dashboard'))->assertRedirect(route('login'));
    expect(Auth::check())->toBeFalse();
});
