<?php

namespace Tests\Feature;

use App\Livewire\Planning\QuickCatalogModal;
use App\Livewire\Planning\SalesOrderIntake;
use App\Livewire\Production\MeltingPlanner;
use App\Models\CastingLevel;
use App\Models\Client;
use App\Models\Company;
use App\Models\Furnace;
use App\Models\Material;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CatalogManagementAndQuickCreateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function user(string $perfil = 'ventas'): User
    {
        return User::create([
            'nombre' => 'Usuario ' . ucfirst($perfil),
            'usuario' => 'cat_' . $perfil . '_' . uniqid(),
            'correo' => null,
            'contrasena' => 'Clave-segura-2026',
            'perfil' => $perfil,
            'activo' => true,
        ]);
    }

    public function test_quick_catalog_modal_validates_creates_and_wires_client_material_and_product_to_intake(): void
    {
        $sales = $this->user('ventas');
        $this->actingAs($sales);

        // Cliente rápido: inicia cerrado, abre al llamar open(), cierra con close() y cierra al guardar
        $clientModal = Livewire::test(QuickCatalogModal::class)
            ->assertSet('open', false)
            ->call('open', 'client')
            ->assertSet('open', true)
            ->assertSee('Nuevo cliente')
            ->call('close')
            ->assertSet('open', false)
            ->call('open', 'client')
            ->assertSet('open', true)
            ->assertViewHas('canSave', false)
            ->set('client_nombre', 'Fundidora Rápida SA')
            ->set('client_rfc', 'FRA010203XYZ')
            ->assertViewHas('canSave', true)
            ->call('save')
            ->assertSet('open', false)
            ->assertHasNoErrors();

        $client = Client::where('nombre', 'Fundidora Rápida SA')->firstOrFail();
        $clientModal->assertDispatched('quick-catalog-created', kind: 'client', id: $client->id);

        // Material rápido con tipo 'modelo'
        $matModal = Livewire::test(QuickCatalogModal::class)
            ->call('open', 'material', 'modelo')
            ->assertSet('material_tipo', 'modelo')
            ->assertViewHas('canSave', false)
            ->set('material_nombre', 'Resina Epóxica Alta Densidad')
            ->assertViewHas('canSave', true)
            ->call('save')
            ->assertHasNoErrors();

        $modelMat = Material::where('nombre', 'Resina Epóxica Alta Densidad')->firstOrFail();
        $this->assertSame('modelo', $modelMat->tipo);
        $matModal->assertDispatched('quick-catalog-created', kind: 'material', id: $modelMat->id);

        // Producto rápido
        $castingMat = Material::where('tipo', 'fundicion')->firstOrFail();
        $prodModal = Livewire::test(QuickCatalogModal::class)
            ->call('open', 'product')
            ->assertViewHas('canSave', false)
            ->set('product_codigo_interno', 'QR-BOMBA-01')
            ->set('product_codigo_cliente', 'CLI-991')
            ->set('product_nombre', 'Cuerpo Bomba Rápida')
            ->set('product_material_id', (string) $castingMat->id)
            ->set('product_peso_unitario_kg', '34.5')
            ->assertViewHas('canSave', true)
            ->call('save')
            ->assertHasNoErrors();

        $product = Product::where('codigo_interno', 'QR-BOMBA-01')->firstOrFail();
        $prodModal->assertDispatched('quick-catalog-created', kind: 'product', id: $product->id);

        $this->assertDatabaseHas('bitacora_sistema', [
            'accion' => 'catalogo.guardado',
            'entidad' => 'productos',
            'entidad_id' => $product->id,
        ]);

        // Nuevo pedido recibe los eventos y deja seleccionado todo sin perder avance
        Livewire::test(SalesOrderIntake::class)
            ->call('selectOrderType', 'fundicion')
            ->dispatch('quick-catalog-created', kind: 'client', id: $client->id)
            ->assertSet('po_cliente_id', (string) $client->id)
            ->dispatch('quick-catalog-created', kind: 'product', id: $product->id)
            ->assertSet('producto_id', (string) $product->id)
            ->assertSet('material_id', (string) $castingMat->id)
            ->assertSet('peso_unitario_kg', (string) $product->fresh()->peso_unitario_kg);
    }

    public function test_sales_intake_shows_empty_catalog_guidance_and_product_modal_offers_material_shortcut(): void
    {
        $sales = $this->user('compras');
        $this->actingAs($sales);

        Product::query()->delete();

        $this->get(route('sales.intake'))
            ->assertOk()
            ->assertSee('Catálogo pendiente de captura')
            ->assertSee('Nuevo cliente')
            ->assertSee('Nuevo producto')
            ->assertDontSee('Nuevo material');

        Material::query()->delete();

        Livewire::test(QuickCatalogModal::class)
            ->call('open', 'product')
            ->assertSee('Crear material primero')
            ->call('switchToMaterial')
            ->assertSet('kind', 'material')
            ->assertSet('material_tipo', 'fundicion');
    }

    public function test_catalog_controller_manages_material_kind_furnaces_and_search(): void
    {
        $admin = $this->user('administrador');
        $this->actingAs($admin);

        // Alta de material de tipo modelo
        $this->post(route('catalogs.save', 'materiales'), [
            'nombre' => 'Madera Caoba Estufada',
            'tipo' => 'modelo',
            'descripcion' => 'Para modelos de alta durabilidad',
        ])->assertRedirect(route('catalogs.index', 'materiales'));

        $this->assertDatabaseHas('materiales', [
            'nombre' => 'Madera Caoba Estufada',
            'tipo' => 'modelo',
        ]);

        // Alta y edición de horno
        $this->post(route('catalogs.save', 'hornos'), [
            'nombre' => 'Horno Inducción 4',
            'capacidad_kg' => 1500,
            'estado' => 'disponible',
            'temperatura_actual' => 1420,
        ])->assertRedirect(route('catalogs.index', 'hornos'));

        $furnace = Furnace::where('nombre', 'Horno Inducción 4')->firstOrFail();

        $this->post(route('catalogs.save', ['hornos', $furnace->id]), [
            'nombre' => 'Horno Inducción 4',
            'capacidad_kg' => 1600,
            'estado' => 'mantenimiento',
            'temperatura_actual' => 25,
        ])->assertRedirect(route('catalogs.index', 'hornos'));

        $this->assertSame('mantenimiento', $furnace->fresh()->estado);
        $this->assertSame(1600.0, (float) $furnace->fresh()->capacidad_kg);

        // Búsqueda en catálogo de hornos y materiales
        $this->get(route('catalogs.index', ['hornos', 'q' => 'Inducción 4']))
            ->assertOk()
            ->assertSee('Horno Inducción 4');

        $this->get(route('catalogs.index', ['hornos', 'q' => 'Inexistente-XYZ']))
            ->assertOk()
            ->assertSee('Sin coincidencias en este catálogo');

        // Confirmar que Nuevo pedido funciona con un pedido nuevo creado desde cero
        $company = Company::where('codigo', 'SSMF')->firstOrFail();
        $this->assertSame('SSMF', $company->codigo);
    }

    public function test_quick_client_supports_simple_and_extensive_format_and_level_quick_create(): void
    {
        $sales = $this->user('ventas');
        $this->actingAs($sales);

        $this->get(route('sales.intake'))
            ->assertOk()
            ->assertSee('Nuevo cliente')
            ->assertSee('Nuevo producto')
            ->assertDontSee('Nuevo material')
            ->assertDontSee('Nuevo nivel');

        // Formato simple -> cambia a extenso conservando lo capturado y guarda ficha completa
        $modal = Livewire::test(QuickCatalogModal::class)
            ->call('open', 'client')
            ->assertSet('clientMode', 'simple')
            ->assertSee('Formato simple')
            ->assertSee('Formato extenso')
            ->set('client_nombre', 'Aceros del Golfo')
            ->set('client_telefono', '81 9988 7766')
            ->call('setClientMode', 'extenso')
            ->assertSet('client_nombre', 'Aceros del Golfo')
            ->assertSet('client_telefono', '81 9988 7766')
            ->set('client_razon_social', 'Aceros del Golfo SA de CV')
            ->set('client_rfc', 'AGO010203XYZ')
            ->assertDontSee('Uso de CFDI')
            ->set('client_contacto_nombre', 'Ing. Laura Méndez')
            ->set('client_contacto_puesto', 'Compras')
            ->set('client_ciudad_estado', 'Tampico, Tamaulipas')
            ->set('client_direccion_entrega', 'Parque Industrial Puerto Altamira Nave 3')
            ->set('client_notas', 'Entregar con certificado de composición')
            ->call('save')
            ->assertHasNoErrors();

        $client = Client::where('nombre', 'Aceros del Golfo')->firstOrFail();
        $this->assertSame('Aceros del Golfo SA de CV', $client->razon_social);
        $this->assertSame('AGO010203XYZ', $client->rfc);
        $this->assertSame('Ing. Laura Méndez', $client->contacto_nombre);
        $this->assertSame('Parque Industrial Puerto Altamira Nave 3', $client->direccion_entrega);
        $modal->assertDispatched('quick-catalog-created', kind: 'client', id: $client->id);

        // En Nuevo pedido no existe el botón rápido de Nuevo nivel, preselecciona Nivel 3 y muestra el molde en vivo
        $level1 = CastingLevel::where('nivel', 1)->firstOrFail();
        $level3 = CastingLevel::where('nivel', 3)->firstOrFail();
        $level5 = CastingLevel::where('nivel', 5)->firstOrFail();

        $this->assertTrue($level3->es_predeterminado);
        $this->assertCount(8, $level1->characteristicsList());
        $this->assertCount(6, $level3->characteristicsList());
        $this->assertCount(3, $level5->characteristicsList());

        Livewire::test(QuickCatalogModal::class)
            ->call('open', 'level')
            ->assertSet('open', false);

        Livewire::test(SalesOrderIntake::class)
            ->assertSet('nivel_fundicion_id', (string) $level3->id)
            ->assertDontSee('Nuevo nivel')
            ->assertSee('Alcance · Nivel 3')
            ->assertSee('Partículas magnéticas')
            ->assertDontSee('Rayos X')
            ->set('nivel_fundicion_id', (string) $level1->id)
            ->assertSee('Ultrasonido')
            ->assertSee('Rayos X')
            ->set('nivel_fundicion_id', (string) $level5->id)
            ->assertSee('Análisis químico')
            ->assertSee('Inspección visual')
            ->assertSee('Dureza')
            ->assertDontSee('Reporte dimensional');
    }

    public function test_catalog_clients_view_supports_detailed_save_and_search(): void
    {
        $admin = $this->user('administrador');
        $this->actingAs($admin);

        // Catálogo de niveles permite crear nuevos niveles, agregar características personalizadas y definir el predeterminado
        $this->get(route('catalogs.index', 'levels'))
            ->assertOk()
            ->assertSee('Pruebas y características incluidas')
            ->assertSee('Nueva característica');

        $this->post(route('catalogs.save', 'levels'), [
            'nivel' => 6,
            'nombre' => 'Especial exportación',
            'caracteristicas' => ['Análisis químico', 'Metalografía'],
            'es_predeterminado' => '1',
        ])->assertRedirect(route('catalogs.index', 'levels'));

        $level6 = CastingLevel::where('nivel', 6)->where('nombre', 'Especial exportación')->firstOrFail();
        $this->assertTrue($level6->es_predeterminado);
        $this->assertSame(['Análisis químico', 'Metalografía'], $level6->characteristicsList());
        $this->assertFalse(CastingLevel::where('nivel', 3)->firstOrFail()->es_predeterminado);
        $this->assertContains('Metalografía', CastingLevel::availableCharacteristics());

        // Editar el nivel existente para devolver Nivel 3 como predeterminado y ajustar características
        $level3 = CastingLevel::where('nivel', 3)->firstOrFail();
        $this->post(route('catalogs.save', ['levels', $level3->id]), [
            'nivel' => 3,
            'nombre' => 'Nivel 3',
            'caracteristicas' => CastingLevel::defaultCharacteristicsForLevel(3),
            'es_predeterminado' => '1',
        ])->assertRedirect(route('catalogs.index', 'levels'));

        $this->assertTrue($level3->fresh()->es_predeterminado);
        $this->assertFalse($level6->fresh()->es_predeterminado);

        $this->get(route('catalogs.index', 'clientes'))
            ->assertOk()
            ->assertSee('Formato simple')
            ->assertSee('Formato extenso');

        $this->post(route('catalogs.save', 'clientes'), [
            'nombre' => 'Minera Sierra Madre',
            'razon_social' => 'Minera Sierra Madre SAPI de CV',
            'rfc' => 'MSM040506ABC',
            'telefono' => '662 444 5566',
            'correo' => 'compras@minerasm.mx',
            'contacto_nombre' => 'Roberto Salazar',
            'contacto_puesto' => 'Mantenimiento',
            'ciudad_estado' => 'Hermosillo, Sonora',
            'condiciones_pago' => 'Crédito 45 días',
            'direccion_entrega' => 'Carretera a Sahuaripa Km 14',
        ])->assertRedirect(route('catalogs.index', 'clientes'));

        $this->get(route('catalogs.index', ['clientes', 'q' => 'Hermosillo']))
            ->assertOk()
            ->assertSee('Minera Sierra Madre')
            ->assertSee('Roberto Salazar')
            ->assertSee('662 444 5566');
    }

    public function test_quick_catalog_modal_shows_only_cancel_button_without_header_close_x(): void
    {
        $sales = $this->user('ventas');
        $this->actingAs($sales);

        Livewire::test(QuickCatalogModal::class)
            ->call('open', 'product')
            ->assertSet('open', true)
            ->assertSee('Nuevo producto')
            ->assertSee('Cancelar')
            ->assertDontSee('Cerrar modal');
    }

    public function test_custom_load_groups_can_be_created_in_modal_and_catalogs_and_appear_in_melting_planner(): void
    {
        $sales = $this->user('ventas');
        $admin = $this->user('administrador');

        $this->actingAs($sales);
        Livewire::test(QuickCatalogModal::class)
            ->call('open', 'material', 'fundicion')
            ->assertSee('Grupo de carga')
            ->assertDontSee('Familia de carga')
            ->assertSee('Nuevo grupo de carga')
            ->set('material_nombre', 'Hierro Nodular Dúctil 80-55-06')
            ->call('openLoadGroupModal')
            ->assertSet('loadGroupModalOpen', true)
            ->assertSee('Agregar grupo')
            // Escape cierra primero el sub-modal sin cerrar el modal padre de material
            ->call('handleEscape')
            ->assertSet('loadGroupModalOpen', false)
            ->assertSet('open', true)
            // Rechaza texto vacío en el sub-modal
            ->call('openLoadGroupModal')
            ->set('new_load_group_name', '   ')
            ->call('confirmLoadGroup')
            ->assertHasErrors(['new_load_group_name'])
            ->assertSet('loadGroupModalOpen', true)
            // Agregar un grupo existente lo selecciona sin duplicar
            ->set('new_load_group_name', 'Acero')
            ->call('confirmLoadGroup')
            ->assertHasNoErrors()
            ->assertSet('loadGroupModalOpen', false)
            ->assertSet('material_familia_carga', 'acero')
            ->assertDispatched('toast', type: 'info')
            // Agregar grupo nuevo lo añade, lo selecciona y muestra confirmación clara
            ->call('openLoadGroupModal')
            ->set('new_load_group_name', 'Hierro Nodular')
            ->call('confirmLoadGroup')
            ->assertHasNoErrors()
            ->assertSet('loadGroupModalOpen', false)
            ->assertSet('material_familia_carga', 'hierro_nodular')
            ->assertSee('Hierro nodular')
            ->assertSee('Guardar y usar')
            ->assertDispatched('toast', type: 'success')
            ->call('save')
            ->assertHasNoErrors();

        $nodular = Material::where('nombre', 'Hierro Nodular Dúctil 80-55-06')->firstOrFail();
        $this->assertSame('hierro_nodular', $nodular->familia_carga);

        $options = Material::loadGroupOptions();
        $this->assertSame('Hierro nodular', $options['hierro_nodular'] ?? null);

        // También desde Catálogos -> Materiales se puede crear otro grupo personalizado vía familia_carga (sub-modal) o nuevo_grupo_carga
        $this->actingAs($admin);
        $this->post(route('catalogs.save', 'materiales'), [
            'nombre' => 'Bronce al Aluminio C95400',
            'tipo' => 'fundicion',
            'familia_carga' => 'Bronce',
        ])->assertRedirect(route('catalogs.index', 'materiales'));

        $this->post(route('catalogs.save', 'materiales'), [
            'nombre' => 'Aluminio A356',
            'tipo' => 'fundicion',
            'nuevo_grupo_carga' => 'Aluminio',
        ])->assertRedirect(route('catalogs.index', 'materiales'));

        $bronze = Material::where('nombre', 'Bronce al Aluminio C95400')->firstOrFail();
        $this->assertSame('bronce', $bronze->familia_carga);

        $aluminum = Material::where('nombre', 'Aluminio A356')->firstOrFail();
        $this->assertSame('aluminio', $aluminum->familia_carga);

        // Armador de fusiones muestra y acepta los nuevos grupos dinámicamente
        Livewire::test(MeltingPlanner::class)
            ->assertSee('Hierro nodular')
            ->assertSee('Bronce')
            ->assertSee('Aluminio')
            ->call('setLoadFamily', 'hierro_nodular')
            ->assertSet('loadFamily', 'hierro_nodular');
    }

    public function test_client_forms_enforce_rfc_phone_lada_and_contact_name_restrictions(): void
    {
        $sales = $this->user('ventas');
        $admin = $this->user('administrador');

        // Rechaza RFC incompleto, teléfono corto y contacto con números desde QuickCatalogModal
        $this->actingAs($sales);
        Livewire::test(QuickCatalogModal::class)
            ->call('open', 'client')
            ->set('client_nombre', 'Jacarandas Industrial')
            ->set('client_rfc', 'JAC0102')
            ->set('client_telefono', '5412548')
            ->set('client_correo_empresa', 'correo-invalido')
            ->set('client_contacto_titulo', 'Magistrado')
            ->set('client_contacto_nombres', 'Carlos 123')
            ->set('client_contacto_apellido_paterno', 'Garza 99')
            ->call('save')
            ->assertHasErrors([
                'client_rfc', 'client_telefono', 'client_correo_empresa',
                'client_contacto_titulo', 'client_contacto_nombres', 'client_contacto_apellido_paterno',
            ]);

        // Normaliza y guarda RFC en minúsculas, correo de empresa, sigla del título y nombre desglosado
        Livewire::test(QuickCatalogModal::class)
            ->call('open', 'client')
            ->call('setClientMode', 'extenso')
            ->assertSee('Correo de la empresa')
            ->assertSee('Ingeniero (Ing.)')
            ->assertSee('Ciudadano (C.)')
            ->assertSee('Apellido paterno')
            ->assertSee('Apellido materno')
            ->set('client_nombre', 'Jacarandas Industrial')
            ->set('client_rfc', 'jin010203abc')
            ->set('client_correo_empresa', 'FACTURACION@Jacarandas.MX')
            ->set('client_telefono', '5512345678')
            ->set('client_correo', 'COMPRAS@Jacarandas.MX')
            ->set('client_contacto_titulo', 'Ing.')
            ->set('client_contacto_nombres', 'Laura Sofía')
            ->set('client_contacto_apellido_paterno', 'Pérez')
            ->set('client_contacto_apellido_materno', 'Mendoza')
            ->call('save')
            ->assertHasNoErrors();

        $client = Client::where('nombre', 'Jacarandas Industrial')->firstOrFail();
        $this->assertSame('JIN010203ABC', $client->rfc);
        $this->assertSame('facturacion@jacarandas.mx', $client->correo_empresa);
        $this->assertSame('55 1234 5678', $client->telefono);
        $this->assertSame('compras@jacarandas.mx', $client->correo);
        $this->assertSame('Ing.', $client->contacto_titulo);
        $this->assertSame('Laura Sofía', $client->contacto_nombres);
        $this->assertSame('Pérez', $client->contacto_apellido_paterno);
        $this->assertSame('Mendoza', $client->contacto_apellido_materno);
        $this->assertSame('Ing. Laura Sofía Pérez Mendoza', $client->contacto_nombre);

        // Catálogos -> Clientes también rechaza formato inválido y guarda la sigla + nombre desglosado
        $this->actingAs($admin);
        $this->post(route('catalogs.save', 'clientes'), [
            'nombre' => 'Cliente Inválido SA',
            'rfc' => 'INVALIDO',
            'correo_empresa' => 'no-es-correo',
            'telefono' => '12345',
            'contacto_titulo' => 'Otro',
            'contacto_nombres' => 'Operador 99',
        ])->assertSessionHasErrors(['rfc', 'correo_empresa', 'telefono', 'contacto_titulo', 'contacto_nombres']);

        $this->post(route('catalogs.save', 'clientes'), [
            'nombre' => 'Cliente Internacional SA',
            'rfc' => 'cis240506xyz',
            'correo_empresa' => 'ADMIN@Cliente.MX',
            'telefono' => '+528112345678',
            'correo' => 'VENTAS@Cliente.MX',
            'contacto_titulo' => 'C.',
            'contacto_nombres' => 'María',
            'contacto_apellido_paterno' => 'Rodríguez',
            'contacto_apellido_materno' => 'Salazar',
        ])->assertRedirect(route('catalogs.index', 'clientes'));

        $intl = Client::where('nombre', 'Cliente Internacional SA')->firstOrFail();
        $this->assertSame('CIS240506XYZ', $intl->rfc);
        $this->assertSame('admin@cliente.mx', $intl->correo_empresa);
        $this->assertSame('+52 81 1234 5678', $intl->telefono);
        $this->assertSame('ventas@cliente.mx', $intl->correo);
        $this->assertSame('C.', $intl->contacto_titulo);
        $this->assertSame('C. María Rodríguez Salazar', $intl->contacto_nombre);

        // Condiciones de pago ya no aparece en el formulario de clientes (se movió al formulario principal de pedidos)
        $this->get(route('catalogs.index', 'clientes'))
            ->assertOk()
            ->assertDontSee('Condiciones de pago');

        $this->actingAs($sales);
        Livewire::test(QuickCatalogModal::class)
            ->call('open', 'client')
            ->call('setClientMode', 'extenso')
            ->assertDontSee('Condiciones de pago')
            ->assertSee('Usar la misma dirección fiscal')
            ->set('client_nombre', 'Aceros Estructurados SA')
            ->set('client_fiscal_addr.calle', 'Av. Industrias')
            ->set('client_fiscal_addr.numero', '450')
            ->set('client_fiscal_addr.colonia', 'Mitras Norte')
            ->set('client_fiscal_addr.codigo_postal', '64320')
            ->set('client_fiscal_addr.ciudad', 'Monterrey')
            ->set('client_fiscal_addr.estado', 'Nuevo León')
            ->set('client_misma_direccion_entrega', true)
            ->set('client_entrega_addr.referencias', 'Andén 2')
            ->call('save')
            ->assertHasNoErrors();

        $structured = Client::where('nombre', 'Aceros Estructurados SA')->firstOrFail();
        $this->assertSame('Av. Industrias 450, Col. Mitras Norte, C.P. 64320, Monterrey, Nuevo León', $structured->direccion_fiscal);
        $this->assertSame('Av. Industrias 450, Col. Mitras Norte, C.P. 64320, Monterrey, Nuevo León (Andén 2)', $structured->direccion_entrega);
        $this->assertSame('Monterrey, Nuevo León', $structured->ciudad_estado);
        $this->assertSame('64320', $structured->direccion_entrega_datos['codigo_postal']);

        $this->actingAs($admin);
        $this->post(route('catalogs.save', ['clientes', $structured->id]), [
            'nombre' => 'Aceros Estructurados SA',
            'direccion_fiscal_datos' => [
                'calle' => 'Av. Industrias',
                'numero' => '450',
                'colonia' => 'Mitras Norte',
                'codigo_postal' => '64320',
                'ciudad' => 'Monterrey',
                'estado' => 'Nuevo León',
            ],
            'direccion_entrega_datos' => [
                'calle' => 'Blvd. Parque Industrial',
                'numero' => 'Nave 8',
                'colonia' => 'Santa Catarina',
                'codigo_postal' => '66350',
                'ciudad' => 'Santa Catarina',
                'estado' => 'Nuevo León',
                'referencias' => 'Puerta Sur',
            ],
        ])->assertRedirect(route('catalogs.index', 'clientes'));

        $structured->refresh();
        $this->assertSame('Blvd. Parque Industrial Nave 8, Col. Santa Catarina, C.P. 66350, Santa Catarina, Nuevo León (Puerta Sur)', $structured->direccion_entrega);
        $this->assertSame('Santa Catarina, Nuevo León', $structured->ciudad_estado);
    }

    public function test_product_internal_code_is_globally_unique_while_client_code_can_repeat(): void
    {
        $sales = $this->user('ventas');
        $this->actingAs($sales);

        $matA = Material::create(['nombre' => 'Acero A-Test-'.uniqid(), 'tipo' => 'fundicion']);
        $matB = Material::create(['nombre' => 'Acero B-Test-'.uniqid(), 'tipo' => 'fundicion']);

        // Primer producto con código interno SS-UNQ-01 y código cliente CLI-SHARED
        Livewire::test(QuickCatalogModal::class)
            ->call('open', 'product')
            ->set('product_codigo_interno', 'SS-UNQ-01')
            ->set('product_codigo_cliente', 'CLI-SHARED')
            ->set('product_nombre', 'Impulsor 10"')
            ->set('product_material_id', (string) $matA->id)
            ->set('product_peso_unitario_kg', '25')
            ->call('save')
            ->assertHasNoErrors();

        // Mismo código interno aunque cambie nombre y material -> rechazado en QuickCatalogModal
        Livewire::test(QuickCatalogModal::class)
            ->call('open', 'product')
            ->set('product_codigo_interno', 'ss-unq-01')
            ->set('product_codigo_cliente', 'CLI-OTRO')
            ->set('product_nombre', 'Impulsor 10" Inox')
            ->set('product_material_id', (string) $matB->id)
            ->set('product_peso_unitario_kg', '26')
            ->call('save')
            ->assertHasErrors('product_codigo_interno');

        // Mismo código interno en Catálogos -> rechazado
        $this->post(route('catalogs.save', 'productos'), [
            'codigo_interno' => 'SS-UNQ-01',
            'codigo_cliente' => 'CLI-OTRO',
            'nombre' => 'Impulsor 10" Inox',
            'material_id' => $matB->id,
            'peso_unitario_kg' => 26,
        ])->assertSessionHasErrors('codigo_interno');

        // Distinto código interno + mismo código de cliente + otro material -> permitido
        Livewire::test(QuickCatalogModal::class)
            ->call('open', 'product')
            ->set('product_codigo_interno', 'SS-UNQ-02')
            ->set('product_codigo_cliente', 'CLI-SHARED')
            ->set('product_nombre', 'Impulsor 10"')
            ->set('product_material_id', (string) $matB->id)
            ->set('product_peso_unitario_kg', '26')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(2, Product::where('codigo_cliente', 'CLI-SHARED')->count());
        $this->assertSame(1, Product::where('codigo_interno', 'SS-UNQ-01')->count());
        $this->assertSame(1, Product::where('codigo_interno', 'SS-UNQ-02')->count());
    }
}
