<?php

namespace App\Http\Controllers\Programs;

use App\Http\Controllers\Controller;
use App\Models\Counter;
use App\Models\Program;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * Add and remove the check-in counters of a program (Pentadbir and Pegawai).
 */
class CounterController extends Controller
{
    public function store(Request $request, Program $program): RedirectResponse
    {
        Gate::authorize('manageCounters', $program);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique('counters', 'name')->where('program_id', $program->id)],
        ]);

        $program->counters()->create($validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Kaunter telah ditambah.']);

        return to_route('programs.show', $program);
    }

    public function destroy(Program $program, Counter $counter): RedirectResponse
    {
        Gate::authorize('manageCounters', $program);

        // The counter in the address must belong to the program in the address.
        abort_unless($counter->program_id === $program->id, 404);

        if ($counter->attendances()->exists()) {
            throw ValidationException::withMessages(['counter' => 'Kaunter ini sudah merekod kehadiran dan tidak boleh dibuang.']);
        }

        if ($program->counters()->count() <= 1) {
            throw ValidationException::withMessages(['counter' => 'Program mesti mempunyai sekurang-kurangnya satu kaunter.']);
        }

        $counter->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Kaunter telah dibuang.']);

        return to_route('programs.show', $program);
    }
}
