<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One run of the SPR roll import command. Holds the file name and counts only, never roll data.
 *
 * @property int $id
 * @property string $file_name
 * @property string $file_sha256
 * @property int|null $imported_by
 * @property string $status
 * @property int $rows_added
 * @property int $rows_updated
 * @property Carbon|null $started_at
 * @property Carbon|null $finished_at
 */
#[Fillable(['file_name', 'file_sha256', 'imported_by', 'status', 'rows_added', 'rows_updated', 'started_at', 'finished_at'])]
class RollImport extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }
}
