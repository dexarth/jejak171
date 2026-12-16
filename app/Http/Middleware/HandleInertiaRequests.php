<?php

namespace App\Http\Middleware;

use App\Models\Membership;
use App\Models\Workspace;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Laravel\Fortify\Features;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'aid_requires_confirmation' => (bool) config('jejak.aid_requires_confirmation'),
            'privacy_notice_required' => (bool) config('jejak.privacy_notice_required'),
            'two_factor_required' => (bool) config('jejak.two_factor_required'),
            'passkeys_enabled' => (bool) config('jejak.passkeys_enabled') && Features::enabled(Features::passkeys()),
            'auth' => [
                'user' => $request->user(),
                'is_super_admin' => $request->user()?->isSuperAdmin() === true,
            ],
            // The workspace the user is working in, and the ones they can switch to (for the switcher).
            'workspace' => fn () => $this->currentWorkspace($request),
            'workspaces' => fn () => $this->availableWorkspaces($request),
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    /**
     * @return array{id: int, key: string, name: string, role: array{value: string, label: string}}|null
     */
    private function currentWorkspace(Request $request): ?array
    {
        $user = $request->user();
        $workspaceId = $user?->currentWorkspaceId();
        $role = $user?->currentRole();
        $workspace = $workspaceId === null ? null : Workspace::find($workspaceId);

        if ($workspace === null || $role === null) {
            return null;
        }

        return [
            'id' => $workspace->id,
            'key' => $workspace->key,
            'name' => $workspace->name,
            'role' => ['value' => $role->value, 'label' => $role->label()],
        ];
    }

    /**
     * @return list<array{id: int, key: string, name: string, role: array{value: string, label: string}}>
     */
    private function availableWorkspaces(Request $request): array
    {
        $user = $request->user();

        if ($user === null || $user->deactivated_at !== null) {
            return [];
        }

        return array_values(
            $user->memberships()
                ->with('workspace')
                ->get()
                ->sortBy(fn (Membership $membership) => $membership->workspace->name)
                ->map(fn (Membership $membership) => [
                    'id' => $membership->workspace->id,
                    'key' => $membership->workspace->key,
                    'name' => $membership->workspace->name,
                    'role' => ['value' => $membership->role->value, 'label' => $membership->role->label()],
                ])
                ->all(),
        );
    }
}
