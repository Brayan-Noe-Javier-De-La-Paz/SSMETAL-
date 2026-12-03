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
use App\Services\Engineering\AttachmentService;
use App\Services\Planning\OrderIntakeService;
use App\Services\Planning\OrderIntakeValidator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.glass')]
#[Title('Nuevo pedido')]
class SalesOrderIntake extends Component
{
    use WithFileUploads;

    public string $poMode = 'nueva';

    // 1. Orden de compra
    public string $po_empresa_id = '';

    public string $po_cliente_id = '';

    public string $po_numero_interno = '';

    public string $po_numero_externo = '';

    public string $po_fecha_compra = '';

    public string $po_fecha_compromiso = '';

    public string $orden_compra_id = '';

    // 2. Tipo de pedido ('fundicion' | 'modelo')
    public string $tipo_pedido = '';

    // 3. Requisitos del modelo ('sin_modelo' | 'con_modelo')
    public string $flujo_entrada = '';

    /** @var UploadedFile|null */
    public mixed $evidencia_archivo = null;

    /** @var UploadedFile|null */
    public mixed $dibujo_cliente_archivo = null;

    public string $medidas_bosquejo = '';

    public string $acreditacion_visual_notas = '';

    public bool $confirmar_sin_evidencia = false;

    public string $motivo_excepcion_evidencia = '';

    public string $modelSearch = '';

    public int $modelLimit = 10;

    public bool $onlyClientModels = false;

    public string $modelo_almacen_id = '';

    public string $cotizacion_modelo = '';

    // 4. Datos de la partida
    public string $producto_id = '';

    public string $material_id = '';

    public string $nivel_fundicion_id = '';

    public string $cantidad = '';

    public string $peso_unitario_kg = '';

    public ?bool $requiere_maquinado = null;

    public string $fecha_semana = '';

    public string $observaciones = '';

    public ?string $createdOrderCode = null;

    public ?int $lastPurchaseOrderId = null;

    public function mount(): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canManage(), 403);
    }

    public function setPoMode(string $mode): void
    {
        abort_unless($this->currentUser()?->canManage(), 403);
        if (in_array($mode, ['nueva', 'existente'], true)) {
            $this->poMode = $mode;
            $this->resetErrorBag();
        }
    }

    public function selectOrderType(string $type): void
    {
        abort_unless($this->currentUser()?->canManage(), 403);
        if (! in_array($type, ['fundicion', 'modelo'], true)) {
            return;
        }

        $this->tipo_pedido = $type;

        if ($type === 'modelo') {
            $this->flujo_entrada = 'sin_modelo';
            $this->nivel_fundicion_id = '';
            $this->requiere_maquinado = null;
            $this->modelo_almacen_id = '';
            $this->modelSearch = '';
            $this->modelLimit = 10;
            $this->onlyClientModels = false;
            $this->dibujo_cliente_archivo = null;
        }

        if ($this->material_id !== '' && is_numeric($this->material_id)) {
            $expectedType = $type === 'modelo' ? 'modelo' : 'fundicion';
            $matType = Material::query()->whereKey((int) $this->material_id)->value('tipo');
            if ($matType !== null && $matType !== $expectedType) {
                $this->material_id = '';
            }
        }

        $this->resetErrorBag(['tipo_pedido', 'flujo_entrada', 'requiere_maquinado', 'peso_unitario_kg', 'evidencia', 'motivo_excepcion_evidencia']);
    }

    public function selectMachining(bool $requires): void
    {
        abort_unless($this->currentUser()?->canManage(), 403);
        $this->requiere_maquinado = $requires;
        $this->resetErrorBag('requiere_maquinado');
    }

    public function updatedFlujoEntrada(): void
    {
        $this->reset([
            'evidencia_archivo',
            'dibujo_cliente_archivo',
            'confirmar_sin_evidencia',
            'motivo_excepcion_evidencia',
            'modelo_almacen_id',
            'modelSearch',
        ]);
        $this->modelLimit = 10;
        $this->onlyClientModels = false;
        $this->resetErrorBag(['evidencia', 'motivo_excepcion_evidencia', 'evidencia_archivo', 'dibujo_cliente_archivo']);
    }

    public function updatedModelSearch(): void
    {
        $this->modelLimit = 10;
    }

    public function toggleOnlyClientModels(): void
    {
        abort_unless($this->currentUser()?->canManage(), 403);
        $this->onlyClientModels = ! $this->onlyClientModels;
        $this->modelLimit = 10;
    }

    public function loadMoreModels(): void
    {
        abort_unless($this->currentUser()?->canManage(), 403);
        $this->modelLimit = min(200, $this->modelLimit + 10);
    }

    public function clearModelSearch(): void
    {
        abort_unless($this->currentUser()?->canManage(), 403);
        $this->modelSearch = '';
        $this->modelLimit = 10;
    }

    #[On('quick-catalog-created')]
    public function onQuickCatalogCreated(string $kind, int $id): void
    {
        abort_unless($this->currentUser()?->canManage(), 403);

        if ($kind === 'client') {
            $this->po_cliente_id = (string) $id;
            $this->resetErrorBag('po_cliente_id');
        } elseif ($kind === 'material') {
            $this->material_id = (string) $id;
            $this->resetErrorBag('material_id');
        } elseif ($kind === 'product') {
            $this->producto_id = (string) $id;
            $this->updatedProductoId((string) $id);
            $this->resetErrorBag(['producto_id', 'material_id', 'peso_unitario_kg']);
        } elseif ($kind === 'level') {
            $this->nivel_fundicion_id = (string) $id;
            $this->resetErrorBag('nivel_fundicion_id');
        }
    }

    public function updatedProductoId(string $value): void
    {
        if (! is_numeric($value)) {
            $this->peso_unitario_kg = '';
            if ($this->tipo_pedido !== 'modelo') {
                $this->material_id = '';
            }

            return;
        }

        $product = Product::query()->find((int) $value);
        if (! $product) {
            return;
        }

        if ($this->tipo_pedido !== 'modelo') {
            $this->material_id = $product->material_id ? (string) $product->material_id : '';
            $this->peso_unitario_kg = $product->peso_unitario_kg !== null ? (string) $product->peso_unitario_kg : '';
        }
    }

    public function selectWarehouseModel(int $id): void
    {
        abort_unless($this->currentUser()?->canManage(), 403);
        $this->modelo_almacen_id = (string) $id;
        $this->modelSearch = '';
        $this->modelLimit = 10;
    }

    public function clearWarehouseModel(): void
    {
        abort_unless($this->currentUser()?->canManage(), 403);
        $this->modelo_almacen_id = '';
    }

    public function clearEvidenceFile(): void
    {
        $this->evidencia_archivo = null;
        $this->resetErrorBag(['evidencia_archivo', 'evidencia']);
    }

    public function clearClientDrawingFile(): void
    {
        $this->dibujo_cliente_archivo = null;
        $this->resetErrorBag('dibujo_cliente_archivo');
    }

    public function updatedEvidenciaArchivo(): void
    {
        $allowed = ($this->tipo_pedido !== 'modelo' && $this->flujo_entrada === 'con_modelo')
            ? ['jpg', 'jpeg', 'png', 'webp', 'pdf']
            : AttachmentService::ALLOWED_EXTENSIONS;

        $this->validateUploadedTempFile('evidencia_archivo', $allowed);
    }

    public function updatedDibujoClienteArchivo(): void
    {
        $this->validateUploadedTempFile('dibujo_cliente_archivo', AttachmentService::ALLOWED_EXTENSIONS);
    }

    public function createOrder(OrderIntakeService $service): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canManage(), 403);
        $this->resetErrorBag();

        $evidenceFile = $this->evidencia_archivo instanceof UploadedFile ? $this->evidencia_archivo : null;
        $clientDrawingFile = $this->dibujo_cliente_archivo instanceof UploadedFile ? $this->dibujo_cliente_archivo : null;

        try {
            $order = $service->createOrderWithFlow([
                'modo_compra' => $this->poMode,
                'po_empresa_id' => $this->po_empresa_id,
                'po_cliente_id' => $this->po_cliente_id,
                'po_numero_interno' => trim($this->po_numero_interno) ?: null,
                'po_numero_externo' => trim($this->po_numero_externo) ?: null,
                'po_fecha_compra' => $this->po_fecha_compra ?: null,
                'po_fecha_compromiso' => $this->po_fecha_compromiso ?: null,
                'orden_compra_id' => $this->orden_compra_id,
                'producto_id' => $this->producto_id,
                'material_id' => $this->material_id,
                'nivel_fundicion_id' => is_numeric($this->nivel_fundicion_id) ? (int) $this->nivel_fundicion_id : null,
                'flujo_entrada' => $this->tipo_pedido === 'modelo' ? 'sin_modelo' : $this->flujo_entrada,
                'tipo_pedido' => $this->tipo_pedido,
                'cantidad' => $this->cantidad !== '' ? (int) $this->cantidad : null,
                'peso_unitario_kg' => $this->peso_unitario_kg !== '' ? $this->peso_unitario_kg : null,
                'requiere_maquinado' => $this->tipo_pedido === 'modelo' ? false : $this->requiere_maquinado,
                'fecha_semana' => $this->fecha_semana ?: null,
                'observaciones' => trim($this->observaciones) ?: null,
                'modelo_almacen_id' => is_numeric($this->modelo_almacen_id) ? (int) $this->modelo_almacen_id : null,
                'cotizacion_modelo' => trim($this->cotizacion_modelo) ?: null,
                'medidas_bosquejo' => trim($this->medidas_bosquejo) ?: null,
                'acreditacion_visual_notas' => trim($this->acreditacion_visual_notas) ?: null,
                'confirmar_sin_evidencia' => $this->confirmar_sin_evidencia,
                'motivo_excepcion_evidencia' => trim($this->motivo_excepcion_evidencia) ?: null,
            ], $user, $evidenceFile, $clientDrawingFile);
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        }

        $this->createdOrderCode = $order->codigo;
        $this->lastPurchaseOrderId = $order->orden_compra_id;

        if ($this->poMode === 'nueva') {
            $this->orden_compra_id = (string) $order->orden_compra_id;
            $this->reset([
                'po_empresa_id',
                'po_cliente_id',
                'po_numero_interno',
                'po_numero_externo',
                'po_fecha_compra',
                'po_fecha_compromiso',
            ]);
        }

        $this->reset([
            'tipo_pedido', 'flujo_entrada', 'evidencia_archivo', 'dibujo_cliente_archivo',
            'medidas_bosquejo', 'acreditacion_visual_notas', 'motivo_excepcion_evidencia',
            'cantidad', 'producto_id', 'material_id', 'nivel_fundicion_id', 'peso_unitario_kg',
            'fecha_semana', 'observaciones', 'modelo_almacen_id', 'modelSearch', 'cotizacion_modelo',
        ]);
        $this->confirmar_sin_evidencia = false;
        $this->requiere_maquinado = null;
        $this->modelLimit = 10;
        $this->onlyClientModels = false;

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

        $materialsQuery = Material::query()->forKind($this->tipo_pedido === 'modelo' ? 'modelo' : 'fundicion');
        $materials = $materialsQuery->orderBy('nombre')->pluck('nombre', 'id')->all();
        if ($materials === []) {
            $materials = Material::query()->orderBy('nombre')->pluck('nombre', 'id')->all();
        }

        $selectedProduct = is_numeric($this->producto_id)
            ? Product::query()->find((int) $this->producto_id, ['id', 'codigo_interno', 'codigo_cliente', 'nombre'])
            : null;

        $activeClientId = $this->resolveActiveClientId();
        $modelLike = trim($this->modelSearch) !== '' ? '%'.trim($this->modelSearch).'%' : null;
        $modelsBase = WarehouseModel::query()
            ->with(['client:id,nombre', 'product:id,codigo_interno,codigo_cliente,nombre'])
            ->when($this->onlyClientModels && $activeClientId !== null, fn ($q) => $q->where('cliente_id', $activeClientId))
            ->when($modelLike, function ($q) use ($modelLike): void {
                $q->where(function ($sub) use ($modelLike): void {
                    $sub->where('codigo_interno', 'like', $modelLike)
                        ->orWhere('nombre', 'like', $modelLike)
                        ->orWhere('zona', 'like', $modelLike)
                        ->orWhere('estante', 'like', $modelLike)
                        ->orWhere('repisa', 'like', $modelLike)
                        ->orWhereHas('client', fn ($c) => $c->where('nombre', 'like', $modelLike))
                        ->orWhereHas('product', fn ($p) => $p->where('nombre', 'like', $modelLike)
                            ->orWhere('codigo_interno', 'like', $modelLike)
                            ->orWhere('codigo_cliente', 'like', $modelLike));
                });
            });

        $warehouseModelsTotal = (clone $modelsBase)->count();
        $warehouseModels = (clone $modelsBase)
            ->orderByDesc('actualizado_en')
            ->orderByDesc('id')
            ->limit($this->modelLimit)
            ->get(['id', 'codigo_interno', 'nombre', 'cliente_id', 'producto_id', 'zona', 'estante', 'repisa']);

        $selectedWarehouseModel = is_numeric($this->modelo_almacen_id)
            ? WarehouseModel::query()->find((int) $this->modelo_almacen_id, ['id', 'codigo_interno', 'nombre', 'zona', 'estante', 'repisa'])
            : null;

        $missingFields = app(OrderIntakeValidator::class)->missingRequiredFields([
            'modo_compra' => $this->poMode,
            'po_empresa_id' => $this->po_empresa_id,
            'po_cliente_id' => $this->po_cliente_id,
            'po_numero_interno' => $this->po_numero_interno,
            'po_numero_externo' => $this->po_numero_externo,
            'po_fecha_compra' => $this->po_fecha_compra,
            'po_fecha_compromiso' => $this->po_fecha_compromiso,
            'orden_compra_id' => $this->orden_compra_id,
            'tipo_pedido' => $this->tipo_pedido,
            'flujo_entrada' => $this->flujo_entrada,
            'medidas_bosquejo' => $this->medidas_bosquejo,
            'confirmar_sin_evidencia' => $this->confirmar_sin_evidencia,
            'motivo_excepcion_evidencia' => $this->motivo_excepcion_evidencia,
            'requiere_maquinado' => $this->requiere_maquinado,
            'producto_id' => $this->producto_id,
            'material_id' => $this->material_id,
            'cantidad' => $this->cantidad,
            'peso_unitario_kg' => $this->peso_unitario_kg,
        ], $this->evidencia_archivo instanceof UploadedFile);

        return view('livewire.planning.sales-order-intake', [
            'companies' => Company::query()->orderBy('codigo')->pluck('nombre', 'id')->all(),
            'clients' => Client::query()->orderBy('nombre')->pluck('nombre', 'id')->all(),
            'purchases' => $purchaseOptions,
            'products' => Product::query()->orderBy('nombre')->pluck('nombre', 'id')->all(),
            'selectedProduct' => $selectedProduct,
            'materials' => $materials,
            'levels' => CastingLevel::dropdownOptions(),
            'warehouseModels' => $warehouseModels,
            'warehouseModelsTotal' => $warehouseModelsTotal,
            'hasActiveClient' => $activeClientId !== null,
            'selectedWarehouseModel' => $selectedWarehouseModel,
            'missingFields' => $missingFields,
            'canSubmit' => $missingFields === [],
        ]);
    }

    private function resolveActiveClientId(): ?int
    {
        if ($this->poMode === 'nueva' && is_numeric($this->po_cliente_id)) {
            return (int) $this->po_cliente_id;
        }
        if ($this->poMode === 'existente' && is_numeric($this->orden_compra_id)) {
            $id = PurchaseOrder::query()->whereKey((int) $this->orden_compra_id)->value('cliente_id');

            return $id !== null ? (int) $id : null;
        }

        return null;
    }

    /** @param array<int, string> $allowedExtensions */
    private function validateUploadedTempFile(string $property, array $allowedExtensions): void
    {
        $this->resetErrorBag($property);
        $file = $this->{$property};

        if (! $file instanceof UploadedFile) {
            return;
        }

        $ext = strtolower((string) (pathinfo($file->getClientOriginalName(), PATHINFO_EXTENSION) ?: $file->getClientOriginalExtension()));
        if (! in_array($ext, $allowedExtensions, true)) {
            $this->{$property} = null;
            $list = strtoupper(implode(', ', $allowedExtensions));
            $this->addError($property, "Formato .{$ext} no permitido aquí. Usa: {$list}.");

            return;
        }

        try {
            $size = (int) ($file->getSize() ?? 0);
        } catch (\Throwable) {
            $size = 0;
        }

        if ($size > AttachmentService::MAX_BYTES) {
            $this->{$property} = null;
            $this->addError($property, 'El archivo excede el tamaño máximo permitido (20 MB).');
        }
    }

    private function currentUser(): ?User
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user;
    }
}
