<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

/**
 * Limits every query to the signed-in user's active workspace.
 *
 * Fails closed: with no signed-in user, no active workspace, or a workspace the
 * user is no longer a member of, a query returns nothing instead of everything.
 * Code that really must see all workspaces (seeders, imports) has to say so
 * with withoutGlobalScope(WorkspaceScope::class).
 *
 * @implements Scope<Model>
 */
class WorkspaceScope implements Scope
{
    /**
     * @param  Builder<covariant Model>  $builder
     */
    public function apply(Builder $builder, Model $model): void
    {
        $workspaceId = Auth::user()?->currentWorkspaceId();

        if ($workspaceId === null) {
            $builder->whereRaw('1 = 0');

            return;
        }

        $builder->where($model->qualifyColumn('workspace_id'), $workspaceId);
    }
}
