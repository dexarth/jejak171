<?php

namespace App\Actions\Workspaces;

use App\Enums\AuditAction;
use App\Enums\WorkspaceRole;
use App\Models\AuditLog;
use App\Models\Membership;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class InviteUser
{
    public function __construct(private readonly SendInvitation $sendInvitation) {}

    /**
     * Create the account with a random password nobody knows, add it to the workspace, and email
     * the invitation. The invitee sets their own password from the link. The caller must already
     * have authorised it (WorkspacePolicy::manageUsers).
     */
    public function __invoke(User $inviter, Workspace $workspace, string $name, string $email, WorkspaceRole $role): User
    {
        $user = DB::transaction(function () use ($inviter, $workspace, $name, $email, $role): User {
            $user = User::create([
                'name' => $name,
                'email' => Str::lower($email),
                'password' => Str::random(64),
            ]);

            $user->forceFill(['active_workspace_id' => $workspace->id])->save();

            Membership::create([
                'workspace_id' => $workspace->id,
                'user_id' => $user->id,
                'role' => $role,
                'invited_by' => $inviter->id,
            ]);

            AuditLog::record($inviter, AuditAction::UserInvited, $user, ['role' => $role->value], $workspace->id);

            return $user;
        });

        ($this->sendInvitation)($user, $workspace, $role);

        return $user;
    }
}
