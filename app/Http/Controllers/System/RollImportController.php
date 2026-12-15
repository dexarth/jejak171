<?php

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use App\Models\RollImport;
use App\Models\Voter;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Import Daftar Pemilih: the history of SPR roll imports, for the super admin. Counts and file names only,
 * never roll data.
 */
class RollImportController extends Controller
{
    private const STATUS_LABELS = [
        'running' => 'Sedang berjalan',
        'done' => 'Selesai',
        'failed' => 'Gagal',
    ];

    public function index(): Response
    {
        Gate::authorize('viewAny', RollImport::class);

        $imports = RollImport::query()->with('importer')->latest('id')->simplePaginate(15);

        return Inertia::render('roll-imports/index', [
            'voters_on_roll' => Voter::count(),
            'imports' => [
                'data' => array_values($imports->getCollection()->map(fn (RollImport $import) => [
                    'id' => $import->id,
                    'file_name' => $import->file_name,
                    'status' => ['value' => $import->status, 'label' => self::STATUS_LABELS[$import->status] ?? $import->status],
                    'rows_added' => $import->rows_added,
                    'rows_updated' => $import->rows_updated,
                    'imported_by' => $import->importer?->name,
                    'started_at' => $import->started_at?->toIso8601String(),
                    'finished_at' => $import->finished_at?->toIso8601String(),
                ])->all()),
                'prev_page_url' => $imports->previousPageUrl(),
                'next_page_url' => $imports->nextPageUrl(),
            ],
        ]);
    }
}
