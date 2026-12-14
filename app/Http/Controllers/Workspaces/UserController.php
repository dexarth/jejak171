<?php

namespace App\Http\Controllers\Workspaces;

use App\Actions\Workspaces\ChangeMemberRole;
use App\Actions\Workspaces\InviteUser;
use App\Actions\Workspaces\RemoveMember;
use App\Actions\Workspaces\SendInvitation;
use App\Enums\AuditAction;
use App\Enums\WorkspaceRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Workspaces\ChangeRoleRequest;
use App\Http\Requests\Workspaces\InviteUserRequest;
use App\Models\AuditLog;
use App\Models\Membership;
use App\Models\Workspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pentadbir only: who belongs to the active workspace and in which role.
 */
class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $workspace = $this->workspace($request);

        Gate::authorize('manageUsers', $workspace);

        $members = Membership::where('workspace_id', $workspace->id)
            ->with('user')
            ->get()
            ->sortBy(fn (Membership $membership) => mb_strtolower($membership->user->name))
            ->map(fn (Membership $membership) => [
                'id' => $membership->id,
                'name' => $membership->user->name,
                'email' => $membership->user->email,
                'role' => ['value' => $membership->role->value, 'label' => $membership->role->label()],
                'pending' => $membership->user->email_verified_at === null,
                'two_factor' => $membership->user->hasEnabledTwoFactorAuthentication(),
                'is_self' => $membership->user_id === $request->user()->id,
            ]);

        return Inertia::render('workspace/users', [
            'members' => array_values($members->all()),
            'roles' => array_map(
                fn (WorkspaceRole $role) => ['value' => $role->value, 'label' => $role->label()],
                WorkspaceRole::cases(),
            ),
        ]);
    }

    public function store(InviteUserRequest $request, InviteUser $inviteUser): RedirectResponse
    {
        $workspace = $this->workspace($request);

        Gate::authorize('manageUsers', $workspace);

        $user = $inviteUser(
            $request->user(),
            $workspace,
            $request->validated('name'),
            $request->validated('email'),
            WorkspaceRole::from($request->validated('role')),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Jemputan telah dihantar ke '.$user->email.'.']);

        return to_route('workspace.users.index');
    }

    public function update(ChangeRoleRequest $request, Membership $membership, ChangeMemberRole $changeMemberRole): RedirectResponse
    {
        Gate::authorize('manageUsers', $membership->workspace);

        $changeMemberRole($request->user(), $membership, WorkspaceRole::from($request->validated('role')));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Peranan telah dikemas kini.']);

        return to_route('workspace.users.index');
    }

    public function destroy(Request $request, Membership $membership, RemoveMember $removeMember): RedirectResponse
    {
        Gate::authorize('manageUsers', $membership->workspace);

        $removeMember($request->user(), $membership);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pengguna telah dikeluarkan daripada ruang kerja.']);

        return to_route('workspace.users.index');
    }

    public function resend(Request $request, Membership $membership, SendInvitation $sendInvitation): RedirectResponse
    {
        Gate::authorize('manageUsers', $membership->workspace);

        // Only for accounts that have not accepted yet. A password reset is the way back in for everyone else.
        abort_if($membership->user->email_verified_at !== null, 422, 'Pengguna ini sudah menerima jemputan.');

        $sendInvitation($membership->user, $membership->workspace, $membership->role);

        AuditLog::record($request->user(), AuditAction::InvitationResent, $membership->user, [], $membership->workspace_id);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Jemputan telah dihantar semula.']);

        return to_route('workspace.users.index');
    }

    private function workspace(Request $request): Workspace
    {
        $id = $request->user()->currentWorkspaceId();

        abort_if($id === null, 403);

        return Workspace::findOrFail($id);
    }
}
