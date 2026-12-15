<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $uuid
 * @property int $material_id
 * @property int $numero_version
 * @property string $codigo_documento
 * @property string $version_documento
 * @property string|null $fecha_revision
 * @property string|null $grupo
 * @property string|null $norma
 * @property string|null $grado
 * @property array<string, array{nombre: string, min: string|null, max: string|null, optimo: string|null, residual: bool}>|null $composicion_quimica
 * @property array<string, array{nombre: string, min: string|null, max: string|null}>|null $propiedades_mecanicas
 * @property string|null $tratamiento_termico
 * @property string|null $soldadura
 * @property string|null $pruebas_ndt
 * @property string|null $identificacion
 * @property string $estado
 * @property string|null $motivo_cambio
 * @property int|null $creado_por
 * @property int|null $autorizado_por
 * @property DateTimeInterface|null $autorizado_en
 * @property-read Material|null $material
 * @property-read User|null $creator
 * @property-read User|null $authorizer
 */
class MaterialSpecification extends Model
{
    use HasUuid;

    public const CREATED_AT = 'creado_en';

    public const UPDATED_AT = 'actualizado_en';

    protected $table = 'especificaciones_material';

    protected $guarded = ['id'];

    /** @return BelongsTo<Material, $this> */
    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class, 'material_id');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creado_por');
    }

    /** @return BelongsTo<User, $this> */
    public function authorizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'autorizado_por');
    }

    protected function casts(): array
    {
        return [
            'numero_version' => 'integer',
            'composicion_quimica' => 'array',
            'propiedades_mecanicas' => 'array',
            'autorizado_en' => 'datetime',
        ];
    }
}

