<?php

namespace App\Models;

use App\Enums\Gender;
use App\Support\IcNumber;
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
    use HasFactory;

    /**
     * Virtual attribute. Normalises the IC and fills both stored columns, so no code path can store
     * one without the other or store a plain IC.
     */
    public function setIcAttribute(string|IcNumber $ic): void
    {
        $ic = $ic instanceof IcNumber ? $ic : IcNumber::from($ic);

        $this->ic_encrypted = $ic->value();
        $this->ic_hash = $ic->hash();
    }

    /**
     * The decrypted IC. Use it to show a masked number or compute age. Never log, flash or send it on.
     */
    public function icNumber(): IcNumber
    {
        return IcNumber::from($this->ic_encrypted);
    }

    /**
     * The only form of the IC fit for display: ******-**-0042.
     */
    public function maskedIc(): string
    {
        return $this->icNumber()->masked();
    }

    /**
     * Age in whole years from the IC's birth date. Computed, never stored.
     */
    public function age(): ?int
    {
        return $this->icNumber()->age();
    }

    /**
     * Find a voter by IC number in any format. Matches on the keyed hash, never on the IC itself.
     * Returns null for input that is not a 12-digit IC.
     */
    public static function findByIc(string $raw): ?self
    {
        $ic = IcNumber::tryFrom($raw);

        return $ic === null ? null : static::query()->where('ic_hash', $ic->hash())->first();
    }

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
