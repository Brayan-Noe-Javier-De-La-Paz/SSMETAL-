<?php

namespace App\Services\Catalogs;

use App\Models\AuditLog;
use App\Models\Material;
use App\Models\MaterialSpecification;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Gestiona el alta y versionado de Especificaciones Técnicas de Materiales con autorización exclusiva de Master.
 */
class MaterialSpecService
{
    public function __construct(
        private readonly MaterialSpecParser $parser,
    ) {}

    /**
     * Importa o crea un material junto con su especificación técnica a partir de un texto Markdown.
     * Si el usuario es `master` (ej. Ing. Juan), la versión queda autorizada de inmediato;
     * de lo contrario queda `pendiente` hasta autorización de `master`.
     *
     * @return array{material: Material, spec: MaterialSpecification, created_material: bool}
     */
    public function importFromMarkdown(
        string $markdown,
        ?User $actor = null,
        ?Material $targetMaterial = null,
        ?string $fallbackName = null,
        ?string $changeReason = null,
        bool $autoAuthorizeForCli = false,
    ): array {
        if ($actor !== null) {
            abort_unless($actor->canManage() || $actor->canValidateEngineering() || $actor->isMaster(), 403);
        }

        $parsed = $this->parser->parse($markdown, $fallbackName);
        $authorizeNow = $autoAuthorizeForCli || ($actor !== null && $actor->isMaster());

        return DB::transaction(function () use ($parsed, $actor, $targetMaterial, $changeReason, $authorizeNow): array {
            $createdMaterial = false;
            $material = $targetMaterial;

            if (! $material instanceof Material) {
                $material = Material::query()
                    ->whereRaw('LOWER(nombre) = ?', [mb_strtolower($parsed['material'])])
                    ->first();

                if (! $material instanceof Material) {
                    $descParts = array_filter([
                        $parsed['grupo'] ? "Grupo: {$parsed['grupo']}" : null,
                        $parsed['norma'] ? "Norma: {$parsed['norma']}" : null,
                        $parsed['grado'] ? "Grado: {$parsed['grado']}" : null,
                    ]);

                    $material = Material::create([
                        'nombre' => $parsed['material'],
                        'tipo' => 'fundicion',
                        'familia_carga' => $parsed['familia_carga'],
                        'descripcion' => implode(' · ', $descParts) ?: null,
                    ]);
                    $createdMaterial = true;
                }
            }

            Material::query()->whereKey($material->id)->lockForUpdate()->first();

            $nextVersion = ((int) MaterialSpecification::query()
                ->where('material_id', $material->id)
                ->max('numero_version')) + 1;

            if ($authorizeNow) {
                MaterialSpecification::query()
                    ->where('material_id', $material->id)
                    ->where('estado', 'autorizada')
                    ->update(['estado' => 'obsoleta']);
            }

            $spec = MaterialSpecification::create([
                'material_id' => $material->id,
                'numero_version' => $nextVersion,
                'codigo_documento' => $parsed['codigo_documento'],
                'version_documento' => $parsed['version_documento'],
                'fecha_revision' => $parsed['fecha_revision'],
                'grupo' => $parsed['grupo'],
                'norma' => $parsed['norma'],
                'grado' => $parsed['grado'],
                'composicion_quimica' => $parsed['composicion_quimica'],
                'propiedades_mecanicas' => $parsed['propiedades_mecanicas'],
                'tratamiento_termico' => $parsed['tratamiento_termico'],
                'soldadura' => $parsed['soldadura'],
                'pruebas_ndt' => $parsed['pruebas_ndt'],
                'identificacion' => $parsed['identificacion'],
                'estado' => $authorizeNow ? 'autorizada' : 'pendiente',
                'motivo_cambio' => $changeReason ? trim($changeReason) : ($nextVersion === 1 ? 'Alta inicial desde ficha técnica' : 'Actualización de especificación técnica'),
                'creado_por' => $actor?->id,
                'autorizado_por' => $authorizeNow ? $actor?->id : null,
                'autorizado_en' => $authorizeNow ? now() : null,
            ]);

            if ($actor !== null) {
                AuditLog::create([
                    'usuario_id' => $actor->id,
                    'accion' => $authorizeNow ? 'material.especificacion_autorizada' : 'material.especificacion_propuesta',
                    'entidad' => 'especificaciones_material',
                    'entidad_id' => $spec->id,
                    'detalles' => [
                        'material' => $material->nombre,
                        'version' => $spec->numero_version,
                        'estado' => $spec->estado,
                    ],
                ]);
            }

            return [
                'material' => $material,
                'spec' => $spec,
                'created_material' => $createdMaterial,
            ];
        }, 3);
    }

    /**
     * Autoriza una versión pendiente de especificación técnica. Exclusivo para perfil `master`.
     */
    public function authorizeVersion(int $specId, User $master, ?string $note = null): MaterialSpecification
    {
        abort_unless($master->isMaster(), 403);

        return DB::transaction(function () use ($specId, $master, $note): MaterialSpecification {
            /** @var MaterialSpecification $spec */
            $spec = MaterialSpecification::query()->lockForUpdate()->findOrFail($specId);

            if ($spec->estado === 'autorizada') {
                throw ValidationException::withMessages([
                    'especificacion' => 'Esta versión de especificación ya se encuentra autorizada.',
                ]);
            }

            MaterialSpecification::query()
                ->where('material_id', $spec->material_id)
                ->where('id', '!=', $spec->id)
                ->where('estado', 'autorizada')
                ->update(['estado' => 'obsoleta']);

            $updates = [
                'estado' => 'autorizada',
                'autorizado_por' => $master->id,
                'autorizado_en' => now(),
            ];
            if ($note !== null && trim($note) !== '') {
                $updates['motivo_cambio'] = trim($note);
            }
            $spec->update($updates);

            AuditLog::create([
                'usuario_id' => $master->id,
                'accion' => 'material.especificacion_autorizada',
                'entidad' => 'especificaciones_material',
                'entidad_id' => $spec->id,
                'detalles' => [
                    'material_id' => $spec->material_id,
                    'version' => $spec->numero_version,
                    'motivo' => $spec->motivo_cambio,
                ],
            ]);

            return $spec->refresh();
        }, 3);
    }
}
