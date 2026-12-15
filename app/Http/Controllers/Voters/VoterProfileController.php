<?php

namespace App\Http\Controllers\Voters;

use App\Actions\Voters\UpdateVoterProfile;
use App\Enums\Bangsa;
use App\Http\Controllers\Controller;
use App\Http\Requests\Voters\UpdateVoterProfileRequest;
use App\Models\Voter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Saves the active workspace's own notes on a voter. The roll row is never edited.
 */
class VoterProfileController extends Controller
{
    public function update(UpdateVoterProfileRequest $request, Voter $voter, UpdateVoterProfile $updateVoterProfile): RedirectResponse
    {
        Gate::authorize('update', $voter);

        $changed = $updateVoterProfile($request->user(), $voter, [
            'verified_address' => $request->validated('verified_address'),
            'remarks' => $request->validated('remarks'),
            'bangsa' => Bangsa::from($request->validated('bangsa')),
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $changed === [] ? 'Tiada perubahan untuk disimpan.' : 'Profil pengundi telah dikemas kini.',
        ]);

        return to_route('voters.show', $voter);
    }
}
