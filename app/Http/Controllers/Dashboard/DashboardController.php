<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\ProgramStatus;
use App\Enums\WorkspaceRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\DashboardRequest;
use App\Models\Program;
use App\Support\CoverageStats;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Dashboard Liputan. Pentadbir, Pegawai and Pemerhati see coverage counts for the active workspace.
 * Counter staff have nothing to see here, so they go straight to the counter.
 */
class DashboardController extends Controller
{
    public function __invoke(DashboardRequest $request): Response|RedirectResponse
    {
        if ($request->user()->currentRole() === WorkspaceRole::CounterStaff) {
            return to_route('checkin.index');
        }

        // A super admin with no workspace has no coverage to look at: their work is the roll import.
        if ($request->user()->currentRole() === null && $request->user()->isSuperAdmin()) {
            return to_route('roll-imports.index');
        }

        $programId = $request->integer('program_id') ?: null;
        $from = $request->validated('from');
        $to = $request->validated('to');

        $stats = new CoverageStats($programId, $from, $to);

        return Inertia::render('dashboard', [
            'kpis' => $stats->kpis(),
            'districts' => $stats->districts(),
            'duns' => $stats->duns(),
            'filters' => ['program_id' => $programId, 'from' => $from, 'to' => $to],
            'programs' => array_values(Program::query()
                ->where('status', '!=', ProgramStatus::Draft)
                ->orderByDesc('held_on')
                ->get()
                ->map(fn (Program $program) => ['id' => $program->id, 'name' => $program->name, 'held_on' => $program->held_on->toDateString()])
                ->all()),
        ]);
    }
}
