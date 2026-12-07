<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $codigo
 * @property int $material_id
 * @property int $creado_por
 * @property DateTimeInterface $fecha
 * @property string $hora_inicio
 * @property string $hora_fin
 * @property string $franja
 * @property string $estado
 * @property string|float $capacidad_total_kg
 * @property string|float $peso_asignado_kg
 * @property bool $alerta_subcarga
 * @property string|null $motivo_excepcion
 * @property string|null $notas
 * @property-read Material|null $material
 * @property-read User|null $creator
 * @property-read Collection<int, Furnace> $furnaces
 * @property-read Collection<int, MeltItem> $items
 */
class Melt extends Model
{
    use HasUuid;
    public const CREATED_AT = 'creado_en';

    public const UPDATED_AT = 'actualizado_en';

    protected $table = 'fusiones';

    protected $guarded = ['id'];

    public function material()
    {
        return $this->belongsTo(Material::class, 'material_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'creado_por');
    }

    public function furnaces()
    {
        return $this->belongsToMany(Furnace::class, 'fusion_hornos', 'fusion_id', 'horno_id')
            ->withPivot('capacidad_kg');
    }

    public function items()
    {
        return $this->hasMany(MeltItem::class, 'fusion_id');
    }

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'capacidad_total_kg' => 'decimal:3',
            'peso_asignado_kg' => 'decimal:3',
            'alerta_subcarga' => 'boolean',
        ];
    }
}
