<?php

namespace App\Livewire\Planning;

use App\Models\CastingLevel;
use App\Models\Material;
use App\Models\Product;
use App\Models\User;
use App\Services\Engineering\AttachmentService;
use App\Services\Planning\OrderIntakeService;
use App\Services\Planning\OrderIntakeValidator;
use App\Services\Planning\SalesIntakeViewQuery;
use Carbon\CarbonImmutable;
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

    public bool $es_proyecto_nuevo = false;

    /** @var UploadedFile|null */
    public mixed $evidencia_archivo = null;

    /** @var array<int, UploadedFile> */
    public array $evidencia_archivos = [];

    /** @var UploadedFile|null */
    public mixed $dibujo_cliente_archivo = null;

    /** @var array<int, UploadedFile> */
    public array $dibujo_cliente_archivos = [];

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
            'evidencia_archivos',
            'dibujo_cliente_archivo',
            'dibujo_cliente_archivos',
        ]);
        $this->resetErrorBag(['evidencia_archivo', 'evidencia_archivos', 'dibujo_cliente_archivo', 'dibujo_cliente_archivos']);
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
            $this->fecha_proximo_pago = app(OrderIntakeValidator::class)->suggestCreditDueDate($value, $this->po_fecha_compra);
        }

        $this->resetErrorBag(['tipo_pago', 'monto_total', 'monto_anticipo', 'fecha_proximo_pago']);
    }

    public function updatedPoFechaCompra(): void
    {
        if (str_starts_with($this->tipo_pago, 'credito_')) {
            $this->fecha_proximo_pago = app(OrderIntakeValidator::class)->suggestCreditDueDate($this->tipo_pago, $this->po_fecha_compra);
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

    public function createOrder(OrderIntakeService $service, AttachmentService $attachments): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canManage(), 403);
        $this->resetErrorBag();

        $evidenceList = array_values(array_filter($this->evidencia_archivos, static fn ($f): bool => $f instanceof UploadedFile));
        if ($this->evidencia_archivo instanceof UploadedFile) {
            array_unshift($evidenceList, $this->evidencia_archivo);
        }
        $evidenceFile = $evidenceList !== [] ? array_shift($evidenceList) : null;

        $clientDrawingList = array_values(array_filter($this->dibujo_cliente_archivos, static fn ($f): bool => $f instanceof UploadedFile));
        if ($this->dibujo_cliente_archivo instanceof UploadedFile) {
            array_unshift($clientDrawingList, $this->dibujo_cliente_archivo);
        }
        $clientDrawingFile = $clientDrawingList !== [] ? array_shift($clientDrawingList) : null;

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
                'es_proyecto_nuevo' => $this->es_proyecto_nuevo,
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

        $effectiveFlow = $this->tipo_pedido === 'modelo' ? 'sin_modelo' : $this->flujo_entrada;
        $extraEvidenceCategory = $effectiveFlow === 'con_modelo' ? 'acreditacion_visual' : 'dibujo_modelo';
        foreach ($evidenceList as $extraFile) {
            $attachments->store($extraFile, \App\Models\Order::class, $order->id, $extraEvidenceCategory, $user);
        }
        foreach ($clientDrawingList as $extraDrawing) {
            $attachments->store($extraDrawing, \App\Models\Order::class, $order->id, 'plano', $user);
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
            'tipo_pedido', 'flujo_entrada', 'es_proyecto_nuevo', 'evidencia_archivo', 'evidencia_archivos',
            'dibujo_cliente_archivo', 'dibujo_cliente_archivos',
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

    public function render(SalesIntakeViewQuery $query): View
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canManage(), 403);

        return view('livewire.planning.sales-order-intake', $query->build(
            $user,
            $this->intakeValidationState(),
            $this->nivel_fundicion_id,
        ));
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
