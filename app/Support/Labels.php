<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Etiquetas visibles y variante de color por estado. Reemplaza los arrays repetidos en las vistas.
 *
 * Uso: Labels::get('furnace_status', 'en_proceso')  → "En proceso"
 *      Labels::badge('furnace_status', 'en_proceso') → "info"
 *      Labels::options('profile')                    → para <x-field :options>
 */
final class Labels
{
    private const LABELS = [
        'profile' => [
            'administrador' => 'Administrador',
            'supervisor' => 'Supervisor',
            'operador' => 'Operador',
            'calidad' => 'Calidad',
            'consulta' => 'Consulta',
        ],
        'furnace_status' => [
            'disponible' => 'Disponible',
            'en_proceso' => 'En proceso',
            'mantenimiento' => 'Mantenimiento',
        ],
        'order_type' => [
            'fundicion' => 'Fundición',
            'modelo' => 'Modelo',
        ],
        'work_order_kind' => [
            'interna' => 'Interna',
            'externa' => 'Externa',
        ],
        'work_order_status' => [
            'en_proceso' => 'En proceso',
            'terminado' => 'Terminada',
        ],
        'verdict' => [
            'aprobado' => 'Aprobado',
            'rechazado' => 'Rechazado',
        ],
    ];

    /** Variante de <x-ui.badge>: ok | warn | bad | info | neutral. Lo no listado es neutral. */
    private const BADGES = [
        'furnace_status' => ['disponible' => 'ok', 'en_proceso' => 'info', 'mantenimiento' => 'warn'],
        'work_order_status' => ['en_proceso' => 'info', 'terminado' => 'ok'],
        'verdict' => ['aprobado' => 'ok', 'rechazado' => 'bad'],
    ];

    public static function get(string $group, ?string $key): string
    {
        if ($key === null || $key === '') {
            return Format::EMPTY;
        }

        return self::group($group)[$key] ?? ucfirst(str_replace('_', ' ', $key));
    }

    /** @return array<string, string> clave => etiqueta */
    public static function options(string $group): array
    {
        return self::group($group);
    }

    public static function badge(string $group, ?string $key): string
    {
        return self::BADGES[$group][$key] ?? 'neutral';
    }

    /** @return array<string, string> */
    private static function group(string $group): array
    {
        return self::LABELS[$group]
            ?? throw new InvalidArgumentException("Grupo de etiquetas desconocido: {$group}");
    }
}
