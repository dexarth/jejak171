<?php

namespace App\Http\Controllers\Aid;

use App\Actions\Aid\ConfirmAidHandoff;
use App\Actions\Aid\RemoveAidHandoff;
use App\Enums\AidStatus;
use App\Http\Controllers\Controller;
use App\Models\AidHandoff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Serahan Bantuan: the aid list for Pegawai and Pentadbir. With aid confirmation on, handoffs are confirmed here
 * and count only after that; with it off, aid counts when recorded and a mistaken one can be removed here.
 */
class AidHandoffController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', AidHandoff::class);

        // With confirmation on, pending is the default view: that is the work waiting to be done. Otherwise all.
        $status = AidStatus::tryFrom((string) $request->query('status', AidStatus::confirmationRequired() ? AidStatus::Pending->value : 'all'));

        $handoffs = AidHandoff::query()
            ->with(['aidType', 'program', 'voter', 'temporaryParticipant', 'recorder', 'confirmer'])
            ->when($status, fn ($query) => $query->where('status', $status))
            ->latest('id')
            ->simplePaginate(15)
            ->withQueryString();

        return Inertia::render('aid/index', [
            'handoffs' => [
                'data' => array_values($handoffs->getCollection()->map(function (AidHandoff $handoff) {
                    $person = $handoff->voter ?? $handoff->temporaryParticipant;
                    $isVoter = $handoff->voter_id !== null;

                    return [
                        'id' => $handoff->id,
                        'person' => [
                            'name' => $person?->name,
                            'masked_ic' => $person?->maskedIc(),
                            'kind' => $isVoter ? 'voter' : 'temporary',
                            'history_url' => $isVoter
                                ? route('voters.history', $handoff->voter_id)
                                : route('participants.history', $handoff->temporary_participant_id),
                        ],
                        'program' => $handoff->program?->name,
                        'aid_type' => $handoff->aidType->name,
                        'quantity' => $handoff->quantity,
                        'status' => ['value' => $handoff->status->value, 'label' => $handoff->status->label()],
                        'recorded_by' => $handoff->recorder->name,
                        'recorded_at' => $handoff->created_at?->toIso8601String(),
                        'confirmed_by' => $handoff->confirmer?->name,
                        'confirmed_at' => $handoff->confirmed_at?->toIso8601String(),
                        'notes' => $handoff->notes,
                    ];
                })->all()),
                'prev_page_url' => $handoffs->previousPageUrl(),
                'next_page_url' => $handoffs->nextPageUrl(),
            ],
            'filter' => $status?->value,
            'statuses' => AidStatus::options(),
        ]);
    }

    public function confirm(Request $request, AidHandoff $handoff, ConfirmAidHandoff $confirmAidHandoff): RedirectResponse
    {
        Gate::authorize('confirm', $handoff);

        $confirmAidHandoff($request->user(), $handoff);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Serahan bantuan telah disahkan.']);

        return back();
    }

    public function destroy(Request $request, AidHandoff $handoff, RemoveAidHandoff $removeAidHandoff): RedirectResponse
    {
        Gate::authorize('delete', $handoff);

        $removeAidHandoff($request->user(), $handoff);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Serahan bantuan telah dibuang.']);

        return back();
    }
}
