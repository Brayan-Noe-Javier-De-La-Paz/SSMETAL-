<?php

namespace App\Services\Catalogs;

use InvalidArgumentException;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Color;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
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

    /**
     * @return list<list<string>>
     */
    public function guideFor(string $catalog): array
    {
        return match ($catalog) {
            'clientes' => [
                ['nombre_comercial', 'Sí', 'Texto (máx. 150)', 'Nombre corto o comercial del cliente. Ej: Bombas Industriales del Norte'],
                ['razon_social', 'Opcional', 'Texto (máx. 200)', 'Razón social fiscal completa. Ej: Bombas Industriales del Norte SA de CV'],
                ['rfc', 'Opcional', '12 o 13 caracteres', 'RFC en mayúsculas sin guiones. Ej: BIN010203ABC'],
                ['correo_empresa', 'Opcional', 'Correo válido', 'Correo general o de facturación. Ej: facturacion@bombasnorte.mx'],
                ['telefono', 'Opcional', 'Teléfono', 'Teléfono principal con lada. Ej: +52 8112345678'],
                ['correo_contacto', 'Opcional', 'Correo válido', 'Correo directo del comprador o contacto. Ej: compras@bombasnorte.mx'],
                ['contacto_cargo', 'Opcional', 'Ing., Lic., C.P., etc.', 'Tratamiento o título del contacto. Ej: Ing.'],
                ['contacto_nombre', 'Opcional', 'Texto', 'Nombre completo del contacto principal. Ej: Carlos Alberto Garza'],
                ['contacto_puesto', 'Opcional', 'Texto', 'Área o puesto del contacto. Ej: Compras'],
                ['codigo_postal', 'Opcional', '5 dígitos', 'Código postal fiscal en México. Ej: 64000'],
                ['calle', 'Opcional', 'Texto', 'Nombre de la calle o avenida. Ej: Av. Industriales'],
                ['numero', 'Opcional', 'Texto', 'Número exterior/interior. Ej: 450'],
                ['colonia', 'Opcional', 'Texto', 'Colonia o parque industrial. Ej: Centro'],
                ['ciudad', 'Opcional', 'Texto', 'Ciudad o municipio. Ej: Monterrey'],
                ['estado', 'Opcional', 'Texto', 'Estado de la República. Ej: Nuevo León'],
                ['notas', 'Opcional', 'Texto', 'Indicaciones de entrega o notas comerciales. Ej: Entrega en puerta 2'],
            ],
            'materiales' => [
                ['nombre', 'Sí', 'Texto único (máx. 150)', 'Nombre oficial de la aleación o material. Ej: Hierro Gris ASTM A48 Clase 30'],
                ['tipo', 'Sí', 'fundicion | modelo', 'Indica si es aleación de fundición o material de modelo. Ej: fundicion'],
                ['grupo_carga', 'Opcional', 'hierro_gris | hierro_nodular | acero_carbon | acero_inoxidable | bronce | aluminio', 'Familia de carga para agrupar coladas en horno. Ej: hierro_gris'],
                ['descripcion', 'Opcional', 'Texto', 'Resumen técnico o norma de referencia. Ej: Aleación ferrosa estándar para fundición'],
            ],
            'productos' => [
                ['codigo_interno', 'Sí', 'Texto único (ej. B-104)', 'Código interno de la pieza (distinto de la OC). Ej: B-104'],
                ['codigo_cliente', 'Opcional', 'Texto (ej. MOD-8840)', 'Código de plano o modelo del cliente. Ej: MOD-8840'],
                ['nombre', 'Sí', 'Texto (máx. 200)', 'Nombre descriptivo de la pieza. Ej: Carcasa de bomba 8 pulgadas'],
                ['material', 'Sí', 'Nombre exacto en Catálogo', 'Debe coincidir con un material ya registrado. Ej: Hierro Gris'],
                ['peso_unitario_kg', 'Sí', 'Número decimal > 0', 'Peso neto unitario en kilogramos (usar punto decimal). Ej: 48.5'],
                ['requiere_maquinado', 'Opcional', 'Si | No', 'Indica si la pieza suele pasar por Maquinados. Ej: Si'],
            ],
            default => [],
        };
    }

    public function generateTemplateXlsx(string $catalog): string
    {
        $schema = $this->schemaFor($catalog);
        $guide = $this->guideFor($catalog);
        $path = tempnam(sys_get_temp_dir(), "ssmf_tpl_{$catalog}_").'.xlsx';

        $options = new Options;
        $colCount = count($schema['headers']);
        for ($i = 1; $i <= $colCount; $i++) {
            $options->setColumnWidth(24, $i);
        }

        $headerStyle = new Style(
            fontBold: true,
            fontSize: 11,
            fontColor: Color::WHITE,
            shouldWrapText: true,
            backgroundColor: '1E293B',
        );

        $sampleStyle = new Style(
            fontItalic: true,
            fontSize: 10,
            fontColor: '334155',
            shouldWrapText: true,
            backgroundColor: 'F1F5F9',
        );

        $bodyStyle = new Style(
            fontSize: 10,
            shouldWrapText: true,
        );

        $writer = new Writer($options);
        $writer->openToFile($path);

        // Hoja 1: Datos (lista para llenar e importar)
        $writer->getCurrentSheet()->setName('Datos');
        $writer->addRow(Row::fromValuesWithStyle($schema['headers'], $headerStyle));
        $writer->addRow(Row::fromValuesWithStyle($schema['sample'], $sampleStyle));

        // Hoja 2: Instrucciones detalladas por columna
        $guideSheet = $writer->addNewSheetAndMakeItCurrent();
        $guideSheet->setName('Instrucciones');
        $writer->addRow(Row::fromValuesWithStyle(['Columna', 'Obligatorio', 'Formato / Valores permitidos', 'Descripción y ejemplo'], $headerStyle));
        foreach ($guide as $line) {
            $writer->addRow(Row::fromValuesWithStyle($line, $bodyStyle));
        }

        $writer->close();

        return $path;
    }
}

