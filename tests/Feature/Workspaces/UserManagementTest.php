<?php

use App\Actions\Workspaces\ChangeMemberRole;
use App\Actions\Workspaces\RemoveMember;
use App\Enums\AuditAction;
use App\Enums\WorkspaceRole;
use App\Models\AuditLog;
use App\Models\Membership;
use App\Models\User;
use App\Models\Workspace;
use App\Notifications\WorkspaceInvitation;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->pejabat = Workspace::factory()->create(['name' => 'Pejabat YB']);
    $this->parti = Workspace::factory()->create(['name' => 'Parti']);

    // A fixed name: the members list is sorted by name, so a random one would make tests that read it flaky.
    $this->admin = User::factory()->withTwoFactor()->inWorkspace($this->pejabat, WorkspaceRole::Admin)->create(['name' => 'Admin Contoh']);
});

function memberOf(Workspace $workspace, WorkspaceRole $role, array $attributes = []): Membership
{
    $user = User::factory()->withTwoFactor()->inWorkspace($workspace, $role)->create($attributes);

    return Membership::where('user_id', $user->id)->sole();
}

function audit(AuditAction $action)
{
    return AuditLog::withoutGlobalScopes()->where('action', $action);
}

// --- who may manage users ---------------------------------------------------

it('lets an Admin see only the members of their own workspace', function () {
    memberOf($this->pejabat, WorkspaceRole::Officer, ['name' => 'Pegawai Contoh']);
    memberOf($this->parti, WorkspaceRole::Officer, ['name' => 'Orang Parti Contoh']);

    $this->actingAs($this->admin)
        ->get(route('workspace.users.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('workspace/users')
            ->has('members', 2)
            ->where('members.1.name', 'Pegawai Contoh')
            ->has('roles', 4)
        );
});

it('forbids everyone but an Admin from the user pages', function (WorkspaceRole $role) {
    $user = User::factory()->withTwoFactor()->inWorkspace($this->pejabat, $role)->create();
    $other = memberOf($this->pejabat, WorkspaceRole::Viewer);

    $this->actingAs($user);

    $this->get(route('workspace.users.index'))->assertForbidden();
    $this->post(route('workspace.users.store'), ['name' => 'X', 'email' => 'x@example.test', 'role' => 'viewer'])->assertForbidden();
    $this->patch(route('workspace.users.update', $other), ['role' => 'admin'])->assertForbidden();
    $this->delete(route('workspace.users.destroy', $other))->assertForbidden();
})->with([WorkspaceRole::Officer, WorkspaceRole::CounterStaff, WorkspaceRole::Viewer]);

it('forbids an Admin from managing a user of another workspace', function () {
    $outsider = memberOf($this->parti, WorkspaceRole::Officer);

    $this->actingAs($this->admin);

    $this->patch(route('workspace.users.update', $outsider), ['role' => 'viewer'])->assertForbidden();
    $this->delete(route('workspace.users.destroy', $outsider))->assertForbidden();
    $this->post(route('workspace.users.resend', $outsider))->assertForbidden();

    expect($outsider->fresh())->not->toBeNull()
        ->and($outsider->fresh()->role)->toBe(WorkspaceRole::Officer);
});

it('does not let an Admin of another workspace act here by switching the active workspace without membership', function () {
    $partiAdmin = User::factory()->withTwoFactor()->inWorkspace($this->parti, WorkspaceRole::Admin)->create();
    $partiAdmin->forceFill(['active_workspace_id' => $this->pejabat->id])->save();

    $this->actingAs(User::find($partiAdmin->id))->get(route('workspace.users.index'))->assertForbidden();
});

// --- invitations ------------------------------------------------------------

it('invites a new user: creates the account, the membership, the audit row and the email', function () {
    Notification::fake();

    $this->actingAs($this->admin)
        ->post(route('workspace.users.store'), [
            'name' => 'Pegawai Baharu Contoh',
            'email' => 'Pegawai.Baharu@Example.Test',
            'role' => 'officer',
        ])
        ->assertRedirect(route('workspace.users.index'));

    $user = User::where('email', 'pegawai.baharu@example.test')->sole();
    $membership = Membership::where('user_id', $user->id)->sole();

    expect($membership->workspace_id)->toBe($this->pejabat->id)
        ->and($membership->role)->toBe(WorkspaceRole::Officer)
        ->and($membership->invited_by)->toBe($this->admin->id)
        ->and($user->active_workspace_id)->toBe($this->pejabat->id)
        ->and($user->email_verified_at)->toBeNull();

    Notification::assertSentTo($user, WorkspaceInvitation::class);

    $log = audit(AuditAction::UserInvited)->sole();
    expect($log->user_id)->toBe($this->admin->id)
        ->and($log->subject_id)->toBe($user->id)
        ->and($log->changes)->toBe(['role' => 'officer']);
});

it('gives the invited account a password nobody knows', function () {
    Notification::fake();

    $this->actingAs($this->admin)->post(route('workspace.users.store'), [
        'name' => 'Pemerhati Contoh', 'email' => 'pemerhati.baharu@example.test', 'role' => 'viewer',
    ]);

    $user = User::where('email', 'pemerhati.baharu@example.test')->sole();

    expect(Hash::check('password', $user->password))->toBeFalse()
        ->and(strlen($user->password))->toBeGreaterThan(30);
});

it('lets the invitee set their own password from the email link and then log in', function () {
    Notification::fake();

    $this->actingAs($this->admin)->post(route('workspace.users.store'), [
        'name' => 'Petugas Contoh', 'email' => 'petugas.baharu@example.test', 'role' => 'counter_staff',
    ]);

    $user = User::where('email', 'petugas.baharu@example.test')->sole();

    $url = null;
    Notification::assertSentTo($user, WorkspaceInvitation::class, function (WorkspaceInvitation $notification) use ($user, &$url) {
        $url = $notification->toMail($user)->actionUrl;

        return true;
    });

    expect($url)->toContain('/reset-password/')->toContain(urlencode('petugas.baharu@example.test'));

    $token = basename(parse_url($url, PHP_URL_PATH));

    auth()->logout();

    $this->post(route('password.update'), [
        'token' => $token,
        'email' => 'petugas.baharu@example.test',
        'password' => 'Kata-Laluan-Sendiri-1',
        'password_confirmation' => 'Kata-Laluan-Sendiri-1',
    ])->assertSessionHasNoErrors();

    expect($user->fresh()->email_verified_at)->not->toBeNull();

    $this->post(route('login.store'), ['email' => 'petugas.baharu@example.test', 'password' => 'Kata-Laluan-Sendiri-1']);

    $this->assertAuthenticatedAs($user);
});

it('writes the invitation email in Bahasa Melayu with the workspace and role', function () {
    $user = User::factory()->create(['name' => 'Penerima Contoh']);
    $mail = (new WorkspaceInvitation('token-contoh', $this->pejabat, WorkspaceRole::Officer))->toMail($user);

    expect($mail->subject)->toContain('Pejabat YB')
        ->and($mail->greeting)->toBe('Salam Penerima Contoh,')
        ->and($mail->introLines[0])->toContain('Pejabat YB')->toContain('Pegawai')
        ->and($mail->actionText)->toBe('Tetapkan kata laluan')
        ->and($mail->outroLines[0])->toContain('24 jam');
});

it('rejects an invitation for an email that already has an account', function () {
    Notification::fake();
    $existing = User::factory()->create();

    $this->actingAs($this->admin)
        ->post(route('workspace.users.store'), ['name' => 'Pendua', 'email' => $existing->email, 'role' => 'viewer'])
        ->assertSessionHasErrors('email');

    Notification::assertNothingSent();
});

it('validates the invitation fields', function () {
    $this->actingAs($this->admin)
        ->post(route('workspace.users.store'), ['name' => '', 'email' => 'bukan-emel', 'role' => 'ketua'])
        ->assertSessionHasErrors(['name', 'email', 'role']);
});

it('resends an invitation to someone who has not accepted yet', function () {
    Notification::fake();
    $pending = memberOf($this->pejabat, WorkspaceRole::Viewer, ['email_verified_at' => null]);

    $this->actingAs($this->admin)->post(route('workspace.users.resend', $pending))->assertRedirect(route('workspace.users.index'));

    Notification::assertSentTo($pending->user, WorkspaceInvitation::class);
    expect(audit(AuditAction::InvitationResent)->count())->toBe(1);
});

it('refuses to resend an invitation to someone who already accepted', function () {
    Notification::fake();
    $active = memberOf($this->pejabat, WorkspaceRole::Viewer);

    $this->actingAs($this->admin)->post(route('workspace.users.resend', $active))->assertStatus(422);

    Notification::assertNothingSent();
});

// --- changing roles ---------------------------------------------------------

it('changes a role and audits it', function () {
    $member = memberOf($this->pejabat, WorkspaceRole::Viewer);

    $this->actingAs($this->admin)->patch(route('workspace.users.update', $member), ['role' => 'officer'])
        ->assertRedirect(route('workspace.users.index'));

    expect($member->fresh()->role)->toBe(WorkspaceRole::Officer)
        ->and(audit(AuditAction::UserRoleChanged)->sole()->changes)->toBe(['from' => 'viewer', 'to' => 'officer']);
});

it('does not let an Admin change their own role', function () {
    $own = Membership::where('user_id', $this->admin->id)->sole();

    $this->actingAs($this->admin)->patch(route('workspace.users.update', $own), ['role' => 'viewer'])
        ->assertSessionHasErrors('member');

    expect($own->fresh()->role)->toBe(WorkspaceRole::Admin);
});

it('refuses to demote the last Admin', function () {
    // The screens cannot reach this (an Admin cannot change themselves, so the actor is always a second Admin).
    // The guard is for two Admins acting at the same moment, so it is tested on the action directly.
    $lastAdmin = Membership::where('user_id', $this->admin->id)->sole();
    $actor = User::factory()->create();

    expect(fn () => app(ChangeMemberRole::class)($actor, $lastAdmin, WorkspaceRole::Viewer))
        ->toThrow(ValidationException::class, 'sekurang-kurangnya seorang Pentadbir');

    expect($lastAdmin->fresh()->role)->toBe(WorkspaceRole::Admin);
});

it('rejects an unknown role', function () {
    $member = memberOf($this->pejabat, WorkspaceRole::Viewer);

    $this->actingAs($this->admin)->patch(route('workspace.users.update', $member), ['role' => 'ketua'])
        ->assertSessionHasErrors('role');
});

// --- removing users ---------------------------------------------------------

it('removes a member and deactivates an account left with no workspace', function () {
    $member = memberOf($this->pejabat, WorkspaceRole::Officer);
    $user = $member->user;

    $this->actingAs($this->admin)->delete(route('workspace.users.destroy', $member))
        ->assertRedirect(route('workspace.users.index'));

    expect(Membership::find($member->id))->toBeNull()
        ->and($user->fresh()->deactivated_at)->not->toBeNull()
        ->and($user->fresh()->active_workspace_id)->toBeNull()
        ->and(User::find($user->id))->not->toBeNull()
        ->and(audit(AuditAction::UserRemoved)->sole()->changes)->toBe(['deactivated' => true]);
});

it('keeps the account and moves it to its other workspace when only one membership is removed', function () {
    $user = User::factory()->withTwoFactor()
        ->inWorkspace($this->pejabat, WorkspaceRole::Officer)
        ->inWorkspace($this->parti, WorkspaceRole::Viewer, active: false)
        ->create();
    $membership = Membership::where('user_id', $user->id)->where('workspace_id', $this->pejabat->id)->sole();

    $this->actingAs($this->admin)->delete(route('workspace.users.destroy', $membership));

    expect($user->fresh()->deactivated_at)->toBeNull()
        ->and($user->fresh()->active_workspace_id)->toBe($this->parti->id)
        ->and(audit(AuditAction::UserRemoved)->sole()->changes)->toBe(['deactivated' => false]);
});

it('does not let an Admin remove themselves', function () {
    $own = Membership::where('user_id', $this->admin->id)->sole();

    $this->actingAs($this->admin)->delete(route('workspace.users.destroy', $own))->assertSessionHasErrors('member');

    expect($own->fresh())->not->toBeNull();
});

it('refuses to remove the last Admin', function () {
    // Same as above: unreachable from the screens, guarding against two Admins acting together.
    $lastAdmin = Membership::where('user_id', $this->admin->id)->sole();
    $actor = User::factory()->create();

    expect(fn () => app(RemoveMember::class)($actor, $lastAdmin))
        ->toThrow(ValidationException::class, 'sekurang-kurangnya seorang Pentadbir');

    expect($lastAdmin->fresh())->not->toBeNull()
        ->and($this->admin->fresh()->deactivated_at)->toBeNull();
});

it('may demote or remove an Admin while another Admin remains', function () {
    $second = memberOf($this->pejabat, WorkspaceRole::Admin);

    $this->actingAs($this->admin)->patch(route('workspace.users.update', $second), ['role' => 'officer'])->assertSessionHasNoErrors();
    expect($second->fresh()->role)->toBe(WorkspaceRole::Officer);

    $third = memberOf($this->pejabat, WorkspaceRole::Admin);
    $this->actingAs($this->admin)->delete(route('workspace.users.destroy', $third))->assertSessionHasNoErrors();
    expect(Membership::find($third->id))->toBeNull();
});
