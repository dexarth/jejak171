<?php

namespace App\Models;

use Database\Factories\DunFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A state seat (DUN) of P.171, for example N.17 Darau. Shared by both workspaces.
 *
 * @property int $id
 * @property string $code
 * @property string $name
 * @property string $map_color
 */
#[Fillable(['code', 'name', 'map_color'])]
class Dun extends Model
{
    /** @use HasFactory<DunFactory> */
    use HasFactory;

    /**
     * @return HasMany<PollingDistrict, $this>
     */
    public function pollingDistricts(): HasMany
    {
        return $this->hasMany(PollingDistrict::class);
    }
}
