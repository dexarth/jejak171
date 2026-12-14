<?php

namespace App\Actions\Workspaces;

use App\Enums\AuditAction;
use App\Enums\WorkspaceRole;
use App\Models\AuditLog;
use App\Models\Membership;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RemoveMember
{
    /**
     * Take the user out of the workspace. An account left with no workspace is deactivated, never
     * deleted, so audit rows that point at it stay valid.
     *
     * @throws ValidationException when it would leave the workspace without an Admin, or removes the actor
     */
    public function __invoke(User $actor, Membership $membership): void
    {
        if ($membership->user_id === $actor->id) {
            throw ValidationException::withMessages(['member' => 'Anda tidak boleh mengeluarkan diri anda sendiri.']);
        }

        $lastAdmin = $membership->role === WorkspaceRole::Admin
            && Membership::where('workspace_id', $membership->workspace_id)->where('role', WorkspaceRole::Admin)->count() <= 1;

        if ($lastAdmin) {
            throw ValidationException::withMessages(['member' => 'Ruang kerja mesti mempunyai sekurang-kurangnya seorang Pentadbir.']);
        }

        DB::transaction(function () use ($actor, $membership): void {
            $user = $membership->user;
            $workspaceId = $membership->workspace_id;

            $membership->delete();

            $otherWorkspaceId = Membership::where('user_id', $user->id)->orderBy('id')->value('workspace_id');

            $user->forceFill([
                'active_workspace_id' => $user->active_workspace_id === $workspaceId ? $otherWorkspaceId : $user->active_workspace_id,
                'deactivated_at' => $otherWorkspaceId === null ? now() : $user->deactivated_at,
            ])->save();

            AuditLog::record(
                $actor,
                AuditAction::UserRemoved,
                $user,
                ['deactivated' => $otherWorkspaceId === null],
                $workspaceId,
            );
        });
    }
}
