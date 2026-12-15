<?php

namespace App\Http\Controllers\Voters;

use App\Enums\AuditAction;
use App\Enums\Bangsa;
use App\Http\Controllers\Controller;
use App\Http\Requests\Voters\SearchVoterRequest;
use App\Models\AuditLog;
use App\Models\Voter;
use App\Models\VoterProfile;
use App\Support\IcNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Profil Pengundi: find a voter on the shared roll by IC and read their profile (Admin and Officer only).
 *
 * The IC only ever travels in a POST body, never in a URL, and the page that follows is addressed by the
 * voter's id, so an IC cannot end up in access logs, browser history or a referrer header.
 */
class VoterController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('viewAny', Voter::class);

        return Inertia::render('voters/index');
    }

    public function search(SearchVoterRequest $request): RedirectResponse
    {
        Gate::authorize('viewAny', Voter::class);

        $voter = Voter::findByIc($request->validated('ic'));

        // Say what is wrong without ever repeating the number back.
        if ($voter === null) {
            throw ValidationException::withMessages([
                'ic' => IcNumber::tryFrom($request->validated('ic')) === null
                    ? 'Nombor IC mesti 12 digit.'
                    : 'Tiada rekod pengundi P.171 untuk nombor IC ini.',
            ]);
        }

        return to_route('voters.show', $voter);
    }

    public function show(Request $request, Voter $voter): Response
    {
        Gate::authorize('view', $voter);

        $voter->load('pollingDistrict.dun');

        // Scoped to the active workspace, so the other workspace's notes are never read.
        $profile = VoterProfile::where('voter_id', $voter->id)->with('verifier')->first();

        AuditLog::record($request->user(), AuditAction::ProfileViewed, $voter);

        $district = $voter->pollingDistrict;

        return Inertia::render('voters/show', [
            'voter' => [
                'id' => $voter->id,
                'name' => $voter->name,
                'masked_ic' => $voter->maskedIc(),
                'gender' => $voter->gender?->label(),
                'age' => $voter->age(),
                'parlimen' => 'P.171 Sepanggar',
                'dun' => ['code' => $district->dun->code, 'name' => $district->dun->name],
                'polling_district' => ['code' => $district->code, 'name' => $district->name],
                'roll_address' => $voter->address,
            ],
            'profile' => [
                'verified_address' => $profile?->verified_address,
                'remarks' => $profile?->remarks,
                'bangsa' => ($profile->bangsa ?? Bangsa::NotStated)->value,
                'verified_by' => $profile?->verifier?->name,
                'verified_at' => $profile?->verified_at?->toIso8601String(),
            ],
            'bangsa_options' => Bangsa::options(),
        ]);
    }
}
