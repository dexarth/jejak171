<?php

namespace App\Models;

use Database\Factories\PollingDistrictFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A polling district (Daerah Mengundi, PDM), code format 171/<DUN>/<seq>. Shared by both workspaces.
 *
 * @property int $id
 * @property int $dun_id
 * @property string $code
 * @property string $name
 */
#[Fillable(['dun_id', 'code', 'name'])]
class PollingDistrict extends Model
{
    /** @use HasFactory<PollingDistrictFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Dun, $this>
     */
    public function dun(): BelongsTo
    {
        return $this->belongsTo(Dun::class);
    }
}
