<?php

namespace App\Actions\Workspaces;

use App\Enums\AuditAction;
use App\Models\AuditLog;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;

class SwitchWorkspace
{
    /**
     * Make $workspace the user's active workspace and write the audit row.
     * The caller must already have authorised it (WorkspacePolicy::switch).
     */
    public function __invoke(User $user, Workspace $workspace): void
    {
        $from = $user->active_workspace_id;

        if ($from === $workspace->id) {
            return;
        }

        DB::transaction(function () use ($user, $workspace, $from): void {
            $user->forceFill(['active_workspace_id' => $workspace->id])->save();

            AuditLog::record(
                user: $user,
                action: AuditAction::WorkspaceSwitched,
                subject: $workspace,
                changes: ['from' => $from, 'to' => $workspace->id],
                workspaceId: $workspace->id,
            );
        });
    }
}
