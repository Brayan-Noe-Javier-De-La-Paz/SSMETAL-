<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * Solicitud de Acción Correctiva (CAR / SCAR) generada cuando Calidad rechaza un modelo.
 *
 * @property int $id
 * @property string $codigo
 * @property int $pedido_id
 * @property int $numero_ciclo
 * @property string $tipo
 * @property string $categoria_origen
 * @property string|null $proveedor_externo
 * @property string $origen
 * @property string $estado
 * @property string $motivo
 * @property string|null $accion_requerida
 * @property string|null $solucion_aplicada
 * @property int $creado_por
 * @property int|null $atendido_por
 * @property int|null $cerrado_por
 * @property DateTimeInterface|null $atendido_en
 * @property DateTimeInterface|null $cerrado_en
 * @property DateTimeInterface|null $creado_en
 * @property DateTimeInterface|null $actualizado_en
 * @property-read Order|null $order
 * @property-read User|null $creator
 * @property-read User|null $handler
 * @property-read User|null $closer
 */
class CarRequest extends Model
{
    use HasUuid;
    public const CREATED_AT = 'creado_en';

    public const UPDATED_AT = 'actualizado_en';

    protected $table = 'solicitudes_car';

    protected $guarded = ['id'];

    public function order()
    {
        return $this->belongsTo(Order::class, 'pedido_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'creado_por');
    }

    public function handler()
    {
        return $this->belongsTo(User::class, 'atendido_por');
    }

    public function closer()
    {
        return $this->belongsTo(User::class, 'cerrado_por');
    }

    public function isScar(): bool
    {
        return strtoupper((string) $this->tipo) === 'SCAR';
    }

    protected function casts(): array
    {
        return [
            'atendido_en' => 'datetime',
            'cerrado_en' => 'datetime',
        ];
    }
}

