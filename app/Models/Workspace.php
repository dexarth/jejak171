<?php

namespace App\Models;

use Database\Factories\WorkspaceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * One of the two isolated workspaces: Pejabat YB or Parti. It is also the Penganjur of its programs.
 *
 * @property int $id
 * @property string $key
 * @property string $name
 */
#[Fillable(['key', 'name'])]
class Workspace extends Model
{
    /** @use HasFactory<WorkspaceFactory> */
    use HasFactory;

    /**
     * @return BelongsToMany<User, $this, Membership>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'workspace_user')
            ->using(Membership::class)
            ->withPivot(['role', 'invited_by', 'created_at']);
    }
}
