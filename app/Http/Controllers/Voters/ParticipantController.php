<?php

namespace App\Http\Controllers\Voters;

use App\Actions\Voters\ReviewTemporaryParticipant;
use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Models\TemporaryParticipant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Peserta Sementara: the Officer's list of people who attended but are not on the P.171 roll,
 * and the after-event review.
 */
class ParticipantController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', TemporaryParticipant::class);

        // Waiting for review by default: that is the work to be done.
        $status = ReviewStatus::tryFrom((string) $request->query('status', ReviewStatus::Pending->value));

        $participants = TemporaryParticipant::query()
            ->withCount('attendances')
            ->when($status, fn ($query) => $query->where('review_status', $status))
            ->latest('id')
            ->simplePaginate(15)
            ->withQueryString();

        return Inertia::render('participants/index', [
            'participants' => [
                'data' => array_values($participants->getCollection()->map(fn (TemporaryParticipant $participant) => [
                    'id' => $participant->id,
                    'name' => $participant->name,
                    'masked_ic' => $participant->maskedIc(),
                    'bangsa' => $participant->bangsa->label(),
                    'status' => ['value' => $participant->review_status->value, 'label' => $participant->review_status->label()],
                    'attendances' => $participant->attendances_count,
                    'registered_at' => $participant->created_at?->toIso8601String(),
                    'history_url' => route('participants.history', $participant),
                    'review_url' => route('participants.review', $participant),
                    'can_review' => $request->user()->can('review', $participant),
                ])->all()),
                'prev_page_url' => $participants->previousPageUrl(),
                'next_page_url' => $participants->nextPageUrl(),
            ],
            'filter' => $status?->value,
            'statuses' => array_map(
                fn (ReviewStatus $status) => ['value' => $status->value, 'label' => $status->label()],
                ReviewStatus::cases(),
            ),
        ]);
    }

    public function review(Request $request, TemporaryParticipant $participant, ReviewTemporaryParticipant $reviewTemporaryParticipant): RedirectResponse
    {
        Gate::authorize('review', $participant);

        $reviewTemporaryParticipant($request->user(), $participant);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Peserta disahkan bukan pengundi P.171.']);

        return back();
    }
}
