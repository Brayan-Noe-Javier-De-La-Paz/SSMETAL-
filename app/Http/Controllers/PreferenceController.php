<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PreferenceController extends Controller
{
    public function toggleFloorMode(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'modo_piso' => 'required|boolean',
        ]);

        $request->user()
            ->forceFill(['modo_piso' => (bool) $validated['modo_piso']])
            ->save();

        return response()->json([
            'modo_piso' => (bool) $request->user()->modo_piso,
        ]);
    }
}
