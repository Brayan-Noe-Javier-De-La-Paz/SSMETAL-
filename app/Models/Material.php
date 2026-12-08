<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Material extends Model
{
    use HasUuid;

    public const CREATED_AT = 'creado_en';

    public const UPDATED_AT = 'actualizado_en';

    protected $table = 'materiales';

    protected $guarded = ['id'];

    public function products()
    {
        return $this->hasMany(Product::class, 'material_id');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeForKind(Builder $query, string $kind): Builder
    {
        $type = $kind === 'modelo' ? 'modelo' : 'fundicion';

        return $query->where('tipo', $type);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeForLoadFamily(Builder $query, string $family): Builder
    {
        return $query->where('familia_carga', $family);
    }
}
