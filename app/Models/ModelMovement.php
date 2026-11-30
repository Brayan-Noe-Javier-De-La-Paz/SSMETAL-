<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ModelMovement extends Model
{
    public const CREATED_AT = 'creado_en';

    public const UPDATED_AT = 'actualizado_en';

    protected $table = 'movimientos_modelos';

    protected $guarded = ['id'];

    public function warehouseModel()
    {
        return $this->belongsTo(WarehouseModel::class, 'modelo_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
