<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Melt extends Model
{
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
