<?php

namespace App\Http\Controllers\Programs;

use App\Actions\Programs\ChangeProgramStatus;
use App\Enums\ProgramStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Programs\ChangeProgramStatusRequest;
use App\Models\Program;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Open registration, mark a program finished or cancel it.
 */
class ProgramStatusController extends Controller
{
    public function __invoke(ChangeProgramStatusRequest $request, Program $program, ChangeProgramStatus $changeProgramStatus): RedirectResponse
    {
        Gate::authorize('changeStatus', $program);

        $to = ProgramStatus::from($request->validated('status'));

        $changeProgramStatus($request->user(), $program, $to);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Status program ditukar kepada "'.$to->label().'".']);

        return to_route('programs.show', $program);
    }
}
