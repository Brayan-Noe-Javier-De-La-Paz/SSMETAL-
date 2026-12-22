<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use App\Support\Labels;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property bool $exists
 * @property string $uuid
 * @property string $nombre
 * @property string|null $descripcion
 * @property string $tipo
 * @property string|null $familia_carga
 */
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

    public function specifications()
    {
        return $this->hasMany(MaterialSpecification::class, 'material_id')->orderByDesc('numero_version');
    }

    public function activeSpecification()
    {
        return $this->hasOne(MaterialSpecification::class, 'material_id')
            ->where('estado', 'autorizada')
            ->latestOfMany('numero_version');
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

    public static function normalizeLoadGroup(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $trimmed = trim($raw);
        if ($trimmed === '') {
            return null;
        }

        $slug = substr(Str::slug($trimmed, '_'), 0, 60);

        return $slug !== '' ? $slug : null;
    }

    /** @return array<string, string> */
    public static function loadGroupOptions(): array
    {
        $options = Labels::options('material_load_family');

        $stored = self::query()
            ->whereNotNull('familia_carga')
            ->where('familia_carga', '!=', '')
            ->distinct()
            ->orderBy('familia_carga')
            ->pluck('familia_carga');

        foreach ($stored as $key) {
            $k = (string) $key;
            if (! array_key_exists($k, $options)) {
                $options[$k] = Labels::get('material_load_family', $k);
            }
        }

        return $options;
    }
}
