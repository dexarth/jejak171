<?php

namespace App\Models;

use App\Enums\WorkspaceRole;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property int|null $active_workspace_id
 * @property Carbon|null $deactivated_at
 * @property bool $is_super_admin
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /** The active workspace id that currentWorkspaceId() last checked, and whether it passed. */
    private ?int $checkedWorkspaceId = null;

    private bool $checkedWorkspaceValid = false;

    /**
     * @return HasMany<Membership, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    /**
     * @return BelongsToMany<Workspace, $this, Membership>
     */
    public function workspaces(): BelongsToMany
    {
        return $this->belongsToMany(Workspace::class, 'workspace_user')
            ->using(Membership::class)
            ->withPivot(['role', 'invited_by', 'created_at']);
    }

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function activeWorkspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class, 'active_workspace_id');
    }

    public function isMemberOf(Workspace|int $workspace): bool
    {
        return $this->memberships()
            ->where('workspace_id', $workspace instanceof Workspace ? $workspace->id : $workspace)
            ->exists();
    }

    public function roleIn(Workspace|int $workspace): ?WorkspaceRole
    {
        return $this->memberships()
            ->where('workspace_id', $workspace instanceof Workspace ? $workspace->id : $workspace)
            ->first()
            ?->role;
    }

    /**
     * The workspace this user is working in, or null when none is active, the account is
     * deactivated, or the user is no longer a member of the workspace they last switched to.
     * Every workspace-scoped query goes through this, so it never trusts active_workspace_id alone.
     *
     * The membership check is remembered on this instance, so a membership removed mid-request
     * is only noticed on a fresh instance (the next request).
     */
    public function currentWorkspaceId(): ?int
    {
        $active = $this->active_workspace_id;

        if ($active === null || $this->deactivated_at !== null) {
            return null;
        }

        if ($this->checkedWorkspaceId !== $active) {
            $this->checkedWorkspaceValid = $this->isMemberOf($active);
            $this->checkedWorkspaceId = $active;
        }

        return $this->checkedWorkspaceValid ? $active : null;
    }

    /**
     * A super admin runs the shared SPR roll import and nothing else: it gives no access to any workspace's
     * data. A deactivated account is never a super admin.
     */
    public function isSuperAdmin(): bool
    {
        return $this->is_super_admin && $this->deactivated_at === null;
    }

    /**
     * Whether the user holds a role (in any workspace) that requires two-factor authentication.
     * A super admin always does. Nobody does while TWO_FACTOR_REQUIRED is off (config jejak.two_factor_required).
     */
    public function mustUseTwoFactor(): bool
    {
        if (! config('jejak.two_factor_required')) {
            return false;
        }

        if ($this->is_super_admin) {
            return true;
        }

        $roles = array_values(array_map(
            fn (WorkspaceRole $role) => $role->value,
            array_filter(WorkspaceRole::cases(), fn (WorkspaceRole $role) => $role->requiresTwoFactor()),
        ));

        return $this->memberships()->whereIn('role', $roles)->exists();
    }

    public function currentRole(): ?WorkspaceRole
    {
        $id = $this->currentWorkspaceId();

        return $id === null ? null : $this->roleIn($id);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'deactivated_at' => 'datetime',
            'is_super_admin' => 'boolean',
        ];
    }
}
