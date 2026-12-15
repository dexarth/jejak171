<?php

namespace App\Models;

use App\Enums\Bangsa;
use App\Models\Concerns\BelongsToWorkspace;
use Database\Factories\VoterProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One workspace's notes on one voter: a verified address, remarks and a voluntary Bangsa. The roll row
 * itself is never edited. Where an overlay value exists it is shown, otherwise the roll value is.
 *
 * @property int $id
 * @property int $workspace_id
 * @property int $voter_id
 * @property string|null $verified_address
 * @property string|null $remarks
 * @property Bangsa $bangsa
 * @property int|null $verified_by
 * @property Carbon|null $verified_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['voter_id', 'verified_address', 'remarks', 'bangsa', 'verified_by', 'verified_at'])]
class VoterProfile extends Model
{
    /** @use HasFactory<VoterProfileFactory> */
    use BelongsToWorkspace, HasFactory;

    /**
     * @return BelongsTo<Voter, $this>
     */
    public function voter(): BelongsTo
    {
        return $this->belongsTo(Voter::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'bangsa' => Bangsa::class,
            'verified_at' => 'datetime',
        ];
    }
}
