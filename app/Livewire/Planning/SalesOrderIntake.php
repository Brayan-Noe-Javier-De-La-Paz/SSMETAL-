<?php

namespace App\Livewire\Planning;

use App\Models\CastingLevel;
use App\Models\Client;
use App\Models\Company;
use App\Models\Material;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Models\WarehouseModel;
use App\Services\Planning\OrderIntakeService;
use App\Support\Labels;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.glass')]
#[Title('Ventas y Compras · Alta de Pedido')]
class SalesOrderIntake extends Component
{
    #[Url(as: 'tab', except: 'pedido')]
    public string $tab = 'pedido';

    // Orden de compra
    public string $po_empresa_id = '';

    public string $po_cliente_id = '';

    public string $po_numero_interno = '';

    public string $po_numero_externo = '';

    public string $po_fecha_compra = '';

    public string $po_fecha_compromiso = '';

    // Pedido (con modelo / sin modelo)
    public string $flujo_entrada = '';

    public string $orden_compra_id = '';

    public string $producto_id = '';

    public string $material_id = '';

    public string $nivel_fundicion_id = '';

    public string $tipo_pedido = '';

    public string $cantidad = '';

    public string $peso_unitario_kg = '';

    public bool $requiere_maquinado = false;

    public string $fecha_semana = '';

    public string $observaciones = '';

    // Flujo con modelo
    public string $modelo_almacen_id = '';

    public string $nuevo_modelo_codigo = '';

    public string $nuevo_modelo_nombre = '';

    public string $nuevo_modelo_zona = '';

    public string $nuevo_modelo_estante = '';

    public string $nuevo_modelo_repisa = '';

    // Flujo sin modelo
    public string $cotizacion_modelo = '';

    public bool $generar_pedido_modelo = false;

    public ?string $createdOrderCode = null;

    public function mount(): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canManage(), 403);

        if (! in_array($this->tab, ['pedido', 'compra'], true)) {
            $this->tab = 'pedido';
        }
        $this->po_fecha_compra = today()->toDateString();
    }

    public function setTab(string $tab): void
    {
        abort_unless($this->currentUser()?->canManage(), 403);
        if (in_array($tab, ['pedido', 'compra'], true)) {
            $this->tab = $tab;
        }
    }

    public function updatedProductoId(string $value): void
    {
        if (! is_numeric($value)) {
            return;
        }

        $product = Product::query()->find((int) $value);
        if (! $product) {
            return;
        }

        $this->material_id = (string) $product->material_id;
        $this->peso_unitario_kg = (string) $product->peso_unitario_kg;
        $this->requiere_maquinado = (bool) $product->requiere_maquinado;
    }

    public function createPurchase(OrderIntakeService $service): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canManage(), 403);
        $this->resetErrorBag();

        try {
            $po = $service->createPurchaseOrder([
                'empresa_id' => $this->po_empresa_id,
                'cliente_id' => $this->po_cliente_id,
                'numero_interno' => trim($this->po_numero_interno) ?: null,
                'numero_externo' => trim($this->po_numero_externo) ?: null,
                'fecha_compra' => $this->po_fecha_compra ?: null,
                'fecha_compromiso' => $this->po_fecha_compromiso ?: null,
            ], $user);
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        }

        $this->orden_compra_id = (string) $po->id;
        $this->reset(['po_numero_interno', 'po_numero_externo', 'po_fecha_compromiso']);
        $this->tab = 'pedido';
        $this->dispatch('toast', type: 'success', message: 'Orden de compra creada y seleccionada.');
    }

    public function createOrder(OrderIntakeService $service): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canManage(), 403);
        $this->resetErrorBag();

        try {
            $order = $service->createOrderWithFlow([
                'orden_compra_id' => $this->orden_compra_id,
                'producto_id' => $this->producto_id,
                'material_id' => $this->material_id,
                'nivel_fundicion_id' => is_numeric($this->nivel_fundicion_id) ? (int) $this->nivel_fundicion_id : null,
                'flujo_entrada' => $this->flujo_entrada,
                'tipo_pedido' => $this->tipo_pedido,
                'cantidad' => $this->cantidad !== '' ? (int) $this->cantidad : null,
                'peso_unitario_kg' => $this->peso_unitario_kg !== '' ? $this->peso_unitario_kg : null,
                'requiere_maquinado' => $this->requiere_maquinado,
                'fecha_semana' => $this->fecha_semana ?: null,
                'observaciones' => trim($this->observaciones) ?: null,
                'modelo_almacen_id' => is_numeric($this->modelo_almacen_id) ? (int) $this->modelo_almacen_id : null,
                'nuevo_modelo_codigo' => trim($this->nuevo_modelo_codigo) ?: null,
                'nuevo_modelo_nombre' => trim($this->nuevo_modelo_nombre) ?: null,
                'nuevo_modelo_zona' => trim($this->nuevo_modelo_zona) ?: null,
                'nuevo_modelo_estante' => trim($this->nuevo_modelo_estante) ?: null,
                'nuevo_modelo_repisa' => trim($this->nuevo_modelo_repisa) ?: null,
                'cotizacion_modelo' => trim($this->cotizacion_modelo) ?: null,
                'generar_pedido_modelo' => $this->generar_pedido_modelo,
            ], $user);
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        }

        $this->createdOrderCode = $order->codigo;
        $this->reset([
            'flujo_entrada', 'tipo_pedido', 'cantidad',
            'producto_id', 'material_id', 'nivel_fundicion_id', 'peso_unitario_kg',
            'fecha_semana', 'observaciones', 'modelo_almacen_id', 'nuevo_modelo_codigo',
            'nuevo_modelo_nombre', 'nuevo_modelo_zona', 'nuevo_modelo_estante',
            'nuevo_modelo_repisa', 'cotizacion_modelo',
        ]);
        $this->requiere_maquinado = false;
        $this->generar_pedido_modelo = false;

        $this->dispatch('toast', type: 'success', message: "Pedido {$order->codigo} dado de alta.");
    }

    public function render(): View
    {
        abort_unless($this->currentUser()?->canManage(), 403);

        $purchases = PurchaseOrder::query()
            ->with(['company:id,codigo', 'client:id,nombre'])
            ->orderByDesc('id')
            ->limit(60)
            ->get();

        $purchaseOptions = [];
        foreach ($purchases as $po) {
            /** @var PurchaseOrder $po */
            $num = $po->numero_interno ?: ($po->numero_externo ?: "#{$po->id}");
            $purchaseOptions[$po->id] = ($po->company?->codigo ?? '')." · {$num} — ".($po->client?->nombre ?? '');
        }

        $models = WarehouseModel::query()->orderBy('codigo_interno')->get(['id', 'codigo_interno', 'nombre']);
        $modelOptions = [];
        foreach ($models as $m) {
            /** @var WarehouseModel $m */
            $modelOptions[$m->id] = "{$m->codigo_interno} · {$m->nombre}";
        }

        return view('livewire.planning.sales-order-intake', [
            'companies' => Company::query()->orderBy('codigo')->pluck('nombre', 'id')->all(),
            'clients' => Client::query()->orderBy('nombre')->pluck('nombre', 'id')->all(),
            'purchases' => $purchaseOptions,
            'products' => Product::query()->orderBy('nombre')->pluck('nombre', 'id')->all(),
            'materials' => Material::query()->orderBy('nombre')->pluck('nombre', 'id')->all(),
            'levels' => CastingLevel::query()->orderBy('nivel')->pluck('nombre', 'id')->all(),
            'models' => $modelOptions,
            'orderTypes' => Labels::options('order_type'),
        ]);
    }

    private function currentUser(): ?User
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user;
    }
}
