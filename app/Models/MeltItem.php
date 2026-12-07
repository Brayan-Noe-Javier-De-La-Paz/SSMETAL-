<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;

class MeltItem extends Model
{
    use HasUuid;
    public const CREATED_AT = 'creado_en';

    public const UPDATED_AT = 'actualizado_en';

    protected $table = 'fusion_partidas';

    protected $guarded = ['id'];

    public function melt()
    {
        return $this->belongsTo(Melt::class, 'fusion_id');
    }

    public function order()
    {
        return $this->belongsTo(Order::class, 'pedido_id');
    }

    public function workOrder()
    {
        return $this->belongsTo(WorkOrder::class, 'orden_trabajo_id');
    }

    protected function casts(): array
    {
        return [
            'fecha_moldeo' => 'date',
            'alerta_mismo_dia' => 'boolean',
            'moldeado_en' => 'datetime',
            'vaciado_en' => 'datetime',
        ];
    }
}
