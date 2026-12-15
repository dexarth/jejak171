<?php

namespace App\Http\Controllers\CheckIn;

use App\Actions\Aid\RecordAidHandoff;
use App\Actions\CheckIn\RecordAttendance;
use App\Actions\CheckIn\RegisterTemporaryParticipant;
use App\Actions\CheckIn\SyncOfflineEntry;
use App\Enums\Bangsa;
use App\Enums\ProgramStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\CheckIn\LookupRequest;
use App\Http\Requests\CheckIn\RecordAidRequest;
use App\Http\Requests\CheckIn\RecordAttendanceRequest;
use App\Http\Requests\CheckIn\RegisterTemporaryParticipantRequest;
use App\Http\Requests\CheckIn\SyncOfflineRequest;
use App\Models\AidHandoff;
use App\Models\AidType;
use App\Models\Attendance;
use App\Models\Counter;
use App\Models\Program;
use App\Models\TemporaryParticipant;
use App\Models\Voter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pendaftaran Peserta: the counter. Staff type an IC, confirm who it is, then record attendance.
 *
 * The three actions that take an IC answer in JSON and never redirect, so the IC lives only in the request
 * body: not in a URL, not in the session, not in the browser's history. The browser keeps it in memory for
 * the few seconds between "Semak rekod" and "Rekod kehadiran" and sends it again, so attendance cannot be
 * recorded for someone the staff did not look up. Voter ids are never handed to the counter.
 */
class CheckInController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('checkInAny', Program::class);

        $programs = Program::query()
            ->where('status', ProgramStatus::RegistrationOpen)
            ->withCount('counters')
            ->orderBy('held_on')
            ->orderBy('starts_at')
            ->get();

        return Inertia::render('checkin/index', [
            'programs' => array_values($programs->map(fn (Program $program) => [
                ...$this->summary($program),
                'counters' => $program->counters_count,
            ])->all()),
        ]);
    }

    public function show(Request $request, Program $program): Response
    {
        Gate::authorize('checkIn', $program);

        $recent = Attendance::query()
            ->where('program_id', $program->id)
            ->where('recorded_by', $request->user()->id)
            ->with(['voter', 'temporaryParticipant', 'counter'])
            ->latest('recorded_at')
            ->latest('id')
            ->limit(5)
            ->get();

        return Inertia::render('checkin/show', [
            'program' => $this->summary($program),
            'counters' => array_values(Counter::where('program_id', $program->id)->orderBy('name')->get()
                ->map(fn (Counter $counter) => ['id' => $counter->id, 'name' => $counter->name])->all()),
            'bangsa_options' => Bangsa::options(),
            // Aid is handed out at some programs only, and only for aid types that are switched on.
            'aid' => [
                'enabled' => $program->activity_type->includesAid() && $request->user()->can('create', AidHandoff::class),
                'types' => array_values(AidType::active()->orderBy('name')->get()
                    ->map(fn (AidType $type) => ['id' => $type->id, 'name' => $type->name])->all()),
            ],
            'attendance_count' => $program->attendances()->count(),
            'recent' => array_values($recent->map(function (Attendance $attendance) {
                $subject = $attendance->voter ?? $attendance->temporaryParticipant;

                return [
                    'id' => $attendance->id,
                    'name' => $subject?->name,
                    'masked_ic' => $subject?->maskedIc(),
                    'kind' => $attendance->voter_id !== null ? 'voter' : 'temporary',
                    'counter' => $attendance->counter->name,
                    'recorded_at' => $attendance->recorded_at->toIso8601String(),
                ];
            })->all()),
        ]);
    }

    /**
     * "Semak rekod": who is this IC? Reveals only what staff need to confirm the person in front of them.
     */
    public function lookup(LookupRequest $request, Program $program): JsonResponse
    {
        $ic = $request->ic();

        $voter = Voter::findByIcNumber($ic);

        if ($voter !== null) {
            $voter->load('pollingDistrict.dun');

            return response()->json([
                'status' => 'voter',
                'name' => $voter->name,
                'masked_ic' => $ic->masked(),
                'dun' => $voter->pollingDistrict->dun->code.' '.$voter->pollingDistrict->dun->name,
                'polling_district' => $voter->pollingDistrict->code.' '.$voter->pollingDistrict->name,
                'already_attended' => Attendance::where('program_id', $program->id)->where('voter_id', $voter->id)->exists(),
                'aid_given' => $this->aidGiven($program, 'voter_id', $voter->id),
            ]);
        }

        $participant = TemporaryParticipant::findByIcNumber($ic);

        if ($participant !== null) {
            return response()->json([
                'status' => 'temporary',
                'name' => $participant->name,
                'masked_ic' => $ic->masked(),
                'already_attended' => Attendance::where('program_id', $program->id)->where('temporary_participant_id', $participant->id)->exists(),
                'aid_given' => $this->aidGiven($program, 'temporary_participant_id', $participant->id),
            ]);
        }

        return response()->json(['status' => 'not_found']);
    }

    /**
     * "Rekod kehadiran" for someone found by "Semak rekod".
     */
    public function attend(RecordAttendanceRequest $request, Program $program, RecordAttendance $recordAttendance): JsonResponse
    {
        $ic = $request->ic();

        $subject = Voter::findByIcNumber($ic) ?? TemporaryParticipant::findByIcNumber($ic);

        if ($subject === null) {
            throw ValidationException::withMessages(['ic' => 'Tiada rekod untuk nombor IC ini. Daftar sebagai peserta sementara.']);
        }

        $counter = $this->counterOf($request, $program);

        $attendance = $recordAttendance($request->user(), $program, $counter, $subject, Bangsa::from($request->validated('bangsa')));

        return $this->recorded($program, $counter, $attendance, $subject->name, $ic->masked(), $subject instanceof Voter ? 'voter' : 'temporary');
    }

    /**
     * "Daftar peserta sementara": the IC is not on the roll, but the person can still attend.
     */
    public function registerTemporary(
        RegisterTemporaryParticipantRequest $request,
        Program $program,
        RegisterTemporaryParticipant $registerTemporaryParticipant,
        RecordAttendance $recordAttendance,
    ): JsonResponse {
        $ic = $request->ic();

        $counter = $this->counterOf($request, $program);

        // Both or neither: a registered person with no attendance would be flagged for review for nothing.
        [$participant, $attendance] = DB::transaction(function () use ($request, $program, $counter, $ic, $registerTemporaryParticipant, $recordAttendance) {
            $participant = $registerTemporaryParticipant(
                $request->user(),
                $ic,
                $request->validated('name'),
                Bangsa::from($request->validated('bangsa')),
            );

            return [$participant, $recordAttendance($request->user(), $program, $counter, $participant)];
        });

        return $this->recorded($program, $counter, $attendance, $participant->name, $ic->masked(), 'temporary');
    }

    /**
     * Entries typed at the counter while the device had no connection, sent in a batch once it is back. Each
     * is matched against the roll here, on the server, and gets its own outcome so the device knows what to
     * clear and what staff must look at.
     */
    public function sync(SyncOfflineRequest $request, Program $program, SyncOfflineEntry $syncOfflineEntry): JsonResponse
    {
        $results = [];

        foreach ($request->validated('entries') as $entry) {
            $results[] = ['client_id' => $entry['client_id'], ...$syncOfflineEntry($request->user(), $program, $entry)];
        }

        return response()->json([
            'results' => $results,
            'attendance_count' => Attendance::where('program_id', $program->id)->count(),
        ]);
    }

    /**
     * "Rekod serahan bantuan" for someone already recorded as present at this program. It starts Pending
     * and counts once a Pegawai or Pentadbir confirms it.
     */
    public function aid(RecordAidRequest $request, Program $program, RecordAidHandoff $recordAidHandoff): JsonResponse
    {
        $ic = $request->ic();

        $subject = Voter::findByIcNumber($ic) ?? TemporaryParticipant::findByIcNumber($ic);

        $column = $subject instanceof Voter ? 'voter_id' : 'temporary_participant_id';

        // Aid is handed to people who attended, so the counter cannot record it for anyone else.
        if ($subject === null || ! Attendance::where('program_id', $program->id)->where($column, $subject->id)->exists()) {
            throw ValidationException::withMessages(['ic' => 'Peserta ini belum direkodkan hadir di program ini.']);
        }

        $type = AidType::findOrFail($request->integer('aid_type_id'));

        $handoff = $recordAidHandoff($request->user(), $subject, $type, $request->integer('quantity'), $program);

        return response()->json([
            'status' => 'aid_recorded',
            'aid_type' => $type->name,
            'quantity' => $handoff->quantity,
            'handoff_status' => $handoff->status->label(),
            'aid_given' => $this->aidGiven($program, $column, $subject->id),
        ], 201);
    }

    /**
     * What this person has been given at this program so far, for the counter to see.
     *
     * @return list<array{aid_type: string, quantity: int, status: string}>
     */
    private function aidGiven(Program $program, string $column, int $subjectId): array
    {
        return array_values(AidHandoff::where('program_id', $program->id)->where($column, $subjectId)->with('aidType')->get()
            ->map(fn (AidHandoff $handoff) => [
                'aid_type' => $handoff->aidType->name,
                'quantity' => $handoff->quantity,
                'status' => $handoff->status->label(),
            ])->all());
    }

    /**
     * The counter named in the request. Validation already proved it belongs to this program.
     */
    private function counterOf(RecordAttendanceRequest|RegisterTemporaryParticipantRequest $request, Program $program): Counter
    {
        return Counter::where('program_id', $program->id)->whereKey($request->integer('counter_id'))->firstOrFail();
    }

    private function recorded(Program $program, Counter $counter, Attendance $attendance, string $name, string $maskedIc, string $kind): JsonResponse
    {
        return response()->json([
            'status' => 'recorded',
            'kind' => $kind,
            'name' => $name,
            'masked_ic' => $maskedIc,
            'counter' => $counter->name,
            'recorded_at' => $attendance->recorded_at->toIso8601String(),
            'attendance_count' => $program->attendances()->count(),
        ], 201);
    }

    /**
     * @return array{id: int, name: string, held_on: string, starts_at: string, ends_at: string, location: string}
     */
    private function summary(Program $program): array
    {
        return [
            'id' => $program->id,
            'name' => $program->name,
            'held_on' => $program->held_on->toDateString(),
            'starts_at' => substr($program->starts_at, 0, 5),
            'ends_at' => substr($program->ends_at, 0, 5),
            'location' => $program->location,
        ];
    }
}
