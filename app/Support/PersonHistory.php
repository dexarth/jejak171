<?php

namespace App\Support;

use App\Enums\AidStatus;
use App\Models\AidHandoff;
use App\Models\Attendance;
use App\Models\TemporaryParticipant;
use App\Models\Voter;

/**
 * Sejarah Individu: everything one workspace knows about one person's programs and aid, for a voter on the
 * roll or a temporary participant alike. Reads only the signed-in user's active workspace, because the
 * attendance and aid models are workspace-scoped. Contains no IC and nothing but names, dates and counts.
 */
final class PersonHistory
{
    /**
     * Only aid that a Pegawai or Pentadbir confirmed counts as received. Pending aid is shown, but apart.
     *
     * @return array{
     *     kpis: array{programs_attended: int, aid_received: int, aid_pending: int, latest_attendance: ?string},
     *     rows: list<array<string, mixed>>
     * }
     */
    public static function for(Voter|TemporaryParticipant $subject): array
    {
        $column = $subject instanceof Voter ? 'voter_id' : 'temporary_participant_id';

        $attendances = Attendance::where($column, $subject->id)->with(['program', 'counter'])->get();
        $handoffs = AidHandoff::where($column, $subject->id)->with(['aidType', 'program', 'recorder', 'confirmer'])->get();

        $rows = [];

        foreach ($attendances as $attendance) {
            $rows[] = [
                'key' => 'attendance-'.$attendance->id,
                'date' => $attendance->program->held_on->toDateString(),
                'sort' => $attendance->recorded_at->getTimestamp(),
                'program' => ['id' => $attendance->program->id, 'name' => $attendance->program->name],
                'attendance' => [
                    'counter' => $attendance->counter->name,
                    'recorded_at' => $attendance->recorded_at->toIso8601String(),
                ],
                'aid' => self::aid($handoffs->where('attendance_id', $attendance->id)),
            ];
        }

        // Aid recorded later, with no attendance behind it. It may still name a program.
        foreach ($handoffs->whereNull('attendance_id')->groupBy(fn (AidHandoff $handoff) => $handoff->program_id ?? 'none-'.$handoff->id) as $key => $group) {
            $first = $group->first();

            $rows[] = [
                'key' => 'aid-'.$key,
                'date' => ($first->program !== null ? $first->program->held_on : $first->created_at)?->toDateString() ?? now()->toDateString(),
                'sort' => $first->created_at?->getTimestamp() ?? 0,
                'program' => $first->program === null ? null : ['id' => $first->program->id, 'name' => $first->program->name],
                'attendance' => null,
                'aid' => self::aid($group),
            ];
        }

        usort($rows, fn (array $a, array $b) => [$b['date'], $b['sort']] <=> [$a['date'], $a['sort']]);

        $latest = $attendances->sortByDesc('recorded_at')->first();

        return [
            'kpis' => [
                'programs_attended' => $attendances->count(),
                'aid_received' => $handoffs->where('status', AidStatus::Confirmed)->count(),
                'aid_pending' => $handoffs->where('status', AidStatus::Pending)->count(),
                'latest_attendance' => $latest?->recorded_at->toIso8601String(),
            ],
            'rows' => array_map(function (array $row) {
                unset($row['sort']);

                return $row;
            }, $rows),
        ];
    }

    /**
     * @param  iterable<AidHandoff>  $handoffs
     * @return list<array<string, mixed>>
     */
    private static function aid(iterable $handoffs): array
    {
        $out = [];

        foreach ($handoffs as $handoff) {
            $out[] = [
                'id' => $handoff->id,
                'aid_type' => $handoff->aidType->name,
                'quantity' => $handoff->quantity,
                'status' => ['value' => $handoff->status->value, 'label' => $handoff->status->label()],
                'recorded_by' => $handoff->recorder->name,
                'confirmed_by' => $handoff->confirmer?->name,
                'confirmed_at' => $handoff->confirmed_at?->toIso8601String(),
            ];
        }

        return $out;
    }
}
