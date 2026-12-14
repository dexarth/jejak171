<?php

namespace App\Actions\Workspaces;

use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\Workspace;
use App\Notifications\WorkspaceInvitation;
use Illuminate\Support\Facades\Password;

class SendInvitation
{
    /**
     * Make a fresh password-setup link for the user and email it. Any earlier link stops working.
     */
    public function __invoke(User $user, Workspace $workspace, WorkspaceRole $role): void
    {
        $token = Password::broker()->createToken($user);

        $user->notify(new WorkspaceInvitation($token, $workspace, $role));
    }
}
