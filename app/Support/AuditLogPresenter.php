<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\CastingLevel;
use App\Models\Client;
use App\Models\Furnace;
use App\Models\Material;
use App\Models\Product;
use App\Models\PurchaseOrder;
use Illuminate\Database\Eloquent\Model;

/**
 * Traduce códigos técnicos de la bitácora a etiquetas, explicaciones y detalles legibles en español.
 */
final class AuditLogPresenter
{
    /** @var array<string, array{label: string, variant: string, description: string}> */
    private const ACTIONS = [
        'pedido.creado' => [
            'label' => 'Pedido creado',
            'variant' => 'ok',
            'description' => 'Se dio de alta un pedido y se generó su orden de trabajo inicial.',
        ],
        'pedido.creado_flujo' => [
            'label' => 'Pedido ingresado en flujo',
            'variant' => 'ok',
            'description' => 'Se registró un nuevo pedido desde la captura operativa con su seguimiento completo.',
        ],
        'pedido.actualizado' => [
            'label' => 'Pedido actualizado',
            'variant' => 'info',
            'description' => 'Se modificaron datos, prioridad o notas de un pedido existente.',
        ],
        'pedido.programacion_actualizada' => [
            'label' => 'Programación de pedido ajustada',
            'variant' => 'info',
            'description' => 'Se actualizaron fechas compromiso o parámetros de programación del pedido.',
        ],
        'pedido.maquinado_confirmado' => [
            'label' => 'Maquinado confirmado',
            'variant' => 'ok',
            'description' => 'Se confirmó que el pedido concluyó su etapa de maquinado.',
        ],
        'pedido.bloqueado' => [
            'label' => 'Pedido bloqueado',
            'variant' => 'bad',
            'description' => 'El pedido quedó retenido temporalmente hasta resolver una incidencia o autorización.',
        ],
        'pedido.bloqueo_liberado' => [
            'label' => 'Bloqueo de pedido liberado',
            'variant' => 'ok',
            'description' => 'Se levantó la retención y el pedido puede continuar su proceso productivo.',
        ],
        'pedido.excepcion_evidencia' => [
            'label' => 'Excepción sin evidencia',
            'variant' => 'warn',
            'description' => 'Se autorizó avanzar el pedido omitiendo temporalmente evidencia documental obligatoria.',
        ],
        'work_pedido.actualizado' => [
            'label' => 'Orden de trabajo actualizada',
            'variant' => 'info',
            'description' => 'Se actualizó el estado, avance o asignación de una orden de trabajo.',
        ],
        'compra.creada' => [
            'label' => 'Orden de compra creada',
            'variant' => 'ok',
            'description' => 'Se registró una orden de compra vinculada a empresa y cliente.',
        ],
        'catalogo.guardado' => [
            'label' => 'Catálogo actualizado',
            'variant' => 'info',
            'description' => 'Se creó o editó un registro maestro del catálogo del sistema.',
        ],
        'usuario.guardado' => [
            'label' => 'Usuario guardado',
            'variant' => 'ember',
            'description' => 'Se creó o actualizó una cuenta de usuario, su perfil de acceso o su estado.',
        ],
        'documento.subido' => [
            'label' => 'Documento adjuntado',
            'variant' => 'ok',
            'description' => 'Se subió un plano, archivo técnico o evidencia al expediente.',
        ],
        'documento.eliminado' => [
            'label' => 'Documento eliminado',
            'variant' => 'warn',
            'description' => 'Se retiró un archivo adjunto del expediente.',
        ],
        'ingenieria.hoja_proceso_guardada' => [
            'label' => 'Hoja de proceso guardada',
            'variant' => 'info',
            'description' => 'Ingeniería guardó especificaciones o ruta técnica en la hoja de proceso.',
        ],
        'ingenieria.hoja_proceso_aprobada' => [
            'label' => 'Hoja de proceso aprobada',
            'variant' => 'ok',
            'description' => 'Ingeniería aprobó la hoja de proceso para liberar producción.',
        ],
        'checklist.etapa_actualizada' => [
            'label' => 'Etapa de checklist actualizada',
            'variant' => 'info',
            'description' => 'Se registró el avance o cumplimiento de una de las etapas del proceso.',
        ],
        'piso.moldeo_mismo_dia_confirmado' => [
            'label' => 'Moldeo mismo día confirmado',
            'variant' => 'warn',
            'description' => 'Piso confirmó autorización excepcional para moldear y vaciar el mismo día.',
        ],
        'piso.moldeo_tachado' => [
            'label' => 'Moldeo marcado',
            'variant' => 'ok',
            'description' => 'El operador registró el avance físico de moldeo en piso.',
        ],
        'piso.vaciado_tachado' => [
            'label' => 'Vaciado marcado',
            'variant' => 'ok',
            'description' => 'El operador registró el avance físico de vaciado en piso.',
        ],
        'fusion.programada' => [
            'label' => 'Fusión programada',
            'variant' => 'ember',
            'description' => 'Se programó una colada en horno con las órdenes de trabajo asignadas.',
        ],
        'fusion.excepcion_confirmada' => [
            'label' => 'Excepción de fusión confirmada',
            'variant' => 'warn',
            'description' => 'Se confirmó una programación de fusión con alerta o regla de urgencia.',
        ],
        'fusion.estado_actualizado' => [
            'label' => 'Estado de fusión actualizado',
            'variant' => 'info',
            'description' => 'Cambió la etapa operativa de una colada o programación de horno.',
        ],
        'calidad.registrada' => [
            'label' => 'Inspección de calidad registrada',
            'variant' => 'info',
            'description' => 'Calidad capturó el resultado de inspección, piezas aprobadas o rechazo.',
        ],
        'calidad.car_generado' => [
            'label' => 'CAR de calidad generado',
            'variant' => 'bad',
            'description' => 'Se abrió una acción correctiva (CAR) por hallazgo o defecto detectado.',
        ],
        'calidad.car_atendido' => [
            'label' => 'CAR atendido',
            'variant' => 'warn',
            'description' => 'Se documentó la respuesta o corrección aplicada al reporte CAR.',
        ],
        'calidad.car_cerrado' => [
            'label' => 'CAR cerrado',
            'variant' => 'ok',
            'description' => 'Calidad verificó la corrección y cerró el reporte CAR.',
        ],
        'calidad.modelo_liberado' => [
            'label' => 'Modelo liberado por calidad',
            'variant' => 'ok',
            'description' => 'Calidad aprobó las dimensiones y acabado del modelo para uso en producción.',
        ],
        'calidad.modelo_rechazado' => [
            'label' => 'Modelo rechazado por calidad',
            'variant' => 'bad',
            'description' => 'Calidad rechazó el modelo y solicitó ajustes antes de liberarlo.',
        ],
        'modelo.fabricacion_enviada_calidad' => [
            'label' => 'Modelo enviado a calidad',
            'variant' => 'info',
            'description' => 'Modelería concluyó la fabricación y turnó el modelo a inspección de calidad.',
        ],
        'almacen.modelo_creado' => [
            'label' => 'Modelo ingresado a almacén',
            'variant' => 'ok',
            'description' => 'Se registró una nueva ficha técnica de modelo en el almacén de modelos.',
        ],
        'almacen.modelo_actualizado' => [
            'label' => 'Ficha de modelo actualizada',
            'variant' => 'info',
            'description' => 'Se editaron datos técnicos, ubicación o estado de un modelo en almacén.',
        ],
        'almacen.movimiento_registrado' => [
            'label' => 'Movimiento de modelo registrado',
            'variant' => 'ember',
            'description' => 'Se registró una entrada, salida o préstamo físico del modelo.',
        ],
        'almacen.modelo_vinculado' => [
            'label' => 'Modelo vinculado',
            'variant' => 'info',
            'description' => 'Se asoció un modelo físico del almacén con un pedido u orden de trabajo.',
        ],
        'logistica.embarque_completado' => [
            'label' => 'Embarque completado',
            'variant' => 'ok',
            'description' => 'Logística registró la entrega o salida de material terminado al cliente.',
        ],
    ];

    /** @var array<string, string> */
    private const ENTITIES = [
        'clientes' => 'Clientes',
        'materiales' => 'Materiales',
        'productos' => 'Productos',
        'hornos' => 'Hornos',
        'purchases' => 'Órdenes de compra',
        'ordenes_compra' => 'Órdenes de compra',
        'levels' => 'Niveles de fundición',
        'niveles_fundicion' => 'Niveles de fundición',
        'pedidos' => 'Pedidos',
        'ordenes_trabajo' => 'Órdenes de trabajo',
        'fusiones' => 'Fusiones y coladas',
        'usuarios' => 'Usuarios',
        'documentos' => 'Documentos',
        'calidad' => 'Control de calidad',
        'calidad_registros' => 'Registros de calidad',
        'calidad_cars' => 'Reportes CAR',
        'modelos_almacen' => 'Almacén de modelos',
        'almacen_modelos' => 'Almacén de modelos',
        'hojas_proceso' => 'Hojas de proceso',
        'checklist' => 'Checklist operativo',
        'embarques' => 'Embarques y logística',
    ];

    /** @var array<string, string> */
    private const DETAIL_LABELS = [
        'operacion' => 'Operación',
        'origen' => 'Origen',
        'nombre' => 'Nombre',
        'nivel' => 'Nivel',
        'tipo' => 'Tipo',
        'rfc' => 'RFC',
        'codigo' => 'Código',
        'codigo_interno' => 'Código interno',
        'folio' => 'Folio',
        'numero_interno' => 'Compra interna',
        'numero_externo' => 'Compra externa',
        'peso_unitario_kg' => 'Peso unitario',
        'capacidad_kg' => 'Capacidad',
        'estado' => 'Estado',
        'estado_anterior' => 'Estado anterior',
        'estado_nuevo' => 'Estado nuevo',
        'motivo' => 'Motivo',
        'observaciones' => 'Observaciones',
        'etapa' => 'Etapa',
        'usuario' => 'Usuario',
        'perfil' => 'Perfil',
        'archivo' => 'Archivo',
        'cantidad' => 'Cantidad',
        'piezas_aprobadas' => 'Piezas aprobadas',
        'piezas_rechazadas' => 'Piezas rechazadas',
        'activo' => 'Activo',
    ];

    /** @return array{label: string, variant: string, description: string} */
    public static function actionMeta(string $action): array
    {
        if (isset(self::ACTIONS[$action])) {
            return self::ACTIONS[$action];
        }

        $human = ucfirst(str_replace(['.', '_'], [' · ', ' '], $action));

        return [
            'label' => $human,
            'variant' => 'neutral',
            'description' => 'Evento operativo registrado automáticamente en la bitácora del sistema.',
        ];
    }

    public static function entityLabel(?string $entity): string
    {
        if ($entity === null || trim($entity) === '') {
            return 'Sistema';
        }

        $key = strtolower(trim($entity));

        return self::ENTITIES[$key] ?? ucfirst(str_replace('_', ' ', $key));
    }

    public static function describe(AuditLog $log): string
    {
        $meta = self::actionMeta($log->accion);
        $entity = self::entityLabel($log->entidad);
        $idPart = $log->entidad_id !== null ? ' #'.$log->entidad_id : '';
        $details = is_array($log->detalles) ? $log->detalles : [];

        if ($log->accion === 'catalogo.guardado') {
            $verb = match ($details['operacion'] ?? null) {
                'creado' => 'Se creó un registro en',
                'actualizado' => 'Se actualizó un registro en',
                default => 'Se guardó un registro en',
            };
            $subject = $details['nombre'] ?? $details['nivel'] ?? $details['codigo_interno'] ?? $details['numero_interno'] ?? null;
            $suffix = is_string($subject) && trim($subject) !== '' ? ' («'.trim($subject).'»)' : '';

            return "{$verb} {$entity}{$idPart}{$suffix}.";
        }

        $subject = $details['codigo'] ?? $details['folio'] ?? $details['nombre'] ?? $details['motivo'] ?? null;
        if (is_string($subject) && trim($subject) !== '') {
            return $meta['description']." ({$entity}{$idPart}: ".trim($subject).')';
        }

        return $meta['description']." ({$entity}{$idPart})";
    }

    /** @return array<int, array{label: string, value: string}> */
    public static function formatDetails(mixed $details): array
    {
        if (! is_array($details) || $details === []) {
            return [];
        }

        $items = [];
        foreach ($details as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $keyStr = (string) $key;
            $label = self::DETAIL_LABELS[$keyStr] ?? ucfirst(str_replace('_', ' ', $keyStr));
            $formatted = self::formatDetailValue($keyStr, $value);
            if ($formatted === '') {
                continue;
            }

            $items[] = [
                'label' => $label,
                'value' => $formatted,
            ];
        }

        return $items;
    }

    /** @return array<string, mixed> */
    public static function catalogDetails(
        string $catalog,
        Model $model,
        bool $isNew = true,
        string $origin = 'Catálogos',
    ): array {
        $base = [
            'operacion' => $isNew ? 'creado' : 'actualizado',
            'origen' => $origin,
        ];

        $specific = match (true) {
            $model instanceof Client => [
                'nombre' => $model->nombre,
                'rfc' => $model->rfc,
                'correo' => $model->correo,
            ],
            $model instanceof Material => [
                'nombre' => $model->nombre,
                'tipo' => Labels::get('material_kind', (string) $model->tipo),
            ],
            $model instanceof Product => [
                'codigo_interno' => $model->codigo_interno,
                'nombre' => $model->nombre,
                'peso_unitario_kg' => $model->peso_unitario_kg,
            ],
            $model instanceof Furnace => [
                'nombre' => $model->nombre,
                'capacidad_kg' => $model->capacidad_kg,
                'estado' => Labels::get('furnace_status', (string) $model->estado),
            ],
            $model instanceof PurchaseOrder => [
                'numero_interno' => $model->numero_interno,
                'numero_externo' => $model->numero_externo,
            ],
            $model instanceof CastingLevel => [
                'nivel' => 'Nivel '.$model->nivel,
                'nombre' => $model->nombre,
            ],
            default => ['catalogo' => self::entityLabel($catalog)],
        };

        return array_filter(
            array_merge($base, $specific),
            static fn (mixed $v): bool => $v !== null && $v !== '',
        );
    }

    private static function formatDetailValue(string $key, mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? 'Sí' : 'No';
        }

        if (is_array($value)) {
            $flat = array_filter(array_map(
                static fn (mixed $item): string => is_scalar($item) ? (string) $item : '',
                $value,
            ));

            return implode(', ', $flat);
        }

        $str = trim((string) $value);
        if ($str === '') {
            return '';
        }

        if ($key === 'operacion') {
            return match ($str) {
                'creado' => 'Alta nueva',
                'actualizado' => 'Edición',
                default => ucfirst($str),
            };
        }

        if ($key === 'peso_unitario_kg' || $key === 'capacidad_kg' || str_ends_with($key, '_kg')) {
            return is_numeric($str) ? Format::kg((float) $str) : $str;
        }

        return $str;
    }
}
