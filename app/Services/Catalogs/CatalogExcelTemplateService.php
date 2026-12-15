<?php

namespace App\Services\Catalogs;

use InvalidArgumentException;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

/**
 * Genera plantillas oficiales Excel (.xlsx) para carga masiva de Clientes, Materiales y Productos.
 */
class CatalogExcelTemplateService
{
    public const SUPPORTED_CATALOGS = ['clientes', 'materiales', 'productos'];

    public static function supports(string $catalog): bool
    {
        return in_array($catalog, self::SUPPORTED_CATALOGS, true);
    }

    /**
     * @return array{headers: list<string>, sample: list<int|float|string>}
     */
    public function schemaFor(string $catalog): array
    {
        return match ($catalog) {
            'clientes' => [
                'headers' => [
                    'nombre_comercial',
                    'razon_social',
                    'rfc',
                    'correo_empresa',
                    'telefono',
                    'correo_contacto',
                    'contacto_cargo',
                    'contacto_nombre',
                    'contacto_puesto',
                    'codigo_postal',
                    'calle',
                    'numero',
                    'colonia',
                    'ciudad',
                    'estado',
                    'notas',
                ],
                'sample' => [
                    'Bombas Industriales del Norte',
                    'Bombas Industriales del Norte SA de CV',
                    'BIN010203ABC',
                    'facturacion@bombasnorte.mx',
                    '+52 8112345678',
                    'compras@bombasnorte.mx',
                    'Ing.',
                    'Carlos Alberto Garza',
                    'Compras',
                    '64000',
                    'Av. Industriales',
                    '450',
                    'Centro',
                    'Monterrey',
                    'Nuevo León',
                    'Entrega en puerta 2',
                ],
            ],
            'materiales' => [
                'headers' => [
                    'nombre',
                    'tipo',
                    'grupo_carga',
                    'descripcion',
                ],
                'sample' => [
                    'Hierro Gris ASTM A48 Clase 30',
                    'fundicion',
                    'hierro_gris',
                    'Aleación ferrosa estándar para fundición',
                ],
            ],
            'productos' => [
                'headers' => [
                    'codigo_interno',
                    'codigo_cliente',
                    'nombre',
                    'material',
                    'peso_unitario_kg',
                    'requiere_maquinado',
                ],
                'sample' => [
                    'B-104',
                    'MOD-8840',
                    'Carcasa de bomba 8 pulgadas',
                    'Hierro Gris',
                    48.5,
                    'Si',
                ],
            ],
            default => throw new InvalidArgumentException("Catálogo no soportado para plantilla Excel: {$catalog}"),
        };
    }

    public function generateTemplateXlsx(string $catalog): string
    {
        $schema = $this->schemaFor($catalog);
        $path = tempnam(sys_get_temp_dir(), "ssmf_tpl_{$catalog}_").'.xlsx';

        $writer = new Writer;
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues($schema['headers']));
        $writer->addRow(Row::fromValues($schema['sample']));
        $writer->close();

        return $path;
    }
}

