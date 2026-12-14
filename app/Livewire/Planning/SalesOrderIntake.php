<?php

namespace App\Livewire\Planning;

use App\Models\CastingLevel;
use App\Models\Client;
use App\Models\Company;
use App\Models\Material;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Services\Engineering\AttachmentService;
use App\Services\Planning\OrderIntakeService;
use App\Services\Planning\OrderIntakeValidator;
use App\Support\Labels;
use App\Support\Ui\SearchableOptions;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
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

    public string $cotizacion_modelo = '';

    // 4. Datos de la partida
    public string $producto_id = '';

    public string $material_id = '';

    public string $nivel_fundicion_id = '';

    public string $cantidad = '';

    public string $peso_unitario_kg = '';

    public ?bool $requiere_maquinado = null;

    public string $observaciones = '';

    // Condiciones y monto de pago
    public string $tipo_pago = '';

    public string $monto_total = '';

    public string $monto_anticipo = '';

    public string $fecha_proximo_pago = '';

    public ?string $createdOrderCode = null;

    public ?int $createdOrderId = null;

    public ?int $lastPurchaseOrderId = null;

    public function mount(): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canManage(), 403);
        $this->nivel_fundicion_id = $this->defaultCastingLevelId();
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
            $this->dibujo_cliente_archivo = null;
        } elseif ($this->nivel_fundicion_id === '') {
            $this->nivel_fundicion_id = $this->defaultCastingLevelId();
        }

        if ($this->material_id === '' && is_numeric($this->producto_id)) {
            $productMaterialId = Product::query()->whereKey((int) $this->producto_id)->value('material_id');
            $this->material_id = $productMaterialId ? (string) $productMaterialId : '';
        }

        $this->resetErrorBag(['tipo_pedido', 'flujo_entrada', 'requiere_maquinado', 'peso_unitario_kg']);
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
        ]);
        $this->resetErrorBag(['evidencia_archivo', 'dibujo_cliente_archivo']);
    }

    public function updatedTipoPago(string $value): void
    {
        if ($value === '') {
            $this->reset(['monto_total', 'monto_anticipo', 'fecha_proximo_pago']);
        } elseif ($value === 'contado') {
            $this->reset(['monto_anticipo', 'fecha_proximo_pago']);
        } elseif ($value === 'sin_anticipo') {
            $this->monto_anticipo = '';
        } elseif (str_starts_with($value, 'credito_')) {
            $this->fecha_proximo_pago = $this->suggestCreditDueDate($value);
        }

        $this->resetErrorBag(['tipo_pago', 'monto_total', 'monto_anticipo', 'fecha_proximo_pago']);
    }

    public function updatedPoFechaCompra(): void
    {
        if (str_starts_with($this->tipo_pago, 'credito_')) {
            $this->fecha_proximo_pago = $this->suggestCreditDueDate($this->tipo_pago);
        }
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
        }
    }

    public function updatedProductoId(string $value): void
    {
        if (! is_numeric($value)) {
            $this->peso_unitario_kg = '';
            $this->material_id = '';

            return;
        }

        $product = Product::query()->find((int) $value);
        if (! $product) {
            return;
        }

        $this->material_id = $product->material_id ? (string) $product->material_id : '';
        if ($this->tipo_pedido !== 'modelo') {
            $this->peso_unitario_kg = $product->peso_unitario_kg !== null ? (string) $product->peso_unitario_kg : '';
        }
    }

    public function clearEvidenceFile(): void
    {
        $this->evidencia_archivo = null;
        $this->resetErrorBag('evidencia_archivo');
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

        if ($this->material_id === '' && is_numeric($this->producto_id)) {
            $productMaterialId = Product::query()->whereKey((int) $this->producto_id)->value('material_id');
            $this->material_id = $productMaterialId ? (string) $productMaterialId : '';
        }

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
                'observaciones' => trim($this->observaciones) ?: null,
                'tipo_pago' => $this->tipo_pago !== '' ? $this->tipo_pago : null,
                'monto_total' => $this->monto_total !== '' ? $this->monto_total : null,
                'monto_anticipo' => $this->monto_anticipo !== '' ? $this->monto_anticipo : null,
                'fecha_proximo_pago' => $this->fecha_proximo_pago !== '' ? $this->fecha_proximo_pago : null,
                'cotizacion_modelo' => trim($this->cotizacion_modelo) ?: null,
                'medidas_bosquejo' => trim($this->medidas_bosquejo) ?: null,
                'acreditacion_visual_notas' => trim($this->acreditacion_visual_notas) ?: null,
            ], $user, $evidenceFile, $clientDrawingFile);
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        }

        $this->createdOrderCode = $order->codigo;
        $this->createdOrderId = $order->id;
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
            'medidas_bosquejo', 'acreditacion_visual_notas',
            'cantidad', 'producto_id', 'material_id', 'nivel_fundicion_id', 'peso_unitario_kg',
            'observaciones', 'cotizacion_modelo',
            'tipo_pago', 'monto_total', 'monto_anticipo', 'fecha_proximo_pago',
        ]);
        $this->requiere_maquinado = null;
        $this->nivel_fundicion_id = $this->defaultCastingLevelId();

        $this->dispatch('intake-draft-clear');
        $this->dispatch('toast', type: 'success', message: "Pedido {$order->codigo} creado con PDF de OC Interna.");
    }

    public function render(): View
    {
        abort_unless($this->currentUser()?->canManage(), 403);

        $purchaseContext = $this->purchaseContext();
        /** @var EloquentCollection<int, Product> $productRecords */
        $productRecords = Product::query()
            ->with('material:id,nombre')
            ->orderBy('nombre')
            ->get(['id', 'codigo_interno', 'codigo_cliente', 'nombre', 'material_id']);
        /** @var EloquentCollection<int, Client> $clientRecords */
        $clientRecords = Client::query()
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'razon_social', 'rfc', 'uso_cfdi', 'ciudad_estado', 'fecha_constancia_fiscal']);

        $selectedProduct = is_numeric($this->producto_id)
            ? $productRecords->firstWhere('id', (int) $this->producto_id)
            : null;
        $selectedClientId = $purchaseContext['selectedClientId'];
        $selectedClient = $selectedClientId !== null
            ? $clientRecords->firstWhere('id', $selectedClientId)
            : null;
        $selectedLevel = is_numeric($this->nivel_fundicion_id)
            ? CastingLevel::query()->find((int) $this->nivel_fundicion_id)
            : null;
        $missingFields = app(OrderIntakeValidator::class)->missingRequiredFields($this->intakeValidationState());

        return view('livewire.planning.sales-order-intake', [
            'companies' => Company::query()->orderBy('codigo')->pluck('nombre', 'id')->all(),
            'clients' => $clientRecords->pluck('nombre', 'id')->all(),
            'clientOptions' => SearchableOptions::clients($clientRecords),
            'selectedClient' => $selectedClient,
            'purchases' => $purchaseContext['options'],
            'purchaseSearchOptions' => $purchaseContext['searchOptions'],
            'products' => $productRecords->pluck('nombre', 'id')->all(),
            'productOptions' => SearchableOptions::products($productRecords),
            'selectedProduct' => $selectedProduct,
            'levels' => CastingLevel::dropdownOptions(),
            'selectedLevel' => $selectedLevel,
            'totalLevelCharacteristics' => count(CastingLevel::availableCharacteristics()),
            'paymentTermsOptions' => Labels::options('payment_terms'),
            'missingFields' => $missingFields,
            'canSubmit' => $missingFields === [],
        ]);
    }

    /**
     * @return array{options: array<int, string>, searchOptions: array<int, array<string, string>>, selectedClientId: int|null}
     */
    private function purchaseContext(): array
    {
        /** @var EloquentCollection<int, PurchaseOrder> $purchases */
        $purchases = PurchaseOrder::query()
            ->with(['company:id,codigo', 'client:id,nombre'])
            ->whereNotNull('numero_interno')
            ->where('numero_interno', '!=', '')
            ->orderByDesc('id')
            ->limit(60)
            ->get();

        $options = [];
        foreach ($purchases as $po) {
            $ext = $po->numero_externo ? " (Ext: {$po->numero_externo})" : '';
            $options[$po->id] = ($po->company?->codigo ?? '')." · {$po->numero_interno}{$ext} — ".($po->client?->nombre ?? '');
        }

        $selectedClientId = null;
        if ($this->poMode === 'nueva' && is_numeric($this->po_cliente_id)) {
            $selectedClientId = (int) $this->po_cliente_id;
        } elseif ($this->poMode === 'existente' && is_numeric($this->orden_compra_id)) {
            $selectedClientId = $purchases->firstWhere('id', (int) $this->orden_compra_id)?->cliente_id;
        }

        return [
            'options' => $options,
            'searchOptions' => SearchableOptions::purchaseOrders($purchases),
            'selectedClientId' => $selectedClientId,
        ];
    }

    /** @return array<string, mixed> */
    private function intakeValidationState(): array
    {
        return [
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
            'requiere_maquinado' => $this->requiere_maquinado,
            'producto_id' => $this->producto_id,
            'material_id' => $this->material_id,
            'cantidad' => $this->cantidad,
            'peso_unitario_kg' => $this->peso_unitario_kg,
            'tipo_pago' => $this->tipo_pago,
            'monto_total' => $this->monto_total,
            'monto_anticipo' => $this->monto_anticipo,
            'fecha_proximo_pago' => $this->fecha_proximo_pago,
        ];
    }

    private function suggestCreditDueDate(string $paymentType): string
    {
        $days = match ($paymentType) {
            'credito_15' => 15,
            'credito_30' => 30,
            'credito_45' => 45,
            'credito_60' => 60,
            default => 0,
        };

        $base = today();
        if ($this->po_fecha_compra !== '') {
            try {
                $base = CarbonImmutable::parse($this->po_fecha_compra);
            } catch (\Throwable) {
                $base = today();
            }
        }

        return $base->addDays($days)->toDateString();
    }

    private function defaultCastingLevelId(): string
    {
        $id = CastingLevel::defaultLevelId();

        return $id !== null ? (string) $id : '';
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
