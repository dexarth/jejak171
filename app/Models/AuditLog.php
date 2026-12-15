<?php

namespace App\Models;

use App\Enums\AuditAction;
use App\Models\Concerns\BelongsToWorkspace;
use Database\Factories\AuditLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Append-only audit trail: profile views, profile edits, aid confirmations, workspace switches.
 * Rows are never updated or deleted by application code.
 *
 * @property int $id
 * @property int|null $workspace_id
 * @property int|null $user_id
 * @property AuditAction $action
 * @property string|null $subject_type
 * @property int|null $subject_id
 * @property array<string, mixed>|null $changes
 * @property string|null $ip_address
 * @property Carbon|null $created_at
 */
#[Fillable(['workspace_id', 'user_id', 'action', 'subject_type', 'subject_id', 'changes', 'ip_address'])]
class AuditLog extends Model
{
    /** @use HasFactory<AuditLogFactory> */
    use BelongsToWorkspace, HasFactory;

    public const UPDATED_AT = null;

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Audit log rows cannot be updated.'));
        static::deleting(fn () => throw new LogicException('Audit log rows cannot be deleted.'));
    }

    /**
     * Write one audit row. Pass the workspace explicitly: it is where the action took effect,
     * which for a workspace switch is the workspace being switched to.
     *
     * @param  array<string, mixed>  $changes  Field names and values. Never a plain IC number.
     */
    public static function record(
        User $user,
        AuditAction $action,
        ?Model $subject = null,
        array $changes = [],
        ?int $workspaceId = null,
    ): self {
        return self::create([
            'workspace_id' => $workspaceId ?? $user->currentWorkspaceId(),
            'user_id' => $user->id,
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'changes' => $changes === [] ? null : $changes,
            'ip_address' => request()->ip(),
        ]);
    }

    /**
     * Write an audit row for something done from the console, where nobody is signed in. The row has no user.
     *
     * @param  array<string, mixed>  $changes  Field names and values. Never a plain IC number.
     */
    public static function recordSystem(AuditAction $action, ?Model $subject = null, array $changes = []): self
    {
        return self::create([
            'workspace_id' => null,
            'user_id' => null,
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'changes' => $changes === [] ? null : $changes,
            'ip_address' => null,
        ]);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'action' => AuditAction::class,
            'changes' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
