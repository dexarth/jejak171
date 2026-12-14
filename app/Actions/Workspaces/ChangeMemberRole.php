<?php

namespace App\Actions\Workspaces;

use App\Enums\AuditAction;
use App\Enums\WorkspaceRole;
use App\Models\AuditLog;
use App\Models\Membership;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class ChangeMemberRole
{
    /**
     * @throws ValidationException when it would leave the workspace without an Admin, or changes the actor's own role
     */
    public function __invoke(User $actor, Membership $membership, WorkspaceRole $role): void
    {
        if ($membership->user_id === $actor->id) {
            throw ValidationException::withMessages(['member' => 'Anda tidak boleh menukar peranan anda sendiri.']);
        }

        if ($membership->role === $role) {
            return;
        }

        if ($membership->role === WorkspaceRole::Admin && $this->isLastAdmin($membership)) {
            throw ValidationException::withMessages(['member' => 'Ruang kerja mesti mempunyai sekurang-kurangnya seorang Pentadbir.']);
        }

        $from = $membership->role;

        $membership->update(['role' => $role]);

        AuditLog::record(
            $actor,
            AuditAction::UserRoleChanged,
            $membership->user,
            ['from' => $from->value, 'to' => $role->value],
            $membership->workspace_id,
        );
    }

    private function isLastAdmin(Membership $membership): bool
    {
        return Membership::where('workspace_id', $membership->workspace_id)
            ->where('role', WorkspaceRole::Admin)
            ->count() <= 1;
    }
}
