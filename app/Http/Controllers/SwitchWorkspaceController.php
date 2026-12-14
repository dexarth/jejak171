<?php

namespace App\Http\Controllers;

use App\Actions\Workspaces\SwitchWorkspace;
use App\Models\Workspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class SwitchWorkspaceController extends Controller
{
    public function __invoke(Request $request, Workspace $workspace, SwitchWorkspace $switchWorkspace): RedirectResponse
    {
        Gate::authorize('switch', $workspace);

        $switchWorkspace($request->user(), $workspace);

        // Land on the dashboard so nothing from the previous workspace stays on screen.
        return to_route('dashboard');
    }
}
