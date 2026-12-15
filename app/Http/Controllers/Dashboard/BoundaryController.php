<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * The P.171 boundary shapes for the dashboard map: public geography, committed under database/data.
 * Served only to people who may see the dashboard. The files carry a code per shape and nothing else.
 */
class BoundaryController extends Controller
{
    public function __invoke(Request $request, string $layer): BinaryFileResponse
    {
        abort_unless($request->user()->currentRole()?->canViewDashboard() === true, 403);

        return response()->file(database_path("data/p171_$layer.geojson"), [
            'Content-Type' => 'application/geo+json',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }
}
