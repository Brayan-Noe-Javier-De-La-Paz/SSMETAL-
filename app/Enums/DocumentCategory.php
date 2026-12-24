<?php

namespace App\Enums;

use App\Models\Client;
use App\Models\Material;
use App\Models\Order;
use App\Models\WarehouseModel;

/**
 * Fuente Única de Verdad (SSOT) para categorías documentales del disco `documents`
 * (`storage/app/DOCUMENTACION_SSMF_AND_SFM`).
 *
 * Incluye categorías activas y futuras (Producción, Logística, Proveedores) para
 * que agregar nuevos adjuntos requiera únicamente referenciar una constante aquí.
 */
enum DocumentCategory: string
{
    // 01_CLIENTES
    case CONSTANCIA_SITUACION_FISCAL = 'constancia_situacion_fiscal';
    case OPINION_CUMPLIMIENTO = 'opinion_cumplimiento';
    case CONTRATO_COMERCIAL = 'contrato_comercial';

    // 02_PEDIDOS -> 01_COMERCIAL
    case ORDEN_COMPRA_CLIENTE = 'orden_compra_cliente';
    case ORDEN_COMPRA_INTERNA = 'orden_compra_interna';
    case DIBUJO_BOSQUEJO = 'dibujo_bosquejo';

    // 02_PEDIDOS -> 02_INGENIERIA
    case PLANO = 'plano';
    case PROGRAMA = 'programa';
    case SIMULACION = 'simulacion';
    case DIBUJO_MODELO = 'dibujo_modelo';
    case HOJA_PROCESO = 'hoja_proceso';
    case FORMATO_F_ING_RDM_GENERADO = 'formato_f_ing_rdm_generado';
    case FORMATO_F_ING_RDM_FIRMADO = 'formato_f_ing_rdm_firmado';
    case FORMATO_LIBERACION_ING_GENERADO = 'formato_liberacion_ing_generado';
    case FORMATO_LIBERACION_ING_FIRMADO = 'formato_liberacion_ing_firmado';
    case FORMATO_CAR_APERTURA_ING_GENERADO = 'formato_car_apertura_ing_generado';
    case FORMATO_CAR_APERTURA_ING_FIRMADO = 'formato_car_apertura_ing_firmado';

    // 02_PEDIDOS -> 03_MODELOS_Y_ALMACEN
    case ACREDITACION_VISUAL = 'acreditacion_visual';
    case RESGUARDO_MODELO = 'resguardo_modelo';

    // 02_PEDIDOS -> 04_CALIDAD
    case FORMATO_F_CCL_RDM_GENERADO = 'formato_f_ccl_rdm_generado';
    case FORMATO_F_CCL_RDM_FIRMADO = 'formato_f_ccl_rdm_firmado';
    case FORMATO_F_CCL_LDM_GENERADO = 'formato_f_ccl_ldm_generado';
    case FORMATO_F_CCL_LDM_FIRMADO = 'formato_f_ccl_ldm_firmado';
    case FORMATO_F_CCL_MTL_GENERADO = 'formato_f_ccl_mtl_generado';
    case FORMATO_F_CCL_MTL_FIRMADO = 'formato_f_ccl_mtl_firmado';
    case FORMATO_F_CCL_RRI_GENERADO = 'formato_f_ccl_rri_generado';
    case FORMATO_F_CCL_RRI_FIRMADO = 'formato_f_ccl_rri_firmado';
    case FORMATO_LIBERACION_GENERADO = 'formato_liberacion_generado';
    case FORMATO_LIBERACION_FIRMADO = 'formato_liberacion_firmado';
    case EVIDENCIA_CAR = 'evidencia_car';
    case FORMATO_CAR_GENERADO = 'formato_car_generado';
    case FORMATO_CAR_FIRMADO = 'formato_car_firmado';
    case FORMATO_CAR_APERTURA_GENERADO = 'formato_car_apertura_generado';
    case FORMATO_CAR_APERTURA_FIRMADO = 'formato_car_apertura_firmado';
    case CERTIFICADO = 'certificado';

    // 02_PEDIDOS -> 05_PRODUCCION (Futuro)
    case LABORATORIO_COLADA = 'laboratorio_colada';
    case EVIDENCIA_PROCESO = 'evidencia_proceso';

    // 02_PEDIDOS -> 06_LOGISTICA (Futuro)
    case REMISION_EMBARQUE = 'remision_embarque';
    case EVIDENCIA_ENTREGA = 'evidencia_entrega';

    // 03_CATALOGOS -> MATERIALES
    case ESPECIFICACION_MATERIAL = 'especificacion';
    case CERTIFICADO_PROVEEDOR = 'certificado_proveedor';

    // 03_CATALOGOS -> MODELOS
    case FOTO_MODELO = 'foto_modelo';
    case PLANO_BASE_MODELO = 'plano_base';
    case MANTENIMIENTO_MODELO = 'mantenimiento_modelo';

    // 04_PROVEEDORES (Futuro)
    case PROVEEDOR_FISCAL = 'proveedor_fiscal';
    case PROVEEDOR_ORDEN_COMPRA = 'proveedor_orden_compra';

    // Genérico
    case OTRO = 'otro';

    /**
     * Subcarpeta relativa dentro de la raíz de la entidad.
     */
    public function relativeDirectoryFor(string $entityType): string
    {
        if ($entityType === Client::class) {
            return match ($this) {
                self::CONSTANCIA_SITUACION_FISCAL, self::OPINION_CUMPLIMIENTO => 'FISCAL',
                self::CONTRATO_COMERCIAL => 'COMERCIAL',
                default => 'COMERCIAL',
            };
        }

        if ($entityType === Material::class) {
            return match ($this) {
                self::ESPECIFICACION_MATERIAL => 'ESPECIFICACIONES',
                self::CERTIFICADO, self::CERTIFICADO_PROVEEDOR => 'CERTIFICADOS',
                default => 'ESPECIFICACIONES',
            };
        }

        if ($entityType === WarehouseModel::class) {
            return match ($this) {
                self::FOTO_MODELO, self::ACREDITACION_VISUAL => 'FOTOS',
                self::PLANO_BASE_MODELO, self::PLANO, self::DIBUJO_MODELO, self::DIBUJO_BOSQUEJO => 'PLANOS_BASE',
                self::MANTENIMIENTO_MODELO => 'MANTENIMIENTO',
                default => 'FOTOS',
            };
        }

        if ($entityType === 'proveedor') {
            return match ($this) {
                self::PROVEEDOR_FISCAL, self::CONSTANCIA_SITUACION_FISCAL => 'FISCAL',
                self::PROVEEDOR_ORDEN_COMPRA => 'ORDENES_COMPRA',
                default => 'ORDENES_COMPRA',
            };
        }

        // Order::class (y por defecto)
        return match ($this) {
            // 01_COMERCIAL
            self::ORDEN_COMPRA_CLIENTE => '01_COMERCIAL/OC_CLIENTE',
            self::ORDEN_COMPRA_INTERNA => '01_COMERCIAL/OC_INTERNA',
            self::DIBUJO_BOSQUEJO => '01_COMERCIAL/BOSQUEJOS',

            // 02_INGENIERIA
            self::PLANO, self::PROGRAMA, self::SIMULACION => '02_INGENIERIA/PLANOS_TECNICOS',
            self::DIBUJO_MODELO => '02_INGENIERIA/DIBUJO_MODELO',
            self::HOJA_PROCESO => '02_INGENIERIA/HOJAS_PROCESO',
            self::FORMATO_F_ING_RDM_GENERADO => '02_INGENIERIA/F_ING_RDM/GENERADOS',
            self::FORMATO_F_ING_RDM_FIRMADO => '02_INGENIERIA/F_ING_RDM/FIRMADOS',
            self::FORMATO_LIBERACION_ING_GENERADO => '02_INGENIERIA/LIBERACIONES/GENERADOS',
            self::FORMATO_LIBERACION_ING_FIRMADO => '02_INGENIERIA/LIBERACIONES/FIRMADOS',
            self::FORMATO_CAR_APERTURA_ING_GENERADO,
            self::FORMATO_CAR_APERTURA_ING_FIRMADO => '02_INGENIERIA/CAR_SCAR',

            // 03_MODELOS_Y_ALMACEN
            self::ACREDITACION_VISUAL => '03_MODELOS_Y_ALMACEN/ACREDITACION_VISUAL',
            self::RESGUARDO_MODELO => '03_MODELOS_Y_ALMACEN/RESGUARDOS',

            // 04_CALIDAD
            self::FORMATO_F_CCL_RDM_GENERADO => '04_CALIDAD/F_CCL_RDM/GENERADOS',
            self::FORMATO_F_CCL_RDM_FIRMADO => '04_CALIDAD/F_CCL_RDM/FIRMADOS',
            self::FORMATO_F_CCL_LDM_GENERADO => '04_CALIDAD/F_CCL_LDM/GENERADOS',
            self::FORMATO_F_CCL_LDM_FIRMADO => '04_CALIDAD/F_CCL_LDM/FIRMADOS',
            self::FORMATO_F_CCL_MTL_GENERADO => '04_CALIDAD/F_CCL_MTL/GENERADOS',
            self::FORMATO_F_CCL_MTL_FIRMADO => '04_CALIDAD/F_CCL_MTL/FIRMADOS',
            self::FORMATO_F_CCL_RRI_GENERADO => '04_CALIDAD/F_CCL_RRI/GENERADOS',
            self::FORMATO_F_CCL_RRI_FIRMADO => '04_CALIDAD/F_CCL_RRI/FIRMADOS',
            self::FORMATO_LIBERACION_GENERADO => '04_CALIDAD/LIBERACIONES/GENERADOS',
            self::FORMATO_LIBERACION_FIRMADO => '04_CALIDAD/LIBERACIONES/FIRMADOS',
            self::EVIDENCIA_CAR,
            self::FORMATO_CAR_GENERADO,
            self::FORMATO_CAR_FIRMADO,
            self::FORMATO_CAR_APERTURA_GENERADO,
            self::FORMATO_CAR_APERTURA_FIRMADO => '04_CALIDAD/CAR_SCAR',
            self::CERTIFICADO => '04_CALIDAD/CERTIFICADOS',

            // 05_PRODUCCION (Futuro)
            self::LABORATORIO_COLADA => '05_PRODUCCION/LABORATORIO',
            self::EVIDENCIA_PROCESO => '05_PRODUCCION/EVIDENCIAS_PROCESO',

            // 06_LOGISTICA (Futuro)
            self::REMISION_EMBARQUE => '06_LOGISTICA/REMISIONES',
            self::EVIDENCIA_ENTREGA => '06_LOGISTICA/EVIDENCIA_ENTREGA',

            default => $entityType === Order::class ? '04_CALIDAD/CERTIFICADOS' : 'GENERAL',
        };
    }

    /**
     * Etiqueta corta ASCII para el nombre de archivo de auditoría (`{TIPO_DOC}`).
     */
    public function shortCode(): string
    {
        return match ($this) {
            self::CONSTANCIA_SITUACION_FISCAL => 'CSF',
            self::OPINION_CUMPLIMIENTO => 'OPINION-SAT',
            self::CONTRATO_COMERCIAL => 'CONTRATO',
            self::ORDEN_COMPRA_CLIENTE => 'OC-CLIENTE',
            self::ORDEN_COMPRA_INTERNA => 'OC-INTERNA',
            self::DIBUJO_BOSQUEJO => 'BOSQUEJO',
            self::PLANO => 'PLANO',
            self::PROGRAMA => 'PROGRAMA',
            self::SIMULACION => 'SIMULACION',
            self::DIBUJO_MODELO => 'DIBUJO-MODELO',
            self::HOJA_PROCESO => 'HOJA-PROCESO',
            self::FORMATO_F_ING_RDM_GENERADO => 'F-ING-RDM',
            self::FORMATO_F_ING_RDM_FIRMADO => 'F-ING-RDM-FIRMADO',
            self::FORMATO_LIBERACION_ING_GENERADO => 'ACTA-LIB-ING',
            self::FORMATO_LIBERACION_ING_FIRMADO => 'ACTA-LIB-ING-FIRMADA',
            self::FORMATO_CAR_APERTURA_ING_GENERADO => 'CAR-APERTURA-ING',
            self::FORMATO_CAR_APERTURA_ING_FIRMADO => 'CAR-APERTURA-ING-FIRMADO',
            self::ACREDITACION_VISUAL => 'ACRED-VISUAL',
            self::RESGUARDO_MODELO => 'RESGUARDO',
            self::FORMATO_F_CCL_RDM_GENERADO => 'F-CCL-RDM',
            self::FORMATO_F_CCL_RDM_FIRMADO => 'F-CCL-RDM-FIRMADO',
            self::FORMATO_F_CCL_LDM_GENERADO => 'F-CCL-LDM',
            self::FORMATO_F_CCL_LDM_FIRMADO => 'F-CCL-LDM-FIRMADO',
            self::FORMATO_F_CCL_MTL_GENERADO => 'F-CCL-MTL',
            self::FORMATO_F_CCL_MTL_FIRMADO => 'F-CCL-MTL-FIRMADO',
            self::FORMATO_F_CCL_RRI_GENERADO => 'F-CCL-RRI',
            self::FORMATO_F_CCL_RRI_FIRMADO => 'F-CCL-RRI-FIRMADO',
            self::FORMATO_LIBERACION_GENERADO => 'ACTA-LIB',
            self::FORMATO_LIBERACION_FIRMADO => 'ACTA-LIB-FIRMADA',
            self::EVIDENCIA_CAR => 'EVIDENCIA-CAR',
            self::FORMATO_CAR_GENERADO => 'CAR-SCAR',
            self::FORMATO_CAR_FIRMADO => 'CAR-SCAR-FIRMADO',
            self::FORMATO_CAR_APERTURA_GENERADO => 'CAR-APERTURA',
            self::FORMATO_CAR_APERTURA_FIRMADO => 'CAR-APERTURA-FIRMADO',
            self::CERTIFICADO => 'CERTIFICADO',
            self::LABORATORIO_COLADA => 'LAB-COLADA',
            self::EVIDENCIA_PROCESO => 'EVID-PROCESO',
            self::REMISION_EMBARQUE => 'REMISION',
            self::EVIDENCIA_ENTREGA => 'EVID-ENTREGA',
            self::ESPECIFICACION_MATERIAL => 'ESPEC-MAT',
            self::CERTIFICADO_PROVEEDOR => 'CERT-PROV',
            self::FOTO_MODELO => 'FOTO-MOD',
            self::PLANO_BASE_MODELO => 'PLANO-MOD',
            self::MANTENIMIENTO_MODELO => 'MANT-MOD',
            self::PROVEEDOR_FISCAL => 'PROV-CSF',
            self::PROVEEDOR_ORDEN_COMPRA => 'PROV-OC',
            self::OTRO => 'DOC',
        };
    }

    public function isCarScoped(): bool
    {
        return in_array($this, [
            self::EVIDENCIA_CAR,
            self::FORMATO_CAR_GENERADO,
            self::FORMATO_CAR_FIRMADO,
            self::FORMATO_CAR_APERTURA_GENERADO,
            self::FORMATO_CAR_APERTURA_FIRMADO,
            self::FORMATO_CAR_APERTURA_ING_GENERADO,
            self::FORMATO_CAR_APERTURA_ING_FIRMADO,
        ], true);
    }

    /** @return list<string> */
    public static function allValues(): array
    {
        return array_map(static fn (self $c): string => $c->value, self::cases());
    }
}

