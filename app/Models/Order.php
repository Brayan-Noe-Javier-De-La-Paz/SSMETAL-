<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $codigo
 * @property int $orden_compra_id
 * @property int $producto_id
 * @property int $material_id
 * @property int|null $nivel_fundicion_id
 * @property int $estado_proceso_id
 * @property int|null $modelo_almacen_id
 * @property string $flujo_entrada
 * @property string $ruta_flujo
 * @property int|null $pedido_padre_id
 * @property string $tipo_pedido
 * @property int $cantidad
 * @property int $cantidad_pendiente
 * @property string|float $peso_unitario_kg
 * @property string|float $peso_por_fundir_kg
 * @property bool $requiere_maquinado
 * @property bool|null $maquinado_confirmado
 * @property bool $modelo_recibido
 * @property int|null $anio_programacion
 * @property int|null $semana_programacion
 * @property DateTimeInterface|null $inicio_programacion
 * @property DateTimeInterface|null $fin_programacion
 * @property string|null $observaciones
 * @property string|null $medidas_bosquejo
 * @property string|null $acreditacion_visual_notas
 * @property string|null $excepcion_evidencia_motivo
 * @property int|null $excepcion_evidencia_usuario_id
 * @property DateTimeInterface|null $excepcion_evidencia_en
 * @property array<string, mixed>|null $hoja_proceso_datos
 * @property DateTimeInterface|null $hoja_proceso_generada_en
 * @property string|null $bloqueo_motivo
 * @property DateTimeInterface|null $bloqueo_desde
 * @property-read PurchaseOrder|null $purchaseOrder
 * @property-read Product|null $product
 * @property-read Material|null $material
 * @property-read CastingLevel|null $castingLevel
 * @property-read ProcessStatus|null $processStatus
 * @property-read WarehouseModel|null $warehouseModel
 * @property-read Order|null $parentOrder
 * @property-read Order|null $childModelOrder
 * @property-read User|null $evidenceExceptionUser
 * @property-read Collection<int, WorkOrder> $workOrders
 * @property-read Collection<int, ProcessChecklistStep> $checklistSteps
 * @property-read Collection<int, MeltItem> $meltItems
 * @property-read Collection<int, CarRequest> $carRequests
 * @property-read CarRequest|null $activeCar
 */
class Order extends Model
{
    use HasUuid;
    public const CREATED_AT = 'creado_en';

    public const UPDATED_AT = 'actualizado_en';

    protected $table = 'pedidos';

    protected $guarded = ['id'];

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class, 'orden_compra_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'producto_id');
    }

    public function material()
    {
        return $this->belongsTo(Material::class, 'material_id');
    }

    public function castingLevel()
    {
        return $this->belongsTo(CastingLevel::class, 'nivel_fundicion_id');
    }

    public function processStatus()
    {
        return $this->belongsTo(ProcessStatus::class, 'estado_proceso_id');
    }

    public function workOrders()
    {
        return $this->hasMany(WorkOrder::class, 'pedido_id');
    }

    public function warehouseModel()
    {
        return $this->belongsTo(WarehouseModel::class, 'modelo_almacen_id');
    }

    public function checklistSteps()
    {
        return $this->hasMany(ProcessChecklistStep::class, 'pedido_id')->orderBy('numero');
    }

    public function meltItems()
    {
        return $this->hasMany(MeltItem::class, 'pedido_id');
    }

    public function carRequests()
    {
        return $this->hasMany(CarRequest::class, 'pedido_id')->orderByDesc('id');
    }

    public function activeCar()
    {
        return $this->hasOne(CarRequest::class, 'pedido_id')
            ->whereIn('estado', ['abierto', 'atendido'])
            ->latestOfMany('id');
    }

    public function parentOrder()
    {
        return $this->belongsTo(Order::class, 'pedido_padre_id');
    }

    public function childModelOrder()
    {
        return $this->hasOne(Order::class, 'pedido_padre_id');
    }

    public function evidenceExceptionUser()
    {
        return $this->belongsTo(User::class, 'excepcion_evidencia_usuario_id');
    }

    public function isModelOnlyRoute(): bool
    {
        return $this->ruta_flujo === 'solo_modelo';
    }

    protected function casts(): array
    {
        return [
            'inicio_programacion' => 'date',
            'fin_programacion' => 'date',
            'bloqueo_desde' => 'datetime',
            'excepcion_evidencia_en' => 'datetime',
            'hoja_proceso_generada_en' => 'datetime',
            'hoja_proceso_datos' => 'array',
            'requiere_maquinado' => 'boolean',
            'maquinado_confirmado' => 'boolean',
            'modelo_recibido' => 'boolean',
        ];
    }
}
