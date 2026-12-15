<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Asigna automáticamente un UUIDv7 ordenado por tiempo al crear y ofrece consultas indexadas por uuid.
 *
 * @mixin Model
 *
 * @method static Builder<static> query()
 * @method static void creating(\Closure $callback)
 */
trait HasUuid
{
    public static function bootHasUuid(): void
    {
        static::creating(function (Model $model): void {
            if (empty($model->getAttribute('uuid'))) {
                $model->setAttribute('uuid', (string) Str::uuid7());
            }
        });
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeWhereUuid(Builder $query, string $uuid): Builder
    {
        return $query->where($this->qualifyColumn('uuid'), trim($uuid));
    }

    public static function findByUuid(string $uuid): ?static
    {
        return static::query()->where('uuid', trim($uuid))->first();
    }

    public static function findByUuidOrFail(string $uuid): static
    {
        return static::query()->where('uuid', trim($uuid))->firstOrFail();
    }
}

