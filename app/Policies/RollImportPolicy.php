<?php

namespace App\Policies;

use App\Models\User;

/**
 * The SPR roll is shared by both workspaces, so only a super admin (above the workspaces) may see or run its
 * imports. A workspace Pentadbir may not: their authority ends at their own workspace.
 */
class RollImportPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }
}
