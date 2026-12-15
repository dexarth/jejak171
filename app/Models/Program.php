<?php

namespace App\Models;

use App\Enums\ActivityType;
use App\Enums\ProgramStatus;
use App\Models\Concerns\BelongsToWorkspace;
use Database\Factories\ProgramFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A community program run by one workspace. Status is set only by ChangeProgramStatus, never from a request.
 *
 * @property int $id
 * @property int $workspace_id
 * @property string $name
 * @property Carbon $held_on
 * @property string $starts_at H:i:s
 * @property string $ends_at H:i:s
 * @property string $location
 * @property int|null $polling_district_id
 * @property ActivityType $activity_type
 * @property ProgramStatus $status
 * @property int $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'held_on', 'starts_at', 'ends_at', 'location', 'polling_district_id', 'activity_type', 'status', 'created_by'])]
class Program extends Model
{
    /** @use HasFactory<ProgramFactory> */
    use BelongsToWorkspace, HasFactory;

    /**
     * @return BelongsTo<PollingDistrict, $this>
     */
    public function pollingDistrict(): BelongsTo
    {
        return $this->belongsTo(PollingDistrict::class);
    }

    /**
     * @return HasMany<Counter, $this>
     */
    public function counters(): HasMany
    {
        return $this->hasMany(Counter::class);
    }

    /**
     * @return HasMany<Attendance, $this>
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'held_on' => 'date',
            'activity_type' => ActivityType::class,
            'status' => ProgramStatus::class,
        ];
    }
}
