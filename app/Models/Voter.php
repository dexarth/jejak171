<?php

namespace App\Models;

use App\Enums\Gender;
use App\Models\Concerns\HasEncryptedIc;
use Database\Factories\VoterFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A row of the SPR electoral roll. Shared by both workspaces and read-only: nothing in the app edits
 * it, and only the roll import writes it. A workspace's edits go to its own profile overlay.
 *
 * The IC number is never stored in plain text. Assign it with `ic` (any format, dashes allowed), which
 * fills ic_encrypted (encrypted cast) and ic_hash (keyed HMAC). Both are hidden from arrays and JSON.
 * Look people up with findByIc(), and show them with maskedIc(). Age is computed, never stored.
 *
 * @property int $id
 * @property int $polling_district_id
 * @property string $ic_encrypted
 * @property string $ic_hash
 * @property string $name
 * @property Gender|null $gender
 * @property string|null $address
 * @property string|null $spr_race
 * @property int|null $last_import_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['polling_district_id', 'ic', 'name', 'gender', 'address', 'spr_race', 'last_import_id'])]
#[Hidden(['ic_encrypted', 'ic_hash'])]
class Voter extends Model
{
    /** @use HasFactory<VoterFactory> */
    use HasEncryptedIc, HasFactory;

    /**
     * @param  Builder<Voter>  $query
     * @return Builder<Voter>
     */
    public function scopeInPollingDistrict(Builder $query, PollingDistrict|int $district): Builder
    {
        return $query->where('polling_district_id', $district instanceof PollingDistrict ? $district->id : $district);
    }

    /**
     * @return BelongsTo<PollingDistrict, $this>
     */
    public function pollingDistrict(): BelongsTo
    {
        return $this->belongsTo(PollingDistrict::class);
    }

    /**
     * @return BelongsTo<RollImport, $this>
     */
    public function lastImport(): BelongsTo
    {
        return $this->belongsTo(RollImport::class, 'last_import_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ic_encrypted' => 'encrypted',
            'gender' => Gender::class,
        ];
    }
}
