<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Workspace;

class WorkspacePolicy
{
    /**
     * A user may switch only into a workspace they belong to, and only while their account is active.
     */
    public function switch(User $user, Workspace $workspace): bool
    {
        return $user->deactivated_at === null && $user->isMemberOf($workspace);
    }
}
