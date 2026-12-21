<?php

namespace App\Http\Controllers;

use App\Services\ProgramLocationGeocoder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProgramLocationReverseController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request, ProgramLocationGeocoder $geocoder): JsonResponse
    {
        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        return response()->json($geocoder->reverse(
            (float) $validated['latitude'],
            (float) $validated['longitude'],
        ));
    }
}
