<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;

class WarehouseModel extends Model
{
    use HasUuid;
    public const CREATED_AT = 'creado_en';

    public const UPDATED_AT = 'actualizado_en';

    protected $table = 'modelos_almacen';

    protected $guarded = ['id'];

    public function client()
    {
        return $this->belongsTo(Client::class, 'cliente_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'producto_id');
    }

    public function movements()
    {
        return $this->hasMany(ModelMovement::class, 'modelo_id');
    }

    public function orders()
    {
        return $this->hasMany(Order::class, 'modelo_almacen_id');
    }
}
