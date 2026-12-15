<?php

namespace App\Support;

use App\Enums\AidStatus;
use App\Models\AidHandoff;
use App\Models\Attendance;
use App\Models\PollingDistrict;
use App\Models\Program;
use Illuminate\Database\Eloquent\Builder;

/**
 * Dashboard Liputan: how far the active workspace's programs and aid have reached. Counts only, so nothing
 * here can carry a name or an IC. The attendance, aid and program models are workspace-scoped, so a
 * workspace can only ever count its own work.
 *
 * "Unique" means one person once, however many programs they came to. Aid counts only once a Pegawai or
 * Pentadbir has confirmed the handoff. Voters on the roll are grouped by their polling district; temporary
 * participants are not on the roll, so they have no district and are reported on their own line.
 */
final class CoverageStats
{
    /**
     * @param  ?string  $from  YYYY-MM-DD, the first program date to include
     * @param  ?string  $to  YYYY-MM-DD, the last program date to include
     */
    public function __construct(
        private readonly ?int $programId = null,
        private readonly ?string $from = null,
        private readonly ?string $to = null,
    ) {}

    /**
     * @return array{
     *     voters_reached: int, temporary_reached: int, attendances: int,
     *     aid_recipients: int, aid_recipients_voters: int, aid_recipients_temporary: int,
     *     aid_deliveries: int, aid_quantity: int
     * }
     */
    public function kpis(): array
    {
        $votersReached = $this->attendances()->whereNotNull('attendances.voter_id')->distinct()->count('attendances.voter_id');
        $temporaryReached = $this->attendances()->whereNotNull('attendances.temporary_participant_id')->distinct()->count('attendances.temporary_participant_id');

        $recipientVoters = $this->handoffs()->whereNotNull('aid_handoffs.voter_id')->distinct()->count('aid_handoffs.voter_id');
        $recipientTemporary = $this->handoffs()->whereNotNull('aid_handoffs.temporary_participant_id')->distinct()->count('aid_handoffs.temporary_participant_id');

        return [
            'voters_reached' => $votersReached,
            'temporary_reached' => $temporaryReached,
            'attendances' => $this->attendances()->count(),
            'aid_recipients' => $recipientVoters + $recipientTemporary,
            'aid_recipients_voters' => $recipientVoters,
            'aid_recipients_temporary' => $recipientTemporary,
            'aid_deliveries' => $this->handoffs()->count(),
            'aid_quantity' => (int) $this->handoffs()->sum('aid_handoffs.quantity'),
        ];
    }

    /**
     * All 26 districts, including those nobody has reached yet, in code order.
     *
     * @return list<array{code: string, name: string, dun_code: string, dun_name: string, color: string, reached: int, aid_recipients: int}>
     */
    public function districts(): array
    {
        $reached = $this->attendances()
            ->join('voters', 'voters.id', '=', 'attendances.voter_id')
            ->selectRaw('voters.polling_district_id as district_id, count(distinct attendances.voter_id) as total')
            ->groupBy('voters.polling_district_id')
            ->pluck('total', 'district_id');

        $recipients = $this->handoffs()
            ->join('voters', 'voters.id', '=', 'aid_handoffs.voter_id')
            ->selectRaw('voters.polling_district_id as district_id, count(distinct aid_handoffs.voter_id) as total')
            ->groupBy('voters.polling_district_id')
            ->pluck('total', 'district_id');

        $rows = [];

        foreach (PollingDistrict::with('dun')->orderBy('code')->get() as $district) {
            $rows[] = [
                'code' => $district->code,
                'name' => $district->name,
                'dun_code' => $district->dun->code,
                'dun_name' => $district->dun->name,
                'color' => $district->dun->map_color,
                'reached' => (int) ($reached[$district->id] ?? 0),
                'aid_recipients' => (int) ($recipients[$district->id] ?? 0),
            ];
        }

        return $rows;
    }

    /**
     * The same figures added up per DUN.
     *
     * @return list<array{code: string, name: string, color: string, reached: int, aid_recipients: int}>
     */
    public function duns(): array
    {
        $rows = [];

        foreach ($this->districts() as $district) {
            $rows[$district['dun_code']] ??= [
                'code' => $district['dun_code'],
                'name' => $district['dun_name'],
                'color' => $district['color'],
                'reached' => 0,
                'aid_recipients' => 0,
            ];

            $rows[$district['dun_code']]['reached'] += $district['reached'];
            $rows[$district['dun_code']]['aid_recipients'] += $district['aid_recipients'];
        }

        ksort($rows);

        return array_values($rows);
    }

    /**
     * @return Builder<Attendance>
     */
    private function attendances(): Builder
    {
        $query = Attendance::query();

        if ($this->filtersPrograms()) {
            $query->whereIn('attendances.program_id', $this->programIds());
        }

        return $query;
    }

    /**
     * Confirmed handoffs only. When a date range is set, aid tied to a program follows that program's date,
     * and aid recorded with no program follows the day it was confirmed.
     *
     * @return Builder<AidHandoff>
     */
    private function handoffs(): Builder
    {
        $query = AidHandoff::query()->where('aid_handoffs.status', AidStatus::Confirmed);

        if ($this->programId !== null) {
            return $query->whereIn('aid_handoffs.program_id', $this->programIds());
        }

        if ($this->from !== null || $this->to !== null) {
            $query->where(fn (Builder $either) => $either
                ->whereIn('aid_handoffs.program_id', $this->programIds())
                ->orWhere(fn (Builder $loose) => $loose
                    ->whereNull('aid_handoffs.program_id')
                    ->when($this->from, fn (Builder $q, string $from) => $q->whereDate('aid_handoffs.confirmed_at', '>=', $from))
                    ->when($this->to, fn (Builder $q, string $to) => $q->whereDate('aid_handoffs.confirmed_at', '<=', $to))));
        }

        return $query;
    }

    private function filtersPrograms(): bool
    {
        return $this->programId !== null || $this->from !== null || $this->to !== null;
    }

    /**
     * @return Builder<Program>
     */
    private function programIds(): Builder
    {
        return Program::query()
            ->when($this->programId, fn (Builder $q, int $id) => $q->where('programs.id', $id))
            ->when($this->from, fn (Builder $q, string $from) => $q->where('programs.held_on', '>=', $from))
            ->when($this->to, fn (Builder $q, string $to) => $q->where('programs.held_on', '<=', $to))
            ->select('programs.id');
    }
}
