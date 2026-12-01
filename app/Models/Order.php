<?php

namespace App\Models;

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
 * @property string|null $bloqueo_motivo
 * @property DateTimeInterface|null $bloqueo_desde
 * @property-read PurchaseOrder|null $purchaseOrder
 * @property-read Product|null $product
 * @property-read Material|null $material
 * @property-read CastingLevel|null $castingLevel
 * @property-read ProcessStatus|null $processStatus
 * @property-read WarehouseModel|null $warehouseModel
 * @property-read Collection<int, WorkOrder> $workOrders
 * @property-read Collection<int, ProcessChecklistStep> $checklistSteps
 * @property-read Collection<int, MeltItem> $meltItems
 */
class Order extends Model
{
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

    protected function casts(): array
    {
        return [
            'inicio_programacion' => 'date',
            'fin_programacion' => 'date',
            'bloqueo_desde' => 'datetime',
            'requiere_maquinado' => 'boolean',
            'maquinado_confirmado' => 'boolean',
            'modelo_recibido' => 'boolean',
        ];
    }
}
