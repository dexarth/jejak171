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

it('does not force two-factor on anyone while TWO_FACTOR_REQUIRED is off', function (WorkspaceRole $role) {
    config(['jejak.two_factor_required' => false]);

    $user = User::factory()->inWorkspace($this->pejabat, $role)->create();
    $superAdmin = User::factory()->create(['is_super_admin' => true]);

    expect($user->mustUseTwoFactor())->toBeFalse()
        ->and($superAdmin->mustUseTwoFactor())->toBeFalse();

    $this->actingAs($user)->get(route('dashboard'))->assertOk();
    $this->actingAs($superAdmin)->get(route('roll-imports.index'))->assertOk();
})->with([WorkspaceRole::Admin, WorkspaceRole::Officer]);

it('tells the pages whether two-factor is forced', function () {
    config(['jejak.two_factor_required' => false]);

    $admin = User::factory()->withTwoFactor()->inWorkspace($this->pejabat, WorkspaceRole::Admin)->create();

    $this->actingAs($admin)->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('two_factor_required', false));

    config(['jejak.two_factor_required' => true]);

    $this->actingAs($admin)->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page->where('two_factor_required', true));
});

it('does not ask for the authentication code at login while TWO_FACTOR_REQUIRED is off, even if the account set it up', function () {
    config(['jejak.two_factor_required' => false]);

    $user = User::factory()->withTwoFactor()->inWorkspace($this->pejabat, WorkspaceRole::Admin)->create();

    $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);
});

it('asks for the authentication code at login while TWO_FACTOR_REQUIRED is on', function () {
    config(['jejak.two_factor_required' => true]);

    $user = User::factory()->withTwoFactor()->inWorkspace($this->pejabat, WorkspaceRole::Admin)->create();

    $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('two-factor.login'));

    $this->assertGuest();
});

it('hides the two-factor setup in the security settings while TWO_FACTOR_REQUIRED is off', function () {
    config(['jejak.two_factor_required' => false]);

    $user = User::factory()->inWorkspace($this->pejabat, WorkspaceRole::Viewer)->create();

    $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('security.edit'))
        ->assertInertia(fn ($page) => $page->where('canManageTwoFactor', false));
});
