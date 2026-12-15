<?php

namespace App\Models;

use App\Enums\AidStatus;
use App\Models\Concerns\BelongsToWorkspace;
use Database\Factories\AidHandoffFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Aid handed to one person. The rules every handoff must meet are enforced here, so no code path can skip them:
 *  - exactly one subject: a voter on the roll, or a temporary participant (voter status never decides aid)
 *  - Pending has no confirmation. Confirmed always names who confirmed it and when
 *  - a Confirmed handoff is never changed. It is not deleted either, unless aid confirmation is off: then a
 *    Pegawai or Pentadbir may remove one made by mistake (RemoveAidHandoff, audited)
 *
 * @property int $id
 * @property int $workspace_id
 * @property int|null $attendance_id
 * @property int|null $program_id
 * @property int|null $voter_id
 * @property int|null $temporary_participant_id
 * @property int $aid_type_id
 * @property int $quantity
 * @property AidStatus $status
 * @property int $recorded_by
 * @property int|null $confirmed_by
 * @property Carbon|null $confirmed_at
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['attendance_id', 'program_id', 'voter_id', 'temporary_participant_id', 'aid_type_id', 'quantity', 'status', 'recorded_by', 'confirmed_by', 'confirmed_at', 'notes'])]
class AidHandoff extends Model
{
    /** @use HasFactory<AidHandoffFactory> */
    use BelongsToWorkspace, HasFactory;

    protected static function booted(): void
    {
        static::saving(function (AidHandoff $handoff): void {
            if (($handoff->voter_id === null) === ($handoff->temporary_participant_id === null)) {
                throw new LogicException('Serahan bantuan mesti untuk tepat satu penerima: pengundi atau peserta sementara.');
            }

            if ($handoff->quantity < 1) {
                throw new LogicException('Kuantiti bantuan mesti sekurang-kurangnya 1.');
            }

            $confirmed = $handoff->status === AidStatus::Confirmed;
            $named = $handoff->confirmed_by !== null && $handoff->confirmed_at !== null;

            if ($confirmed !== $named) {
                throw new LogicException('Serahan yang disahkan mesti mempunyai pengesah dan masa pengesahan, dan serahan yang belum disahkan tidak boleh mempunyainya.');
            }
        });

        static::updating(function (AidHandoff $handoff): void {
            if ($handoff->getOriginal('status') === AidStatus::Confirmed) {
                throw new LogicException('Serahan bantuan yang telah disahkan tidak boleh diubah.');
            }
        });

        static::deleting(function (AidHandoff $handoff): void {
            if ($handoff->getOriginal('status') === AidStatus::Confirmed && AidStatus::confirmationRequired()) {
                throw new LogicException('Serahan bantuan yang telah disahkan tidak boleh dipadam.');
            }
        });
    }

    /**
     * @return BelongsTo<AidType, $this>
     */
    public function aidType(): BelongsTo
    {
        return $this->belongsTo(AidType::class);
    }

    /**
     * @return BelongsTo<Program, $this>
     */
    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    /**
     * @return BelongsTo<Attendance, $this>
     */
    public function attendance(): BelongsTo
    {
        return $this->belongsTo(Attendance::class);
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
     * @return BelongsTo<User, $this>
     */
    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => AidStatus::class,
            'confirmed_at' => 'datetime',
        ];
    }
}
