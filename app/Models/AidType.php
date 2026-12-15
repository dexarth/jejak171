<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Database\Factories\AidTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A kind of aid a workspace hands out. Switched off with is_active, never deleted.
 *
 * @property int $id
 * @property int $workspace_id
 * @property string $name
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'is_active'])]
class AidType extends Model
{
    /** @use HasFactory<AidTypeFactory> */
    use BelongsToWorkspace, HasFactory;

    /**
     * @param  Builder<AidType>  $query
     * @return Builder<AidType>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @return HasMany<AidHandoff, $this>
     */
    public function handoffs(): HasMany
    {
        return $this->hasMany(AidHandoff::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
