<?php

namespace Tests\Feature;

use App\Livewire\Shared\GlobalSearch;
use App\Models\Client;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class EsquemaEspanolTest extends TestCase
{
    use RefreshDatabase;

    public function test_las_tablas_y_columnas_fisicas_estan_en_espanol(): void
    {
        $mapa = json_decode(file_get_contents(database_path('mapa_espanol.json')), true, 512, JSON_THROW_ON_ERROR);
        foreach ($mapa['tablas'] as $original => $tabla) {
            $this->assertTrue(Schema::hasTable($tabla), $tabla);
            $columnas = Schema::getColumnListing($tabla);
            foreach ($mapa['campos_tecnicos'][$original] ?? $mapa['campos_negocio'] as $antes => $despues) {
                if ($antes !== $despues) {
                    $this->assertNotContains($antes, $columnas, "$tabla.$antes");
                }
            }
        }
        $this->assertSame(17, count($this->app['migration.repository']->getRan()));

        foreach (['codigos_postales', 'especificaciones_material', 'formatos_validacion', 'modelos_almacen', 'fusiones', 'solicitudes_car', 'archivos_adjuntos', 'checklist_procesos'] as $tabla) {
            $this->assertTrue(Schema::hasTable($tabla), $tabla);
        }

        $this->assertTrue(Schema::hasColumns('usuarios', ['usuario', 'modo_piso']));
        $this->assertTrue(Schema::hasColumns('clientes', [
            'razon_social', 'rfc', 'uso_cfdi', 'correo_empresa', 'fecha_constancia_fiscal',
            'telefono', 'contacto_titulo', 'contacto_nombres', 'contacto_apellido_paterno', 'contacto_apellido_materno',
            'direccion_fiscal_datos', 'direccion_entrega_datos', 'condiciones_pago',
        ]));
        $this->assertTrue(Schema::hasColumns('pedidos', [
            'bloqueo_motivo', 'ruta_flujo', 'es_proyecto_nuevo', 'hoja_proceso_datos',
            'dibujo_estado', 'modelo_estado', 'modelo_origen',
            'modelo_ingenieria_liberado_en', 'modelo_ingenieria_liberado_por', 'modelo_ingenieria_notas',
            'tipo_pago', 'monto_total', 'monto_anticipo', 'saldo_pendiente', 'fecha_proximo_pago',
        ]));
        $this->assertTrue(Schema::hasColumns('solicitudes_car', ['tipo', 'categoria_origen', 'proveedor_externo']));
        $this->assertTrue(Schema::hasColumns('materiales', ['tipo', 'familia_carga']));
        $this->assertTrue(Schema::hasColumns('niveles_fundicion', ['caracteristicas', 'es_predeterminado']));
    }

    public function test_factory_y_autenticacion_utilizan_las_columnas_traducidas(): void
    {
        /** @var User $usuario */
        $usuario = User::factory()->create(['contrasena' => 'Contrasena-prueba-2026', 'activo' => true]);
        $this->assertTrue(Hash::check('Contrasena-prueba-2026', $usuario->contrasena));
        $this->post('/login', [
            'usuario' => $usuario->usuario,
            'contrasena' => 'Contrasena-prueba-2026',
        ])->assertRedirect('/backlog');
        $this->assertAuthenticatedAs($usuario);
    }

    public function test_entidades_de_negocio_generan_uuid_e_indices_de_busqueda(): void
    {
        $tablas = [
            'empresas', 'usuarios', 'bitacora_sistema',
            'clientes', 'materiales', 'niveles_fundicion', 'estados_proceso',
            'productos', 'hornos', 'modelos_almacen', 'movimientos_modelos',
            'ordenes_compra', 'pedidos', 'checklist_procesos',
            'ordenes_trabajo', 'historial_ordenes_trabajo', 'fusiones', 'fusion_partidas',
            'inspecciones_calidad', 'solicitudes_car', 'archivos_adjuntos',
        ];

        foreach ($tablas as $tabla) {
            $this->assertTrue(Schema::hasColumn($tabla, 'uuid'), "Falta uuid en {$tabla}");
        }

        $this->assertContains('pedidos_tipo_modelo_recibido_indice', array_column(Schema::getIndexes('pedidos'), 'name'));
        $this->assertContains('ordenes_compra_fecha_compromiso_indice', array_column(Schema::getIndexes('ordenes_compra'), 'name'));
        $this->assertContains('ordenes_trabajo_pedido_estado_indice', array_column(Schema::getIndexes('ordenes_trabajo'), 'name'));
        $this->assertContains('bitacora_sistema_entidad_id_indice', array_column(Schema::getIndexes('bitacora_sistema'), 'name'));
        $this->assertContains('clientes_rfc_indice', array_column(Schema::getIndexes('clientes'), 'name'));
        $this->assertContains('clientes_fecha_constancia_fiscal_indice', array_column(Schema::getIndexes('clientes'), 'name'));
        $this->assertContains('codigos_postales_codigo_postal_indice', array_column(Schema::getIndexes('codigos_postales'), 'name'));
        $this->assertContains('modelos_almacen_ubicacion_indice', array_column(Schema::getIndexes('modelos_almacen'), 'name'));
        $this->assertContains('archivos_adjuntos_entidad_categoria_indice', array_column(Schema::getIndexes('archivos_adjuntos'), 'name'));

        /** @var User $usuario */
        $usuario = User::factory()->create(['activo' => true]);
        $empresa = Company::create(['codigo' => 'UUIDT', 'nombre' => 'Empresa UUID']);
        $cliente = Client::create(['nombre' => 'Cliente UUID Test', 'rfc' => 'CUT010203XYZ']);

        $this->assertTrue(Str::isUuid((string) $usuario->uuid));
        $this->assertTrue(Str::isUuid((string) $empresa->uuid));
        $this->assertTrue(Str::isUuid((string) $cliente->uuid));

        $this->assertSame($cliente->id, Client::findByUuid($cliente->uuid)?->id);
        $this->assertSame($empresa->id, Company::query()->whereUuid($empresa->uuid)->value('id'));

        $this->actingAs($usuario);

        Livewire::test(GlobalSearch::class)
            ->call('openModal')
            ->set('q', $cliente->uuid)
            ->assertSee('Cliente UUID Test');
    }
}
