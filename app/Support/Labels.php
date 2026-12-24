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
            'master' => 'Master',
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
        'model_release_regime' => [
            'linea_repetitiva' => 'Pieza repetitiva de línea',
            'proyecto_nuevo' => 'Proyecto nuevo o prototipo',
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
        'material_spec_status' => [
            'pendiente' => 'Pendiente de autorización',
            'autorizada' => 'Autorizada',
            'obsoleta' => 'Histórica',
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
            'dibujo_modelo' => 'Dibujo de modelo',
            'acreditacion_visual' => 'Acreditación visual del modelo',
            'hoja_proceso' => 'Hoja de proceso',
            'evidencia_car' => 'Evidencia CAR',
            'formato_car_generado' => 'Formato CAR / SCAR generado',
            'formato_car_firmado' => 'Formato CAR / SCAR firmado',
            'formato_car_apertura_generado' => 'Apertura CAR / SCAR generada',
            'formato_car_apertura_firmado' => 'Apertura CAR / SCAR firmada',
            'formato_car_apertura_ing_generado' => 'Apertura CAR o SCAR de Ingeniería generada',
            'formato_car_apertura_ing_firmado' => 'Apertura CAR o SCAR de Ingeniería firmada',
            'formato_liberacion_generado' => 'Acta de liberación generada',
            'formato_liberacion_firmado' => 'Acta de liberación firmada',
            'formato_liberacion_ing_generado' => 'Acta de liberación Ingeniería generada',
            'formato_liberacion_ing_firmado' => 'Acta de liberación Ingeniería firmada',
            'plano' => 'Plano de pieza',
            'programa' => 'Programa de manufactura',
            'simulacion' => 'Simulación',
            'certificado' => 'Certificado de calidad',
            'constancia_situacion_fiscal' => 'Constancia de Situación Fiscal',
            'formato_f_ing_rdm_generado' => 'F-ING-RDM generado (Ingeniería)',
            'formato_f_ccl_rdm_generado' => 'F-CCL-RDM generado (Calidad)',
            'formato_f_ccl_ldm_generado' => 'F-CCL-LDM generado (Liberación de molde)',
            'formato_f_ccl_mtl_generado' => 'F-CCL-MTL generado (Material liberado)',
            'formato_f_ccl_rri_generado' => 'F-CCL-RRI generado (Rechazo interno)',
            'formato_f_ing_rdm_firmado' => 'F-ING-RDM firmado (Ingeniería)',
            'formato_f_ccl_rdm_firmado' => 'F-CCL-RDM firmado (Calidad)',
            'formato_f_ccl_ldm_firmado' => 'F-CCL-LDM firmado (Liberación de molde)',
            'formato_f_ccl_mtl_firmado' => 'F-CCL-MTL firmado (Material liberado)',
            'formato_f_ccl_rri_firmado' => 'F-CCL-RRI firmado (Rechazo interno)',
            'otro' => 'Otro documento',
        ],
        'attachment_origin' => [
            'orden_compra_interna' => 'Ventas · OC',
            'constancia_situacion_fiscal' => 'Ventas · CSF',
            'dibujo_bosquejo' => 'Modelos',
            'dibujo_modelo' => 'Modelos',
            'acreditacion_visual' => 'Modelos',
            'plano' => 'Ingeniería',
            'hoja_proceso' => 'Ingeniería',
            'programa' => 'Ingeniería',
            'simulacion' => 'Ingeniería',
            'formato_f_ing_rdm_generado' => 'Ingeniería · Generado',
            'formato_f_ing_rdm_firmado' => 'Ingeniería · Firmado',
            'formato_f_ccl_rdm_generado' => 'Calidad · Generado',
            'formato_f_ccl_rdm_firmado' => 'Calidad · Firmado',
            'formato_f_ccl_ldm_generado' => 'Calidad · Molde',
            'formato_f_ccl_ldm_firmado' => 'Calidad · Firmado',
            'formato_f_ccl_mtl_generado' => 'Calidad · Material',
            'formato_f_ccl_mtl_firmado' => 'Calidad · Firmado',
            'formato_f_ccl_rri_generado' => 'Calidad · Rechazo',
            'formato_f_ccl_rri_firmado' => 'Calidad · Rechazo',
            'evidencia_car' => 'Evidencia · CAR',
            'formato_car_generado' => 'CAR · Generado',
            'formato_car_firmado' => 'CAR · Firmado',
            'formato_car_apertura_generado' => 'Rechazo · Generado',
            'formato_car_apertura_firmado' => 'Rechazo · Firmado',
            'formato_car_apertura_ing_generado' => 'Ingeniería · Rechazo',
            'formato_car_apertura_ing_firmado' => 'Ingeniería · Rechazo firmado',
            'formato_liberacion_generado' => 'Liberación · Generado',
            'formato_liberacion_firmado' => 'Liberación · Firmado',
            'formato_liberacion_ing_generado' => 'Ingeniería · Liberación',
            'formato_liberacion_ing_firmado' => 'Ingeniería · Liberación firmada',
            'certificado' => 'Calidad',
            'otro' => 'Documento',
        ],
        'validation_form_status' => [
            'borrador' => 'Borrador',
            'generado' => 'PDF listo · Falta firma',
            'firmado' => 'Firmado y cargado',
            'revertido' => 'Revertido por edición',
        ],
        'validation_form_type' => [
            'F-ING-RDM' => 'F-ING-RDM · Dimensional Ingeniería',
            'F-CCL-RDM' => 'F-CCL-RDM · Dimensional Calidad',
            'F-CCL-LDM' => 'F-CCL-LDM · Liberación de Molde',
            'F-CCL-MTL' => 'F-CCL-MTL · Material Liberado',
            'F-CCL-RRI' => 'F-CCL-RRI · Rechazo Interno',
        ],
        'cfdi_use' => [
            'G01' => 'G01 · Adquisición de mercancías',
            'G02' => 'G02 · Devoluciones, descuentos o bonificaciones',
            'G03' => 'G03 · Gastos en general',
            'I01' => 'I01 · Construcciones',
            'I02' => 'I02 · Mobiliario y equipo de oficina por inversiones',
            'I03' => 'I03 · Equipo de transporte',
            'I04' => 'I04 · Equipo de cómputo y accesorios',
            'I05' => 'I05 · Dados, troqueles, moldes, matrices y herramental',
            'I08' => 'I08 · Otra maquinaria y equipo',
            'S01' => 'S01 · Sin efectos fiscales',
            'CP01' => 'CP01 · Pagos',
        ],
        'fiscal_certificate_status' => [
            'vigente' => 'Vigente',
            'por_vencer' => 'Por vencer',
            'vencida' => 'Vencida',
            'sin_constancia' => 'Sin constancia',
        ],
        'contact_title' => [
            'Ing.' => 'Ingeniero (Ing.)',
            'Lic.' => 'Licenciado (Lic.)',
            'C.' => 'Ciudadano (C.)',
            'Arq.' => 'Arquitecto (Arq.)',
            'C.P.' => 'Contador Público (C.P.)',
            'Mtro.' => 'Maestro (Mtro.)',
            'Dr.' => 'Doctor (Dr.)',
            'Téc.' => 'Técnico (Téc.)',
            'Sr.' => 'Señor (Sr.)',
            'Sra.' => 'Señora (Sra.)',
        ],
        'phone_country_codes' => [
            '+52' => 'México (+52)',
            '+1' => 'Estados Unidos (+1)',
            '+34' => 'España (+34)',
            '+57' => 'Colombia (+57)',
            '+54' => 'Argentina (+54)',
            '+56' => 'Chile (+56)',
            '+51' => 'Perú (+51)',
            '+55' => 'Brasil (+55)',
            '+502' => 'Guatemala (+502)',
            '+506' => 'Costa Rica (+506)',
            '+507' => 'Panamá (+507)',
            '+49' => 'Alemania (+49)',
            '+33' => 'Francia (+33)',
            '+39' => 'Italia (+39)',
            '+44' => 'Reino Unido (+44)',
            '+86' => 'China (+86)',
            '+81' => 'Japón (+81)',
        ],
        'payment_terms' => [
            'contado' => 'Contado',
            'anticipo' => 'Con anticipo',
            'sin_anticipo' => 'Sin anticipo',
            'credito_15' => 'Crédito 15 días',
            'credito_30' => 'Crédito 30 días',
            'credito_45' => 'Crédito 45 días',
            'credito_60' => 'Crédito 60 días',
        ],
    ];

    /** Variante de <x-ui.badge>: ok | warn | ember | bad | info | neutral. Lo no listado es neutral. */
    private const BADGES = [
        'profile' => [
            'master' => 'ember',
            'administrador' => 'bad',
            'direccion' => 'warn',
            'ventas' => 'info',
            'compras' => 'warn',
            'almacen' => 'warn',
            'ingenieria' => 'info',
            'produccion' => 'ember',
            'supervisor' => 'info',
            'operador' => 'ok',
            'calidad' => 'ok',
            'maquinados' => 'info',
            'consulta' => 'neutral',
        ],
        'attachment_origin' => [
            'orden_compra_interna' => 'neutral',
            'constancia_situacion_fiscal' => 'neutral',
            'dibujo_bosquejo' => 'warn',
            'dibujo_modelo' => 'warn',
            'acreditacion_visual' => 'warn',
            'plano' => 'info',
            'hoja_proceso' => 'info',
            'programa' => 'info',
            'simulacion' => 'info',
            'formato_f_ing_rdm_generado' => 'info',
            'formato_f_ing_rdm_firmado' => 'ok',
            'formato_f_ccl_rdm_generado' => 'ember',
            'formato_f_ccl_rdm_firmado' => 'ok',
            'formato_f_ccl_ldm_generado' => 'ember',
            'formato_f_ccl_ldm_firmado' => 'ok',
            'formato_f_ccl_mtl_generado' => 'ember',
            'formato_f_ccl_mtl_firmado' => 'ok',
            'formato_f_ccl_rri_generado' => 'bad',
            'formato_f_ccl_rri_firmado' => 'bad',
            'evidencia_car' => 'warn',
            'formato_car_generado' => 'bad',
            'formato_car_firmado' => 'ok',
            'formato_car_apertura_generado' => 'bad',
            'formato_car_apertura_firmado' => 'ok',
            'formato_car_apertura_ing_generado' => 'bad',
            'formato_car_apertura_ing_firmado' => 'ok',
            'formato_liberacion_generado' => 'info',
            'formato_liberacion_firmado' => 'ok',
            'formato_liberacion_ing_generado' => 'info',
            'formato_liberacion_ing_firmado' => 'ok',
            'certificado' => 'ok',
            'otro' => 'neutral',
        ],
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
        'material_spec_status' => [
            'pendiente' => 'warn',
            'autorizada' => 'ok',
            'obsoleta' => 'neutral',
        ],
        'route_flow' => [
            'completa' => 'info',
            'solo_modelo' => 'warn',
        ],
        'material_kind' => [
            'fundicion' => 'info',
            'modelo' => 'warn',
        ],
        'payment_terms' => [
            'contado' => 'ok',
            'anticipo' => 'info',
            'sin_anticipo' => 'warn',
            'credito_15' => 'ember',
            'credito_30' => 'ember',
            'credito_45' => 'ember',
            'credito_60' => 'ember',
        ],
        'fiscal_certificate_status' => [
            'vigente' => 'ok',
            'por_vencer' => 'warn',
            'vencida' => 'bad',
            'sin_constancia' => 'neutral',
        ],
        'validation_form_status' => [
            'borrador' => 'neutral',
            'generado' => 'warn',
            'firmado' => 'ok',
            'revertido' => 'warn',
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
