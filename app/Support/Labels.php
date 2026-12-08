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
            'master' => 'Master (acceso total)',
            'administrador' => 'Administrador',
            'direccion' => 'Dirección',
            'ventas' => 'Ventas',
            'compras' => 'Compras',
            'almacen' => 'Almacén',
            'ingenieria' => 'Ingeniería',
            'produccion' => 'Producción',
            'supervisor' => 'Supervisor',
            'operador' => 'Operador',
            'calidad' => 'Calidad',
            'maquinados' => 'Maquinados',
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
        'material_kind' => [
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
        'melt_slot' => [
            'verde' => 'Verde · Disponible',
            'naranja' => 'Naranja · Proceso normal',
            'roja' => 'Roja · Proceso largo',
        ],
        'melt_status' => [
            'programada' => 'Programada',
            'en_proceso' => 'En proceso',
            'completada' => 'Completada',
            'cancelada' => 'Cancelada',
        ],
        'model_status' => [
            'en_resguardo' => 'En resguardo',
            'en_ingenieria' => 'En ingeniería',
            'en_produccion' => 'En producción',
            'entregado_cliente' => 'Entregado a cliente',
            'baja' => 'Baja',
        ],
        'checklist_status' => [
            'pendiente' => 'Pendiente',
            'en_curso' => 'En curso',
            'completado' => 'Completado',
            'omitido' => 'Omitido',
        ],
        'entry_flow' => [
            'con_modelo' => 'Modelo entregado por cliente',
            'sin_modelo' => 'Fabricar modelo nuevo',
        ],
        'route_flow' => [
            'completa' => 'Ruta completa · Fundición',
            'solo_modelo' => 'Ruta corta · Solo Modelo',
        ],
        'car_status' => [
            'abierto' => 'CAR abierto',
            'atendido' => 'Corregido · Por re-inspeccionar',
            'cerrado' => 'CAR cerrado',
        ],
        'car_type' => [
            'CAR' => 'CAR · Acción correctiva interna',
            'SCAR' => 'SCAR · Proveedor externo',
        ],
        'car_origin_category' => [
            'fabricacion_interna' => 'Fabricación interna',
            'dano_almacen' => 'Daño en almacén',
            'dano_cliente' => 'Daño en modelo del cliente',
            'proveedor_externo' => 'Proveedor externo',
        ],
        'drawing_status' => [
            'pendiente' => 'Dibujo pendiente',
            'levantamiento_ingenieria' => 'En levantamiento de Ingeniería',
            'acreditado' => 'Dibujo acreditado',
        ],
        'model_stage_status' => [
            'pendiente' => 'Modelo pendiente',
            'en_fabricacion' => 'En fabricación',
            'acreditado' => 'Listo para Calidad',
            'liberado' => 'Liberado por Calidad',
        ],
        'model_origin' => [
            'cliente' => 'Entregado por cliente',
            'fabricacion_interna' => 'Fabricación interna',
            'proveedor_externo' => 'Proveedor externo',
        ],
        'material_load_family' => [
            'hierro_gris' => 'Hierro gris',
            'acero' => 'Acero',
        ],
        'model_ownership' => [
            'cliente' => 'Propiedad del cliente',
            'interno' => 'Propiedad interna',
        ],
        'model_movement' => [
            'ingreso' => 'Ingreso a almacén',
            'traslado' => 'Traslado de ubicación',
            'prestamo_ingenieria' => 'Préstamo a Ingeniería',
            'prestamo_produccion' => 'Préstamo a Producción',
            'devolucion' => 'Devolución a resguardo',
            'entrega_cliente' => 'Entrega al cliente',
            'baja' => 'Baja de modelo',
        ],
        'attachment_category' => [
            'orden_compra_interna' => 'Orden de compra interna',
            'dibujo_bosquejo' => 'Dibujo técnico',
            'acreditacion_visual' => 'Acreditación visual del modelo',
            'hoja_proceso' => 'Hoja de proceso',
            'evidencia_car' => 'Evidencia CAR',
            'plano' => 'Plano de pieza',
            'programa' => 'Programa de manufactura',
            'simulacion' => 'Simulación',
            'certificado' => 'Certificado de calidad',
            'otro' => 'Otro documento',
        ],
    ];

    /** Variante de <x-ui.badge>: ok | warn | ember | bad | info | neutral. Lo no listado es neutral. */
    private const BADGES = [
        'furnace_status' => ['disponible' => 'ok', 'en_proceso' => 'info', 'mantenimiento' => 'warn'],
        'work_order_status' => ['en_proceso' => 'info', 'terminado' => 'ok'],
        'verdict' => ['aprobado' => 'ok', 'rechazado' => 'bad'],
        'melt_slot' => ['verde' => 'ok', 'naranja' => 'ember', 'roja' => 'bad'],
        'melt_status' => ['programada' => 'warn', 'en_proceso' => 'info', 'completada' => 'ok', 'cancelada' => 'bad'],
        'model_status' => [
            'en_resguardo' => 'ok',
            'en_ingenieria' => 'info',
            'en_produccion' => 'ember',
            'entregado_cliente' => 'neutral',
            'baja' => 'bad',
        ],
        'checklist_status' => [
            'pendiente' => 'neutral',
            'en_curso' => 'info',
            'completado' => 'ok',
            'omitido' => 'warn',
        ],
        'car_status' => [
            'abierto' => 'bad',
            'atendido' => 'warn',
            'cerrado' => 'ok',
        ],
        'car_type' => [
            'CAR' => 'bad',
            'SCAR' => 'warn',
        ],
        'drawing_status' => [
            'pendiente' => 'warn',
            'levantamiento_ingenieria' => 'info',
            'acreditado' => 'ok',
        ],
        'model_stage_status' => [
            'pendiente' => 'warn',
            'en_fabricacion' => 'ember',
            'acreditado' => 'info',
            'liberado' => 'ok',
        ],
        'material_load_family' => [
            'hierro_gris' => 'neutral',
            'acero' => 'info',
        ],
        'route_flow' => [
            'completa' => 'info',
            'solo_modelo' => 'warn',
        ],
        'material_kind' => [
            'fundicion' => 'info',
            'modelo' => 'warn',
        ],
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
