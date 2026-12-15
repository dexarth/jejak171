<?php

namespace Database\Factories;

use App\Enums\WorkspaceRole;
use App\Models\Membership;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * A super admin: runs the SPR roll import and belongs to no workspace unless you add one. Needs two-factor like Admin.
     */
    public function superAdmin(): static
    {
        return $this->state(fn () => ['is_super_admin' => true])->withTwoFactor();
    }

    /**
     * Make the user a member of a workspace with the given role. Call it twice for two workspaces.
     * The first workspace becomes the active one unless $active is false.
     */
    public function inWorkspace(Workspace $workspace, WorkspaceRole $role = WorkspaceRole::Officer, bool $active = true): static
    {
        return $this->afterCreating(function (User $user) use ($workspace, $role, $active): void {
            Membership::create([
                'workspace_id' => $workspace->id,
                'user_id' => $user->id,
                'role' => $role,
            ]);

            if ($active && $user->active_workspace_id === null) {
                $user->forceFill(['active_workspace_id' => $workspace->id])->save();
            }
        });
    }

    /**
     * Indicate that the account is deactivated.
     */
    public function deactivated(): static
    {
        return $this->state(fn (array $attributes) => [
            'deactivated_at' => now(),
        ]);
    }

    /**
     * Indicate that the model has two-factor authentication configured.
     */
    public function withTwoFactor(): static
    {
        return $this->state(fn (array $attributes) => [
            'two_factor_secret' => encrypt('secret'),
            'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1'])),
            'two_factor_confirmed_at' => now(),
        ]);
    }
}
