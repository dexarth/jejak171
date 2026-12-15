<?php

namespace App\Http\Controllers\Aid;

use App\Http\Controllers\Controller;
use App\Models\AidType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Jenis Bantuan: the aid types of the workspace (Pentadbir only). A type is switched off, never deleted,
 * so handoffs recorded in the past keep their meaning.
 */
class AidTypeController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('viewAny', AidType::class);

        return Inertia::render('aid-types/index', [
            'aid_types' => array_values(AidType::query()->withCount('handoffs')->orderByDesc('is_active')->orderBy('name')->get()
                ->map(fn (AidType $type) => [
                    'id' => $type->id,
                    'name' => $type->name,
                    'is_active' => $type->is_active,
                    'handoffs' => $type->handoffs_count,
                ])->all()),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', AidType::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('aid_types', 'name')->where('workspace_id', $request->user()->currentWorkspaceId())],
        ]);

        AidType::create($validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Jenis bantuan telah ditambah.']);

        return to_route('aid-types.index');
    }

    public function update(Request $request, AidType $aidType): RedirectResponse
    {
        Gate::authorize('update', $aidType);

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:100', Rule::unique('aid_types', 'name')->where('workspace_id', $aidType->workspace_id)->ignore($aidType->id)],
            'is_active' => ['sometimes', 'required', 'boolean'],
        ]);

        $aidType->update($validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Jenis bantuan telah dikemas kini.']);

        return to_route('aid-types.index');
    }
}
