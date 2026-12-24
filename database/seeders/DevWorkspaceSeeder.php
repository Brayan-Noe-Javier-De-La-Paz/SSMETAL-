<?php

namespace Database\Seeders;

use App\Models\CastingLevel;
use App\Models\Client;
use App\Models\Company;
use App\Models\Material;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\WarehouseModel;
use App\Services\Planning\OrderIntakeService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Siembra el entorno completo de pruebas/desarrollo:
 * - Un usuario activo por cada perfil del sistema (13 perfiles)
 * - Catálogo completo de clientes, productos y modelos de almacén
 * - Pedidos recién dados de alta en Flujo de modelos SIN dibujos ni fotos
 *   para probar el flujo operativo paso a paso.
 */
class DevWorkspaceSeeder extends Seeder
{
    public const DEFAULT_PASSWORD = 'Ssmf2026!Acceso';

    public function run(): void
    {
        $ssmf = Company::query()->where('codigo', 'SSMF')->firstOrFail();
        $sfs = Company::query()->where('codigo', 'SFS')->firstOrFail();

        $users = $this->seedUsers($ssmf, $sfs);
        $clients = $this->seedClients();
        $products = $this->seedProducts();
        $this->seedWarehouseModels($clients, $products);

        if (Order::query()->count() === 0) {
            $this->seedInitialOrders($ssmf, $sfs, $users['ventas'], $clients, $products);
        }
    }

    /** @return array<string, User> */
    private function seedUsers(Company $ssmf, Company $sfs): array
    {
        $hash = Hash::make(self::DEFAULT_PASSWORD);

        $profiles = [
            ['usuario' => 'admin', 'titulo' => 'Ing.', 'nombres' => 'Alejandro', 'paterno' => 'Vázquez', 'materno' => 'Rojas', 'puesto' => 'Administrador Master', 'perfil' => 'master', 'empresa' => $ssmf],
            ['usuario' => 'administrador', 'titulo' => 'Lic.', 'nombres' => 'Laura', 'paterno' => 'Méndez', 'materno' => 'Cano', 'puesto' => 'Administración General', 'perfil' => 'administrador', 'empresa' => $ssmf],
            ['usuario' => 'direccion', 'titulo' => 'Ing.', 'nombres' => 'Roberto', 'paterno' => 'Salazar', 'materno' => 'Peña', 'puesto' => 'Director de Operaciones', 'perfil' => 'direccion', 'empresa' => $ssmf],
            ['usuario' => 'ventas', 'titulo' => 'Lic.', 'nombres' => 'Mariana', 'paterno' => 'Torres', 'materno' => 'Díaz', 'puesto' => 'Ejecutiva Comercial', 'perfil' => 'ventas', 'empresa' => $sfs],
            ['usuario' => 'compras', 'titulo' => 'Lic.', 'nombres' => 'Carlos', 'paterno' => 'Navarro', 'materno' => 'Silva', 'puesto' => 'Coordinador de Compras', 'perfil' => 'compras', 'empresa' => $ssmf],
            ['usuario' => 'almacen', 'titulo' => 'C.', 'nombres' => 'Jorge', 'paterno' => 'Castillo', 'materno' => 'Ramos', 'puesto' => 'Encargado de Almacén', 'perfil' => 'almacen', 'empresa' => $ssmf],
            ['usuario' => 'ingenieria', 'titulo' => 'Ing.', 'nombres' => 'Diego', 'paterno' => 'Ramírez', 'materno' => 'Ortiz', 'puesto' => 'Ingeniero de Modelos', 'perfil' => 'ingenieria', 'empresa' => $sfs],
            ['usuario' => 'produccion', 'titulo' => 'Ing.', 'nombres' => 'Héctor', 'paterno' => 'Vargas', 'materno' => 'Luna', 'puesto' => 'Jefe de Producción', 'perfil' => 'produccion', 'empresa' => $ssmf],
            ['usuario' => 'supervisor', 'titulo' => 'Téc.', 'nombres' => 'Luis', 'paterno' => 'Morales', 'materno' => 'Cruz', 'puesto' => 'Supervisor de Piso', 'perfil' => 'supervisor', 'empresa' => $ssmf],
            ['usuario' => 'operador', 'titulo' => 'Téc.', 'nombres' => 'Miguel Ángel', 'paterno' => 'Cruz', 'materno' => 'Flores', 'puesto' => 'Operador de Fundición', 'perfil' => 'operador', 'empresa' => $ssmf],
            ['usuario' => 'calidad', 'titulo' => 'Ing.', 'nombres' => 'Sofía', 'paterno' => 'Herrera', 'materno' => 'Gómez', 'puesto' => 'Control de Calidad', 'perfil' => 'calidad', 'empresa' => $sfs],
            ['usuario' => 'maquinados', 'titulo' => 'Téc.', 'nombres' => 'Ricardo', 'paterno' => 'Delgado', 'materno' => 'Vega', 'puesto' => 'Especialista CNC', 'perfil' => 'maquinados', 'empresa' => $sfs],
            ['usuario' => 'consulta', 'titulo' => 'Lic.', 'nombres' => 'Valeria', 'paterno' => 'Ortiz', 'materno' => 'Reyes', 'puesto' => 'Analista de Consulta', 'perfil' => 'consulta', 'empresa' => $ssmf],
        ];

        $result = [];
        foreach ($profiles as $row) {
            $fullName = User::composeFullName($row['titulo'], $row['nombres'], $row['paterno'], $row['materno']);

            $result[$row['perfil']] = User::query()->firstOrCreate(
                ['usuario' => $row['usuario']],
                [
                    'titulo' => $row['titulo'],
                    'nombres' => $row['nombres'],
                    'apellido_paterno' => $row['paterno'],
                    'apellido_materno' => $row['materno'],
                    'puesto' => $row['puesto'],
                    'nombre' => $fullName,
                    'correo' => $row['usuario'].'@ssmf.local',
                    'contrasena' => $hash,
                    'empresa_id' => $row['empresa']->id,
                    'perfil' => $row['perfil'],
                    'activo' => true,
                    'modo_piso' => $row['perfil'] === 'operador',
                ],
            );
        }

        return $result;
    }

    /** @return array<string, Client> */
    private function seedClients(): array
    {
        $today = CarbonImmutable::today();

        $rows = [
            'valvulas' => [
                'nombre' => 'Válvulas Industriales del Norte',
                'razon_social' => 'VÁLVULAS INDUSTRIALES DEL NORTE S.A. DE C.V.',
                'rfc' => 'VIN980412AB1',
                'uso_cfdi' => 'G01',
                'correo_empresa' => 'compras@valvulasnorte.mx',
                'contacto_titulo' => 'Ing.',
                'contacto_nombres' => 'Fernando',
                'contacto_apellido_paterno' => 'Gutiérrez',
                'contacto_apellido_materno' => 'Ríos',
                'contacto_puesto' => 'Gerente de Compras',
                'telefono' => '81 8340 2210',
                'ciudad_estado' => 'Monterrey, Nuevo León',
                'condiciones_pago' => 'Crédito 30 días',
                'fecha_constancia_fiscal' => $today->subDays(20)->toDateString(),
            ],
            'minera' => [
                'nombre' => 'Minera Sierra Alta',
                'razon_social' => 'OPERADORA MINERA SIERRA ALTA S.A. DE C.V.',
                'rfc' => 'OMS051123CD4',
                'uso_cfdi' => 'G03',
                'correo_empresa' => 'abastecimiento@sierraalta.mx',
                'contacto_titulo' => 'Ing.',
                'contacto_nombres' => 'Patricia',
                'contacto_apellido_paterno' => 'Lozano',
                'contacto_apellido_materno' => 'Vega',
                'contacto_puesto' => 'Coordinadora de Mantenimiento',
                'telefono' => '492 925 8840',
                'ciudad_estado' => 'Zacatecas, Zacatecas',
                'condiciones_pago' => '50 % anticipo / 50 % contra entrega',
                'fecha_constancia_fiscal' => $today->subDays(35)->toDateString(),
            ],
            'bombas' => [
                'nombre' => 'Bombas y Turbinas Bajío',
                'razon_social' => 'BOMBAS Y TURBINAS DEL BAJÍO S. DE R.L. DE C.V.',
                'rfc' => 'BTB110819EF7',
                'uso_cfdi' => 'G01',
                'correo_empresa' => 'ingenieria@bombasbajio.com',
                'contacto_titulo' => 'Ing.',
                'contacto_nombres' => 'Arturo',
                'contacto_apellido_paterno' => 'Medina',
                'contacto_apellido_materno' => 'Solís',
                'contacto_puesto' => 'Jefe de Ingeniería de Producto',
                'telefono' => '442 218 4500',
                'ciudad_estado' => 'Querétaro, Querétaro',
                'condiciones_pago' => 'Crédito 45 días',
                'fecha_constancia_fiscal' => $today->subDays(12)->toDateString(),
            ],
            'maquinaria' => [
                'nombre' => 'Maquinaria Pesada Saltillo',
                'razon_social' => 'MAQUINARIA PESADA DE SALTILLO S.A. DE C.V.',
                'rfc' => 'MPS030228GH9',
                'uso_cfdi' => 'G01',
                'correo_empresa' => 'ordenes@maquinariasaltillo.mx',
                'contacto_titulo' => 'Lic.',
                'contacto_nombres' => 'Claudia',
                'contacto_apellido_paterno' => 'Ibarra',
                'contacto_apellido_materno' => 'Peña',
                'contacto_puesto' => 'Compradora Senior',
                'telefono' => '844 415 9030',
                'ciudad_estado' => 'Saltillo, Coahuila',
                'condiciones_pago' => 'Crédito 30 días',
                'fecha_constancia_fiscal' => $today->subDays(45)->toDateString(),
            ],
            'energia' => [
                'nombre' => 'Sistemas Energéticos Tampico',
                'razon_social' => 'SISTEMAS ENERGÉTICOS DEL GOLFO S.A. DE C.V.',
                'rfc' => 'SEG140705JK2',
                'uso_cfdi' => 'G03',
                'correo_empresa' => 'licitaciones@senergolfo.mx',
                'contacto_titulo' => 'Ing.',
                'contacto_nombres' => 'Eduardo',
                'contacto_apellido_paterno' => 'Cisneros',
                'contacto_apellido_materno' => 'Luna',
                'contacto_puesto' => 'Superintendente de Planta',
                'telefono' => '833 219 7700',
                'ciudad_estado' => 'Tampico, Tamaulipas',
                'condiciones_pago' => 'Contado',
                'fecha_constancia_fiscal' => $today->subDays(10)->toDateString(),
            ],
            'ferroviaria' => [
                'nombre' => 'Componentes Ferroviarios Potosí',
                'razon_social' => 'COMPONENTES FERROVIARIOS DE SAN LUIS S.A. DE C.V.',
                'rfc' => 'CFS090915LM5',
                'uso_cfdi' => 'G01',
                'correo_empresa' => 'suministros@ferropotosi.mx',
                'contacto_titulo' => 'Ing.',
                'contacto_nombres' => 'Raúl',
                'contacto_apellido_paterno' => 'Espinoza',
                'contacto_apellido_materno' => 'Campos',
                'contacto_puesto' => 'Director de Operaciones',
                'telefono' => '444 824 3310',
                'ciudad_estado' => 'San Luis Potosí, San Luis Potosí',
                'condiciones_pago' => 'Crédito 60 días',
                'fecha_constancia_fiscal' => $today->subDays(28)->toDateString(),
            ],
        ];

        $result = [];
        foreach ($rows as $key => $data) {
            $data['contacto_nombre'] = Client::composeContactFullName(
                $data['contacto_titulo'],
                $data['contacto_nombres'],
                $data['contacto_apellido_paterno'],
                $data['contacto_apellido_materno'],
            );
            $data['correo'] = $data['correo_empresa'];

            $result[$key] = Client::query()->firstOrCreate(
                ['nombre' => $data['nombre']],
                $data,
            );
        }

        return $result;
    }

    /** @return array<string, Product> */
    private function seedProducts(): array
    {
        $mat = fn (string $name): int => (int) Material::query()->where('nombre', $name)->value('id');

        $rows = [
            'cuerpo_valvula' => ['cod' => 'PRD-VLV-001', 'cli' => 'VIN-WCB-6IN', 'nombre' => 'Cuerpo de Válvula Compuerta 6" Clase 300', 'mat' => 'Acero al Carbón ASTM A216 WCB', 'kg' => 68.500, 'maq' => true],
            'bonete_valvula' => ['cod' => 'PRD-VLV-002', 'cli' => 'VIN-BON-6IN', 'nombre' => 'Bonete de Válvula Compuerta 6" Brida RF', 'mat' => 'Acero al Carbón ASTM A216 WCB', 'kg' => 24.200, 'maq' => true],
            'impulsor_316' => ['cod' => 'PRD-BMB-010', 'cli' => 'BTB-IMP-316', 'nombre' => 'Impulsor Cerrado de Bomba Centrífuga 14"', 'mat' => 'Acero Inoxidable 316 (CF8M)', 'kg' => 42.750, 'maq' => true],
            'carcasa_voluta' => ['cod' => 'PRD-BMB-011', 'cli' => 'BTB-VOL-14', 'nombre' => 'Carcasa Voluta de Bomba de Proceso', 'mat' => 'Acero Inoxidable 304 (CF8)', 'kg' => 115.000, 'maq' => true],
            'mandibula_minera' => ['cod' => 'PRD-MIN-020', 'cli' => 'MSA-MND-42', 'nombre' => 'Mandíbula Móvil Trituradora Primaria 42x48', 'mat' => 'Acero al Manganeso ASTM A128', 'kg' => 285.000, 'maq' => false],
            'coraza_molino' => ['cod' => 'PRD-MIN-021', 'cli' => 'MSA-CRZ-18', 'nombre' => 'Coraza de Descarga para Molino de Bolas', 'mat' => 'Hierro Blanco Alto Cromo (ASTM A532)', 'kg' => 148.400, 'maq' => false],
            'soporte_chasis' => ['cod' => 'PRD-MAQ-030', 'cli' => 'MPS-SOP-80', 'nombre' => 'Soporte Estructural de Suspensión Trasera', 'mat' => 'Hierro Nodular 80-55-06', 'kg' => 54.000, 'maq' => true],
            'tapa_reductor' => ['cod' => 'PRD-MAQ-031', 'cli' => 'MPS-TAP-30', 'nombre' => 'Tapa de Caja Reductora Industrial', 'mat' => 'Hierro Gris Clase 30 (ASTM A48)', 'kg' => 36.800, 'maq' => true],
            'brida_alta_p' => ['cod' => 'PRD-ENE-040', 'cli' => 'SEG-BRD-12', 'nombre' => 'Brida Ciega Especial 12" Alta Presión', 'mat' => 'Acero Baja Aleación ASTM A487 4C', 'kg' => 92.300, 'maq' => true],
            'zapata_freno' => ['cod' => 'PRD-FER-050', 'cli' => 'CFS-ZAP-65', 'nombre' => 'Portazapata de Freno Ferroviario', 'mat' => 'Hierro Nodular 65-45-12', 'kg' => 31.600, 'maq' => false],
            'modelo_valvula' => ['cod' => 'MOD-MAD-001', 'cli' => 'MOD-VIN-06', 'nombre' => 'Modelo de Madera con Caja de Corazón Válvula 6"', 'mat' => 'Madera Caoba / Cedro', 'kg' => 0.000, 'maq' => false],
            'modelo_impulsor' => ['cod' => 'MOD-RES-002', 'cli' => 'MOD-BTB-14', 'nombre' => 'Modelo en Resina Poliuretano para Impulsor 14"', 'mat' => 'Resina / Poliuretano', 'kg' => 0.000, 'maq' => false],
            'modelo_soporte' => ['cod' => 'MOD-ALU-003', 'cli' => 'MOD-MPS-80', 'nombre' => 'Placa Modelo en Aluminio Soporte Suspensión', 'mat' => 'Aluminio (Modelo)', 'kg' => 0.000, 'maq' => false],
        ];

        $result = [];
        foreach ($rows as $key => $row) {
            $result[$key] = Product::query()->firstOrCreate(
                [
                    'codigo_interno' => $row['cod'],
                    'nombre' => $row['nombre'],
                    'material_id' => $mat($row['mat']),
                ],
                [
                    'codigo_cliente' => $row['cli'],
                    'peso_unitario_kg' => $row['kg'],
                    'requiere_maquinado' => $row['maq'],
                ],
            );
        }

        return $result;
    }

    /**
     * @param  array<string, Client>  $clients
     * @param  array<string, Product>  $products
     */
    private function seedWarehouseModels(array $clients, array $products): void
    {
        $rows = [
            ['cod' => 'ALM-MOD-001', 'nombre' => 'Modelo Cuerpo Válvula 6" Rev. B', 'cli' => 'valvulas', 'prd' => 'cuerpo_valvula', 'prop' => 'cliente', 'zona' => 'Nave A', 'estante' => 'E-01', 'repisa' => 'R-02'],
            ['cod' => 'ALM-MOD-002', 'nombre' => 'Modelo Mandíbula Trituradora 42x48', 'cli' => 'minera', 'prd' => 'mandibula_minera', 'prop' => 'propio', 'zona' => 'Nave A', 'estante' => 'E-03', 'repisa' => 'R-01'],
            ['cod' => 'ALM-MOD-003', 'nombre' => 'Modelo Impulsor 14" con Cajas', 'cli' => 'bombas', 'prd' => 'impulsor_316', 'prop' => 'cliente', 'zona' => 'Nave B', 'estante' => 'E-02', 'repisa' => 'R-03'],
            ['cod' => 'ALM-MOD-004', 'nombre' => 'Placa Modelo Tapa Reductora', 'cli' => 'maquinaria', 'prd' => 'tapa_reductor', 'prop' => 'cliente', 'zona' => 'Nave B', 'estante' => 'E-04', 'repisa' => 'R-01'],
        ];

        foreach ($rows as $row) {
            WarehouseModel::query()->firstOrCreate(
                ['codigo_interno' => $row['cod']],
                [
                    'nombre' => $row['nombre'],
                    'cliente_id' => $clients[$row['cli']]->id,
                    'producto_id' => $products[$row['prd']]->id,
                    'propiedad' => $row['prop'],
                    'estado' => 'en_resguardo',
                    'zona' => $row['zona'],
                    'estante' => $row['estante'],
                    'repisa' => $row['repisa'],
                    'descripcion_ubicacion' => "{$row['zona']} · Estante {$row['estante']} · Repisa {$row['repisa']}",
                ],
            );
        }
    }

    /**
     * Crea pedidos en todas las variantes del flujo justo en la etapa siguiente a "Nuevo pedido"
     * (Flujo de modelos), sin dibujos ni fotos adjuntas para probar su carga paso a paso.
     *
     * @param  array<string, Client>  $clients
     * @param  array<string, Product>  $products
     */
    private function seedInitialOrders(
        Company $ssmf,
        Company $sfs,
        User $salesUser,
        array $clients,
        array $products,
    ): void {
        /** @var OrderIntakeService $intake */
        $intake = app(OrderIntakeService::class);

        $level1 = (int) CastingLevel::query()->where('nivel', 1)->value('id');
        $level2 = (int) CastingLevel::query()->where('nivel', 2)->value('id');
        $level3 = (int) CastingLevel::query()->where('nivel', 3)->value('id');
        $today = CarbonImmutable::today();

        $cases = [
            // 1. SSMF · Fundición · Fabricar modelo nuevo (sin_modelo) · Proyecto nuevo · Con maquinado
            [
                'modo_compra' => 'nueva',
                'po_empresa_id' => $ssmf->id,
                'po_cliente_id' => $clients['valvulas']->id,
                'po_numero_interno' => 'OC-SSMF-2026-001',
                'po_numero_externo' => 'PO-VIN-88410',
                'po_fecha_compra' => $today->toDateString(),
                'po_fecha_compromiso' => $today->addDays(35)->toDateString(),
                'tipo_pedido' => 'fundicion',
                'flujo_entrada' => 'sin_modelo',
                'es_proyecto_nuevo' => true,
                'producto_id' => $products['cuerpo_valvula']->id,
                'material_id' => $products['cuerpo_valvula']->material_id,
                'nivel_fundicion_id' => $level2,
                'cantidad' => 12,
                'peso_unitario_kg' => 68.5,
                'requiere_maquinado' => true,
                'tipo_pago' => 'anticipo',
                'monto_total' => 245000.00,
                'monto_anticipo' => 122500.00,
                'fecha_proximo_pago' => $today->addDays(30)->toDateString(),
                'observaciones' => 'Pedido inicial sin dibujo adjunto; pendiente cargar plano en Flujo de modelos.',
            ],
            // 2. SSMF · Fundición · Modelo entregado por cliente (con_modelo) · Repetitiva · Sin maquinado
            [
                'modo_compra' => 'nueva',
                'po_empresa_id' => $ssmf->id,
                'po_cliente_id' => $clients['minera']->id,
                'po_numero_interno' => 'OC-SSMF-2026-002',
                'po_numero_externo' => 'PO-MSA-4412',
                'po_fecha_compra' => $today->toDateString(),
                'po_fecha_compromiso' => $today->addDays(28)->toDateString(),
                'tipo_pedido' => 'fundicion',
                'flujo_entrada' => 'con_modelo',
                'es_proyecto_nuevo' => false,
                'producto_id' => $products['mandibula_minera']->id,
                'material_id' => $products['mandibula_minera']->material_id,
                'nivel_fundicion_id' => $level3,
                'cantidad' => 6,
                'peso_unitario_kg' => 285.0,
                'requiere_maquinado' => false,
                'tipo_pago' => 'credito_30',
                'monto_total' => 318000.00,
                'monto_anticipo' => 0,
                'fecha_proximo_pago' => $today->addDays(30)->toDateString(),
                'observaciones' => 'Cliente enviará modelo físico; pendiente acreditación visual y plano en Flujo de modelos.',
            ],
            // 3. SFS · Fundición · Fabricar modelo nuevo (sin_modelo) · Proyecto nuevo · Con maquinado
            [
                'modo_compra' => 'nueva',
                'po_empresa_id' => $sfs->id,
                'po_cliente_id' => $clients['bombas']->id,
                'po_numero_interno' => 'OC-SFS-2026-003',
                'po_numero_externo' => 'PO-BTB-7719',
                'po_fecha_compra' => $today->toDateString(),
                'po_fecha_compromiso' => $today->addDays(40)->toDateString(),
                'tipo_pedido' => 'fundicion',
                'flujo_entrada' => 'sin_modelo',
                'es_proyecto_nuevo' => true,
                'producto_id' => $products['impulsor_316']->id,
                'material_id' => $products['impulsor_316']->material_id,
                'nivel_fundicion_id' => $level1,
                'cantidad' => 10,
                'peso_unitario_kg' => 42.75,
                'requiere_maquinado' => true,
                'tipo_pago' => 'anticipo',
                'monto_total' => 198500.00,
                'monto_anticipo' => 99250.00,
                'fecha_proximo_pago' => $today->addDays(35)->toDateString(),
                'observaciones' => 'Impulsor inoxidable nivel 1; pendiente cargar dibujo técnico en Flujo de modelos.',
            ],
            // 4. SFS · Fundición · Modelo entregado por cliente (con_modelo) · Repetitiva · Con maquinado
            [
                'modo_compra' => 'nueva',
                'po_empresa_id' => $sfs->id,
                'po_cliente_id' => $clients['maquinaria']->id,
                'po_numero_interno' => 'OC-SFS-2026-004',
                'po_numero_externo' => 'PO-MPS-3098',
                'po_fecha_compra' => $today->toDateString(),
                'po_fecha_compromiso' => $today->addDays(25)->toDateString(),
                'tipo_pedido' => 'fundicion',
                'flujo_entrada' => 'con_modelo',
                'es_proyecto_nuevo' => false,
                'producto_id' => $products['soporte_chasis']->id,
                'material_id' => $products['soporte_chasis']->material_id,
                'nivel_fundicion_id' => $level3,
                'cantidad' => 20,
                'peso_unitario_kg' => 54.0,
                'requiere_maquinado' => true,
                'tipo_pago' => 'credito_30',
                'monto_total' => 176000.00,
                'monto_anticipo' => 0,
                'fecha_proximo_pago' => $today->addDays(30)->toDateString(),
                'observaciones' => 'Hierro nodular con modelo del cliente; pendiente subir foto de acreditación.',
            ],
            // 5. SSMF · Solo Modelo (PM · ruta corta solo_modelo)
            [
                'modo_compra' => 'nueva',
                'po_empresa_id' => $ssmf->id,
                'po_cliente_id' => $clients['energia']->id,
                'po_numero_interno' => 'OC-SSMF-2026-005',
                'po_numero_externo' => 'PO-SEG-1204',
                'po_fecha_compra' => $today->toDateString(),
                'po_fecha_compromiso' => $today->addDays(18)->toDateString(),
                'tipo_pedido' => 'modelo',
                'flujo_entrada' => 'sin_modelo',
                'es_proyecto_nuevo' => true,
                'producto_id' => $products['modelo_valvula']->id,
                'material_id' => $products['modelo_valvula']->material_id,
                'nivel_fundicion_id' => null,
                'cantidad' => 1,
                'peso_unitario_kg' => 0,
                'requiere_maquinado' => false,
                'tipo_pago' => 'contado',
                'monto_total' => 42000.00,
                'monto_anticipo' => 42000.00,
                'observaciones' => 'Fabricación exclusiva de modelo en madera; pendiente cargar dibujo en Flujo de modelos.',
            ],
            // 6. SFS · Solo Modelo (PM · ruta corta solo_modelo)
            [
                'modo_compra' => 'nueva',
                'po_empresa_id' => $sfs->id,
                'po_cliente_id' => $clients['ferroviaria']->id,
                'po_numero_interno' => 'OC-SFS-2026-006',
                'po_numero_externo' => 'PO-CFS-5580',
                'po_fecha_compra' => $today->toDateString(),
                'po_fecha_compromiso' => $today->addDays(22)->toDateString(),
                'tipo_pedido' => 'modelo',
                'flujo_entrada' => 'sin_modelo',
                'es_proyecto_nuevo' => false,
                'producto_id' => $products['modelo_impulsor']->id,
                'material_id' => $products['modelo_impulsor']->material_id,
                'nivel_fundicion_id' => null,
                'cantidad' => 1,
                'peso_unitario_kg' => 0,
                'requiere_maquinado' => false,
                'tipo_pago' => 'sin_anticipo',
                'monto_total' => 58500.00,
                'monto_anticipo' => 0,
                'fecha_proximo_pago' => $today->addDays(45)->toDateString(),
                'observaciones' => 'Modelo en resina poliuretano; pendiente subir planos en Flujo de modelos.',
            ],
        ];

        foreach ($cases as $payload) {
            $intake->createOrderWithFlow($payload, $salesUser, null, null);
        }
    }
}
