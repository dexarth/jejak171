<?php

namespace App\Models;

use App\Enums\Bangsa;
use App\Enums\ReviewStatus;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\Concerns\HasEncryptedIc;
use Database\Factories\TemporaryParticipantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Someone who attended a program but is not on the P.171 roll. Belongs to one workspace. They can attend
 * and receive aid like anyone else: being on the roll never decides aid.
 *
 * The IC is handled by HasEncryptedIc, exactly as on the roll: assign `ic`, look up with findByIc(),
 * show with maskedIc(). Both stored columns are hidden from arrays and JSON.
 *
 * @property int $id
 * @property int $workspace_id
 * @property string $name
 * @property Bangsa $bangsa
 * @property ReviewStatus $review_status
 * @property int|null $linked_voter_id
 * @property int|null $reviewed_by
 * @property Carbon|null $reviewed_at
 * @property int $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['ic', 'name', 'bangsa', 'review_status', 'linked_voter_id', 'reviewed_by', 'reviewed_at', 'created_by'])]
#[Hidden(['ic_encrypted', 'ic_hash'])]
class TemporaryParticipant extends Model
{
    /** @use HasFactory<TemporaryParticipantFactory> */
    use BelongsToWorkspace, HasEncryptedIc, HasFactory;

    /**
     * @return BelongsTo<Voter, $this>
     */
    public function linkedVoter(): BelongsTo
    {
        return $this->belongsTo(Voter::class, 'linked_voter_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * @return HasMany<Attendance, $this>
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ic_encrypted' => 'encrypted',
            'bangsa' => Bangsa::class,
            'review_status' => ReviewStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }
}
