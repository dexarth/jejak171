<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Database\Factories\AttendanceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * One person's attendance at one program, recorded at a counter. The rules every attendance must meet
 * are enforced here, so no code path can skip them:
 *  - exactly one subject: a voter on the roll, or a temporary participant
 *  - the privacy notice was confirmed, while PRIVACY_NOTICE_REQUIRED is on
 *  - the program has registration open
 *
 * @property int $id
 * @property int $workspace_id
 * @property int $program_id
 * @property int $counter_id
 * @property int|null $voter_id
 * @property int|null $temporary_participant_id
 * @property Carbon|null $privacy_notice_confirmed_at null when PRIVACY_NOTICE_REQUIRED was off at the time (when on, a save without it is refused)
 * @property int $recorded_by
 * @property Carbon $recorded_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['program_id', 'counter_id', 'voter_id', 'temporary_participant_id', 'privacy_notice_confirmed_at', 'recorded_by', 'recorded_at'])]
class Attendance extends Model
{
    /** @use HasFactory<AttendanceFactory> */
    use BelongsToWorkspace, HasFactory;

    protected static function booted(): void
    {
        static::saving(function (Attendance $attendance): void {
            if (($attendance->voter_id === null) === ($attendance->temporary_participant_id === null)) {
                throw new LogicException('Kehadiran mesti untuk tepat satu peserta: pengundi atau peserta sementara.');
            }

            if (config('jejak.privacy_notice_required') && $attendance->privacy_notice_confirmed_at === null) {
                throw new LogicException('Kehadiran tidak boleh direkod tanpa pengesahan notis privasi.');
            }
        });

        static::creating(function (Attendance $attendance): void {
            $program = Program::withoutGlobalScopes()->find($attendance->program_id);

            if ($program === null || ! $program->status->acceptsCheckIn()) {
                throw new LogicException('Kehadiran hanya boleh direkod semasa pendaftaran program dibuka.');
            }
        });
    }

    /**
     * @return BelongsTo<Program, $this>
     */
    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    /**
     * @return BelongsTo<Counter, $this>
     */
    public function counter(): BelongsTo
    {
        return $this->belongsTo(Counter::class);
    }

    /**
     * @return BelongsTo<Voter, $this>
     */
    public function voter(): BelongsTo
    {
        return $this->belongsTo(Voter::class);
    }

    /**
     * @return BelongsTo<TemporaryParticipant, $this>
     */
    public function temporaryParticipant(): BelongsTo
    {
        return $this->belongsTo(TemporaryParticipant::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'privacy_notice_confirmed_at' => 'datetime',
            'recorded_at' => 'datetime',
        ];
    }
}
