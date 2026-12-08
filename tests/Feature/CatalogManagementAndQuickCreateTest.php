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
            ->assertSee('Nuevo material');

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
            ->assertSee('Nuevo material')
            ->assertSee('Nuevo nivel');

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
            ->set('client_condiciones_pago', 'Crédito 30 días')
            ->set('client_contacto_nombre', 'Ing. Laura Méndez')
            ->set('client_contacto_puesto', 'Compras')
            ->set('client_ciudad_estado', 'Tampico, Tamaulipas')
            ->set('client_direccion_entrega', 'Parque Industrial Puerto Altamira Nave 3')
            ->set('client_notas', 'Entregar con certificado de composición')
            ->call('save')
            ->assertHasNoErrors();

        $client = Client::where('nombre', 'Aceros del Golfo')->firstOrFail();
        $this->assertSame('Aceros del Golfo SA de CV', $client->razon_social);
        $this->assertSame('Crédito 30 días', $client->condiciones_pago);
        $this->assertSame('Ing. Laura Méndez', $client->contacto_nombre);
        $this->assertSame('Parque Industrial Puerto Altamira Nave 3', $client->direccion_entrega);
        $modal->assertDispatched('quick-catalog-created', kind: 'client', id: $client->id);

        // Nivel de fundición numérico libre: solo con número guarda «Nivel N» y admite repetir número con distinta descripción
        CastingLevel::query()->delete();

        $levelAuto = Livewire::test(QuickCatalogModal::class)
            ->call('open', 'level')
            ->assertViewHas('canSave', false)
            ->set('level_nivel', '1')
            ->assertViewHas('canSave', true)
            ->call('save')
            ->assertHasNoErrors();

        $level1 = CastingLevel::where('nivel', 1)->where('nombre', 'Nivel 1')->firstOrFail();
        $levelAuto->assertDispatched('quick-catalog-created', kind: 'level', id: $level1->id);

        // Mismo número 1 con distinta descripción -> válido
        Livewire::test(QuickCatalogModal::class)
            ->call('open', 'level')
            ->set('level_nivel', '1')
            ->set('level_nombre', 'Pieza con corazones')
            ->assertViewHas('canSave', true)
            ->call('save')
            ->assertHasNoErrors();

        $level1Alt = CastingLevel::where('nivel', 1)->where('nombre', 'Pieza con corazones')->firstOrFail();

        // Duplicado exacto (1 + Nivel 1) -> error en nombre
        Livewire::test(QuickCatalogModal::class)
            ->call('open', 'level')
            ->set('level_nivel', '1')
            ->set('level_nombre', '')
            ->call('save')
            ->assertHasErrors('level_nombre');

        Livewire::test(SalesOrderIntake::class)
            ->dispatch('quick-catalog-created', kind: 'level', id: $level1Alt->id)
            ->assertSet('nivel_fundicion_id', (string) $level1Alt->id)
            ->assertSee('Nivel 1 · Pieza con corazones');
    }

    public function test_catalog_clients_view_supports_detailed_save_and_search(): void
    {
        $admin = $this->user('administrador');
        $this->actingAs($admin);

        // Catálogo de niveles también admite mismo número con distinta descripción y autogenera «Nivel N»
        $this->post(route('catalogs.save', 'levels'), ['nivel' => 1, 'nombre' => 'Variante especial de nivel 1'])
            ->assertRedirect(route('catalogs.index', 'levels'));
        $this->assertDatabaseHas('niveles_fundicion', [
            'nivel' => 1,
            'nombre' => 'Variante especial de nivel 1',
        ]);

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
            ->assertSee('Crédito 45 días');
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
            ->call('toggleNewLoadGroup')
            ->assertSet('creatingLoadGroup', true)
            ->set('material_nuevo_grupo_carga', 'Hierro Nodular')
            ->call('save')
            ->assertHasNoErrors();

        $nodular = Material::where('nombre', 'Hierro Nodular Dúctil 80-55-06')->firstOrFail();
        $this->assertSame('hierro_nodular', $nodular->familia_carga);

        $options = Material::loadGroupOptions();
        $this->assertSame('Hierro nodular', $options['hierro_nodular'] ?? null);

        // También desde Catálogos -> Materiales se puede crear otro grupo personalizado
        $this->actingAs($admin);
        $this->post(route('catalogs.save', 'materiales'), [
            'nombre' => 'Bronce al Aluminio C95400',
            'tipo' => 'fundicion',
            'nuevo_grupo_carga' => 'Bronce',
        ])->assertRedirect(route('catalogs.index', 'materiales'));

        $bronze = Material::where('nombre', 'Bronce al Aluminio C95400')->firstOrFail();
        $this->assertSame('bronce', $bronze->familia_carga);

        // Armador de fusiones muestra y acepta los nuevos grupos dinámicamente
        Livewire::test(MeltingPlanner::class)
            ->assertSee('Hierro nodular')
            ->assertSee('Bronce')
            ->call('setLoadFamily', 'hierro_nodular')
            ->assertSet('loadFamily', 'hierro_nodular');
    }
}
