<?php

namespace App\Http\Controllers;

use App\Services\ProgramLocationGeocoder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProgramLocationSearchController extends Controller
{
    public function __invoke(Request $request, ProgramLocationGeocoder $geocoder): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:3', 'max:200'],
        ]);

        return response()->json($geocoder->search($validated['q']));
    }
}
