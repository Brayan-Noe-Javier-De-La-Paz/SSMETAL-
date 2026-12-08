<?php

namespace App\Database;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Vistas simples y actualizables: Laravel usa sus alias; los datos se guardan en español. */
class VistasLaravel
{
    public static function definiciones(): array
    {
        $mapa = json_decode(file_get_contents(database_path('mapa_espanol.json')), true, 512, JSON_THROW_ON_ERROR);
        $vistas = [];
        foreach ($mapa['campos_tecnicos'] as $original => $campos) {
            if ($original === 'migrations') {
                continue;
            }
            $tabla = $mapa['tablas'][$original];
            $vistas['adaptador_'.$tabla] = ['tabla' => $tabla, 'campos' => $campos];
        }

        return $vistas;
    }

    public static function sentencia(string $vista, array $definicion): string
    {
        $grammar = DB::getQueryGrammar();
        $seleccion = [];
        $inverso = array_flip($definicion['campos']);
        foreach (Schema::getColumnListing($definicion['tabla']) as $columna) {
            $alias = $inverso[$columna] ?? $columna;
            $seleccion[] = $grammar->wrap($columna).' AS '.$grammar->wrap($alias);
        }
        $opciones = in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)
            ? 'ALGORITHM=MERGE SQL SECURITY INVOKER '
            : '';

        return 'CREATE '.$opciones.'VIEW '.$grammar->wrap($vista).' AS SELECT '.
            implode(', ', $seleccion).
            ' FROM '.$grammar->wrap($definicion['tabla']);
    }

    public static function crear(): void
    {
        $grammar = DB::getQueryGrammar();
        foreach (self::definiciones() as $vista => $definicion) {
            DB::statement('DROP VIEW IF EXISTS '.$grammar->wrap($vista));
            DB::statement(self::sentencia($vista, $definicion));
            // En MySQL las vistas son actualizables; en Postgres/SQLite sesiones y caché usan driver file/tabla directa.
        }
    }
}
