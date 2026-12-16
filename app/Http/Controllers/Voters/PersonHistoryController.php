<?php

namespace App\Http\Controllers\Voters;

use App\Actions\Aid\RecordAidHandoff;
use App\Enums\AidStatus;
use App\Enums\AuditAction;
use App\Enums\ProgramStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Aid\StoreAidHandoffRequest;
use App\Models\AidHandoff;
use App\Models\AidType;
use App\Models\AuditLog;
use App\Models\Program;
use App\Models\TemporaryParticipant;
use App\Models\Voter;
use App\Support\PersonHistory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Sejarah Individu for a voter on the roll or a temporary participant: programs attended, aid received, and
 * `Rekod serahan baharu`. Pegawai and Pentadbir only. Reading a history is a profile view, so it is audited.
 */
class PersonHistoryController extends Controller
{
    public function voter(Request $request, Voter $voter): Response
    {
        Gate::authorize('view', $voter);

        $voter->load('pollingDistrict.dun');

        AuditLog::record($request->user(), AuditAction::ProfileViewed, $voter, ['section' => 'history']);

        return $this->render([
            'kind' => 'voter',
            'name' => $voter->name,
            'masked_ic' => $voter->maskedIc(),
            'detail' => $voter->pollingDistrict->dun->code.' · '.$voter->pollingDistrict->code.' '.$voter->pollingDistrict->name,
            'back_url' => route('voters.show', $voter),
            'back_label' => 'Profil Pengundi',
            'aid_url' => route('voters.aid.store', $voter),
        ], PersonHistory::for($voter), null);
    }

    public function participant(Request $request, TemporaryParticipant $participant): Response
    {
        Gate::authorize('view', $participant);

        $participant->load('reviewer');

        AuditLog::record($request->user(), AuditAction::ProfileViewed, $participant, ['section' => 'history']);

        return $this->render([
            'kind' => 'temporary',
            'name' => $participant->name,
            'masked_ic' => $participant->maskedIc(),
            'detail' => 'Peserta sementara · tiada dalam daftar pemilih P.171',
            'back_url' => route('participants.index'),
            'back_label' => 'Senarai peserta sementara',
            'aid_url' => route('participants.aid.store', $participant),
        ], PersonHistory::for($participant), [
            'status' => ['value' => $participant->review_status->value, 'label' => $participant->review_status->label()],
            'reviewed_by' => $participant->reviewer?->name,
            'reviewed_at' => $participant->reviewed_at?->toIso8601String(),
            'can_review' => $request->user()->can('review', $participant),
            'url' => route('participants.review', $participant),
        ]);
    }

    public function storeVoterAid(StoreAidHandoffRequest $request, Voter $voter, RecordAidHandoff $recordAidHandoff): RedirectResponse
    {
        Gate::authorize('view', $voter);
        Gate::authorize('create', AidHandoff::class);

        $this->record($request, $voter, $recordAidHandoff);

        return to_route('voters.history', $voter);
    }

    public function storeParticipantAid(StoreAidHandoffRequest $request, TemporaryParticipant $participant, RecordAidHandoff $recordAidHandoff): RedirectResponse
    {
        Gate::authorize('view', $participant);
        Gate::authorize('create', AidHandoff::class);

        $this->record($request, $participant, $recordAidHandoff);

        return to_route('participants.history', $participant);
    }

    private function record(StoreAidHandoffRequest $request, Voter|TemporaryParticipant $subject, RecordAidHandoff $recordAidHandoff): void
    {
        $programId = $request->validated('program_id');

        $recordAidHandoff(
            $request->user(),
            $subject,
            AidType::findOrFail($request->integer('aid_type_id')),
            $request->integer('quantity'),
            $programId === null ? null : Program::findOrFail((int) $programId),
            $request->validated('notes'),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => AidStatus::confirmationRequired()
            ? 'Serahan bantuan direkodkan. Ia dikira selepas disahkan.'
            : 'Serahan bantuan direkodkan.']);
    }

    /**
     * @param  array<string, mixed>  $person
     * @param  array{kpis: array<string, mixed>, rows: list<array<string, mixed>>}  $history
     * @param  array<string, mixed>|null  $review
     */
    private function render(array $person, array $history, ?array $review): Response
    {
        return Inertia::render('history/show', [
            'person' => $person,
            'kpis' => $history['kpis'],
            'rows' => $history['rows'],
            'review' => $review,
            'aid_types' => array_values(AidType::active()->orderBy('name')->get()
                ->map(fn (AidType $type) => ['id' => $type->id, 'name' => $type->name])->all()),
            // Where aid can be recorded against a program: it hands out aid, and registration is or was open.
            'programs' => array_values(Program::query()
                ->whereIn('status', [ProgramStatus::RegistrationOpen, ProgramStatus::Completed])
                ->orderByDesc('held_on')
                ->get()
                ->filter(fn (Program $program) => $program->activity_type->includesAid())
                ->map(fn (Program $program) => ['id' => $program->id, 'name' => $program->name, 'held_on' => $program->held_on->toDateString()])
                ->all()),
        ]);
    }
}
