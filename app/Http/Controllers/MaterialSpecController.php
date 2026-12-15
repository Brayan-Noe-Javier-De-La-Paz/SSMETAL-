<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\MaterialSpecification;
use App\Services\Catalogs\MaterialSpecService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MaterialSpecController extends Controller
{
    public function importMarkdown(Request $request, MaterialSpecService $service): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && ($user->canManage() || $user->canValidateEngineering() || $user->isMaster()), 403);

        $data = $request->validate([
            'archivo_ficha' => ['required', 'file', 'max:2048'],
            'material_id' => ['nullable', 'integer', 'exists:materiales,id'],
            'motivo_cambio' => ['nullable', 'string', 'max:500'],
        ], [
            'archivo_ficha.required' => 'Selecciona un archivo de especificación técnica (.md).',
            'archivo_ficha.max' => 'El archivo de ficha técnica no debe superar 2 MB.',
        ]);

        $file = $request->file('archivo_ficha');
        $ext = strtolower((string) (pathinfo($file->getClientOriginalName(), PATHINFO_EXTENSION) ?: $file->getClientOriginalExtension()));
        if (! in_array($ext, ['md', 'txt'], true)) {
            return back()->withErrors(['archivo_ficha' => 'Sube una ficha técnica en formato Markdown (.md).']);
        }

        $markdown = (string) file_get_contents($file->getRealPath() ?: $file->pathname());
        if (trim($markdown) === '') {
            return back()->withErrors(['archivo_ficha' => 'El archivo de especificación técnica está vacío.']);
        }

        $target = ! empty($data['material_id']) ? Material::query()->find((int) $data['material_id']) : null;
        $fallbackName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);

        $result = $service->importFromMarkdown(
            $markdown,
            $user,
            $target,
            $fallbackName,
            $data['motivo_cambio'] ?? null,
            false,
        );

        $statusMsg = $result['spec']->estado === 'autorizada'
            ? "Ficha técnica v{$result['spec']->numero_version} de {$result['material']->nombre} cargada y autorizada."
            : "Ficha técnica v{$result['spec']->numero_version} de {$result['material']->nombre} cargada. Pendiente de autorización por Master (Ing. Juan).";

        return redirect()->route('catalogs.index', 'materiales')->with('success', $statusMsg);
    }

    public function authorizeSpec(Request $request, MaterialSpecification $specification, MaterialSpecService $service): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->isMaster(), 403);

        $data = $request->validate([
            'motivo_cambio' => ['nullable', 'string', 'max:500'],
        ]);

        $authorized = $service->authorizeVersion($specification->id, $user, $data['motivo_cambio'] ?? null);
        $materialName = $authorized->material?->nombre ?? 'Material';

        return redirect()
            ->route('catalogs.index', 'materiales')
            ->with('success', "Versión v{$authorized->numero_version} de {$materialName} autorizada como vigente.");
    }
}

