<?php

namespace App\Http\Controllers;

use App\Services\Catalogs\PostalCodeLookupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PostalCodeController extends Controller
{
    public function show(Request $request, string $codigo, PostalCodeLookupService $service): JsonResponse
    {
        abort_unless($request->user()?->activo, 403);

        return response()->json($service->lookup($codigo));
    }
}

