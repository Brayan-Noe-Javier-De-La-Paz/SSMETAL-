<?php

namespace Tests\Unit;

use App\Models\Client;
use App\Models\Company;
use App\Models\Material;
use App\Models\Order;
use App\Models\ProcessStatus;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Support\DbSearch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DbSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_where_text_and_where_code_filter_case_insensitively(): void
    {
        Client::create(['nombre' => 'Aceros Monterrey', 'rfc' => 'AMO900101ABC']);
        Client::create(['nombre' => 'Fundiciones del Norte', 'rfc' => 'FNO880202XYZ']);

        $byText = Client::query();
        DbSearch::whereText($byText, 'nombre', 'monterrey');
        $this->assertSame(['Aceros Monterrey'], $byText->pluck('nombre')->all());

        $byCode = Client::query();
        DbSearch::whereCode($byCode, 'rfc', 'fno880');
        $this->assertSame(['Fundiciones del Norte'], $byCode->pluck('nombre')->all());
    }

    public function test_apply_order_search_matches_folio_uuid_product_po_and_client(): void
    {
        $company = Company::create(['codigo' => 'SSMF', 'nombre' => 'SS Metal Foundry']);
        $client = Client::create([
            'nombre' => 'Industrial del Valle',
            'razon_social' => 'Servicios Metalurgicos del Valle SA',
        ]);
        $material = Material::create(['nombre' => 'Acero al Carbon', 'tipo' => 'fundicion']);
        $status = ProcessStatus::create(['codigo' => 'pendiente', 'nombre' => 'Pendiente', 'posicion' => 1]);
        $product = Product::create([
            'codigo_interno' => 'PROD-991',
            'codigo_cliente' => 'CLI-777',
            'nombre' => 'Carcasa Bomba Centrífuga',
            'material_id' => $material->id,
            'peso_unitario_kg' => 25,
        ]);
        $po = PurchaseOrder::create([
            'empresa_id' => $company->id,
            'cliente_id' => $client->id,
            'numero_interno' => 'OC-INT-505',
            'numero_externo' => 'PO-EXT-808',
        ]);
        $order = Order::create([
            'codigo' => 'SSMF-PF-2026-00099',
            'orden_compra_id' => $po->id,
            'producto_id' => $product->id,
            'material_id' => $material->id,
            'estado_proceso_id' => $status->id,
            'cantidad' => 2,
            'cantidad_pendiente' => 2,
            'peso_unitario_kg' => 25,
            'peso_por_fundir_kg' => 50,
        ]);

        foreach ([
            '00099',
            $order->uuid,
            'carcasa',
            'prod-991',
            'cli-777',
            'oc-int-505',
            'po-ext-808',
            'valle',
            'metalurgicos',
        ] as $term) {
            $query = Order::query();
            DbSearch::applyOrderSearch($query, $term);
            $this->assertSame([$order->id], $query->pluck('id')->all(), "Falló búsqueda con término: {$term}");
        }

        $noMatch = Order::query();
        DbSearch::applyOrderSearch($noMatch, 'inexistente-xyz');
        $this->assertSame([], $noMatch->pluck('id')->all());
    }
}

