<?php

namespace App\Support;

use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Str;

/**
 * Helper portable para búsquedas parciales insensibles a mayúsculas y acentos.
 *
 * En PostgreSQL 17 aprovecha la función inmutable `ssmf_unaccent(text)` + índices
 * trigram `GIN (ssmf_unaccent(col) gin_trgm_ops)` para columnas de texto humano,
 * y `whereLike` (`ILIKE`) + `GIN (col gin_trgm_ops)` para códigos alfanuméricos.
 * En MySQL / SQLite delega a `whereLike` / `orWhereLike`.
 */
final class DbSearch
{
    public static function whereText(
        EloquentBuilder|QueryBuilder $query,
        string $column,
        string $term,
        bool $or = false,
    ): void {
        $clean = trim($term);
        if ($clean === '') {
            return;
        }

        $like = '%'.$clean.'%';
        $connection = $query->getConnection();

        if ($connection instanceof Connection && $connection->getDriverName() === 'pgsql') {
            $wrapped = $connection->getQueryGrammar()->wrap($column);
            $sql = "ssmf_unaccent({$wrapped}) ILIKE ssmf_unaccent(?)";

            if ($or) {
                $query->orWhereRaw($sql, [$like]);
            } else {
                $query->whereRaw($sql, [$like]);
            }

            return;
        }

        if ($or) {
            $query->orWhereLike($column, $like);
        } else {
            $query->whereLike($column, $like);
        }
    }

    public static function orWhereText(
        EloquentBuilder|QueryBuilder $query,
        string $column,
        string $term,
    ): void {
        self::whereText($query, $column, $term, true);
    }

    public static function whereCode(
        EloquentBuilder|QueryBuilder $query,
        string $column,
        string $term,
        bool $or = false,
    ): void {
        $clean = trim($term);
        if ($clean === '') {
            return;
        }

        $like = '%'.$clean.'%';

        if ($or) {
            $query->orWhereLike($column, $like);
        } else {
            $query->whereLike($column, $like);
        }
    }

    public static function orWhereCode(
        EloquentBuilder|QueryBuilder $query,
        string $column,
        string $term,
    ): void {
        self::whereCode($query, $column, $term, true);
    }

    /**
     * Filtro reutilizable para búsquedas sobre `pedidos` (folio, UUID, producto, OC y cliente).
     */
    public static function applyOrderSearch(EloquentBuilder $query, string $term): void
    {
        $clean = trim($term);
        if ($clean === '') {
            return;
        }

        if (Str::isUuid($clean)) {
            $query->where('uuid', $clean);

            return;
        }

        $query->where(function (EloquentBuilder $sub) use ($clean): void {
            self::whereCode($sub, 'codigo', $clean);
            $sub->orWhereHas('product', function (EloquentBuilder $p) use ($clean): void {
                self::whereText($p, 'nombre', $clean);
                self::orWhereCode($p, 'codigo_interno', $clean);
                self::orWhereCode($p, 'codigo_cliente', $clean);
            })->orWhereHas('purchaseOrder', function (EloquentBuilder $po) use ($clean): void {
                self::whereCode($po, 'numero_interno', $clean);
                self::orWhereCode($po, 'numero_externo', $clean);
                $po->orWhereHas('client', function (EloquentBuilder $c) use ($clean): void {
                    self::whereText($c, 'nombre', $clean);
                    self::orWhereText($c, 'razon_social', $clean);
                });
            });
        });
    }
}
