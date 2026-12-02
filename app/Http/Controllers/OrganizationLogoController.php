<?php

namespace App\Http\Controllers;

use App\Services\OrganizationSettingsService;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class OrganizationLogoController extends Controller
{
    public function show(OrganizationSettingsService $settings): BinaryFileResponse
    {
        $current = $settings->current();
        $logoPath = $current['logo_path'] ?? null;

        if (! $logoPath || ! Storage::disk('public')->exists($logoPath)) {
            abort(404);
        }

        return response()->file(Storage::disk('public')->path($logoPath), [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
