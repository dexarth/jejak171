<?php

namespace App\Http\Controllers\Programs;

use App\Actions\Programs\ChangeProgramStatus;
use App\Enums\ActivityType;
use App\Enums\ProgramStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Programs\ProgramRequest;
use App\Models\Counter;
use App\Models\PollingDistrict;
use App\Models\Program;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pengurusan Program: create a program, set its date, time and place, and move it through its stages.
 * Every query here is limited to the active workspace by the Program model's workspace scope, so a
 * program of the other workspace is simply not found.
 */
class ProgramController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Program::class);

        $status = ProgramStatus::tryFrom((string) $request->query('status'));

        $programs = Program::query()
            ->with(['pollingDistrict', 'creator'])
            ->when($status, fn ($query) => $query->where('status', $status))
            ->orderByDesc('held_on')
            ->orderByDesc('starts_at')
            ->orderByDesc('id')
            ->simplePaginate(15)
            ->withQueryString();

        return Inertia::render('programs/index', [
            'programs' => [
                'data' => $programs->getCollection()->map(fn (Program $program) => $this->present($program))->values()->all(),
                'prev_page_url' => $programs->previousPageUrl(),
                'next_page_url' => $programs->nextPageUrl(),
            ],
            'filter' => $status?->value,
            'statuses' => ProgramStatus::options(),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Program::class);

        return Inertia::render('programs/create', $this->formOptions());
    }

    public function store(ProgramRequest $request, ChangeProgramStatus $changeProgramStatus): RedirectResponse
    {
        $program = Program::create([
            ...$request->safe()->except('action'),
            'status' => ProgramStatus::Draft,
            'created_by' => $request->user()->id,
        ]);

        // Every program starts with one counter, so check-in works the moment registration opens.
        $program->counters()->create(['name' => 'Kaunter 01']);

        $opensRegistration = $request->validated('action') === 'open';

        if ($opensRegistration) {
            $changeProgramStatus($request->user(), $program, ProgramStatus::RegistrationOpen);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $opensRegistration
                ? 'Program disimpan dan pendaftaran dibuka.'
                : 'Draf program telah disimpan.',
        ]);

        return to_route('programs.show', $program);
    }

    public function show(Program $program): Response
    {
        Gate::authorize('view', $program);

        $program->load(['pollingDistrict', 'creator']);

        return Inertia::render('programs/show', [
            'program' => $this->present($program),
            'counters' => array_values($program->counters()->withCount('attendances')->orderBy('name')->get()
                ->map(fn (Counter $counter) => [
                    'id' => $counter->id,
                    'name' => $counter->name,
                    'attendances' => $counter->attendances_count,
                ])->all()),
        ]);
    }

    public function edit(Program $program): Response
    {
        Gate::authorize('update', $program);

        $program->load(['pollingDistrict', 'creator']);

        return Inertia::render('programs/edit', [
            'program' => $this->present($program),
            ...$this->formOptions(),
        ]);
    }

    public function update(ProgramRequest $request, Program $program, ChangeProgramStatus $changeProgramStatus): RedirectResponse
    {
        $opensRegistration = $program->status === ProgramStatus::Draft && $request->validated('action') === 'open';

        $program->update($request->safe()->except('action'));

        if ($opensRegistration) {
            $changeProgramStatus($request->user(), $program, ProgramStatus::RegistrationOpen);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $opensRegistration
                ? 'Program disimpan dan pendaftaran dibuka.'
                : 'Program telah dikemas kini.',
        ]);

        return to_route('programs.show', $program);
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Program $program): array
    {
        return [
            'id' => $program->id,
            'name' => $program->name,
            'held_on' => $program->held_on->toDateString(),
            'starts_at' => substr($program->starts_at, 0, 5),
            'ends_at' => substr($program->ends_at, 0, 5),
            'location' => $program->location,
            'polling_district' => $program->pollingDistrict === null ? null : [
                'id' => $program->pollingDistrict->id,
                'code' => $program->pollingDistrict->code,
                'name' => $program->pollingDistrict->name,
            ],
            'activity_type' => ['value' => $program->activity_type->value, 'label' => $program->activity_type->label()],
            'status' => ['value' => $program->status->value, 'label' => $program->status->label()],
            'created_by' => $program->creator->name,
            'can_edit' => $program->status->isEditable(),
            // After registration opens, the date and the activity type are fixed.
            'fixed_date_and_type' => $program->status !== ProgramStatus::Draft,
            'transitions' => array_map(
                fn (ProgramStatus $status) => ['value' => $status->value, 'label' => $status->label()],
                $program->status->next(),
            ),
        ];
    }

    /**
     * @return array{activity_types: list<array{value: string, label: string}>, polling_districts: list<array{id: int, label: string}>}
     */
    private function formOptions(): array
    {
        return [
            'activity_types' => ActivityType::options(),
            'polling_districts' => array_values(PollingDistrict::query()
                ->orderBy('code')
                ->get()
                ->map(fn (PollingDistrict $district) => ['id' => $district->id, 'label' => $district->code.' '.$district->name])
                ->all()),
        ];
    }
}
