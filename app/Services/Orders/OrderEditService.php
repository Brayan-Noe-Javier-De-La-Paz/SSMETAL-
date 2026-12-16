<?php

namespace App\Services\Orders;

use App\Models\Attachment;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Services\Engineering\AttachmentService;
use App\Services\Reports\PdfExportService;
use App\Support\Ui\NavBadges;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Edita datos comerciales y técnicos básicos de pedidos ya generados y permite reemplazar su OC interna.
 */
class OrderEditService
{
    public const INTERNAL_PO_CATEGORY = 'orden_compra_interna';

    public const EDITABLE_DRAWING_CATEGORIES = ['dibujo_modelo', 'plano', 'acreditacion_visual', 'foto_modelo'];

    public function __construct(
        private readonly AttachmentService $attachments,
        private readonly PdfExportService $pdf,
    ) {}

    /** @param array<string, mixed> $payload */
    public function updateOrder(int $orderId, array $payload, User $user): Order
    {
        abort_unless($user->activo && $user->canManage(), 403);

        $data = Validator::make($payload, [
            'po_numero_interno' => ['required', 'string', 'max:100'],
            'po_numero_cliente' => ['nullable', 'string', 'max:100'],
            'po_fecha_compra' => ['nullable', 'date'],
            'po_fecha_compromiso' => ['nullable', 'date'],
            'po_observaciones' => ['nullable', 'string', 'max:2000'],
            'producto_id' => ['required', 'integer', 'exists:productos,id'],
            'material_id' => ['required', 'integer', 'exists:materiales,id'],
            'nivel_fundicion_id' => ['nullable', 'integer', 'exists:niveles_fundicion,id'],
            'cantidad' => ['required', 'integer', 'min:1', 'max:1000000'],
            'peso_unitario_kg' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'requiere_maquinado' => ['required', 'boolean'],
            'observaciones' => ['nullable', 'string', 'max:5000'],
            'tipo_pago' => ['nullable', 'string', 'max:50'],
            'monto_total' => ['nullable', 'numeric', 'min:0'],
            'monto_anticipo' => ['nullable', 'numeric', 'min:0'],
            'fecha_proximo_pago' => ['nullable', 'date'],
        ], [
            'po_numero_interno.required' => 'El número de OC interna es obligatorio.',
            'cantidad.min' => 'La cantidad debe ser al menos 1 pieza.',
            'peso_unitario_kg.min' => 'El peso unitario no puede ser negativo.',
        ])->validate();

        return DB::transaction(function () use ($orderId, $data, $user): Order {
            $order = Order::query()->with('purchaseOrder')->lockForUpdate()->findOrFail($orderId);
            $hasWorkOrders = $order->workOrders()->exists();

            $qty = (int) $data['cantidad'];
            $unitKg = (float) $data['peso_unitario_kg'];

            if ($hasWorkOrders) {
                if ($qty !== (int) $order->cantidad || round($unitKg, 3) !== round((float) $order->peso_unitario_kg, 3)) {
                    throw ValidationException::withMessages([
                        'cantidad' => 'Un pedido con OTs generadas conserva su cantidad y peso unitario.',
                    ]);
                }
            } elseif ($order->tipo_pedido === 'fundicion' && $unitKg <= 0) {
                throw ValidationException::withMessages([
                    'peso_unitario_kg' => 'En pedidos de fundición el peso unitario debe ser mayor a 0.',
                ]);
            }

            /** @var PurchaseOrder|null $po */
            $po = $order->purchaseOrder;
            if ($po) {
                $poObs = trim((string) ($data['po_observaciones'] ?? ''));
                $po->update([
                    'numero_interno' => trim((string) $data['po_numero_interno']),
                    'numero_cliente' => trim((string) ($data['po_numero_cliente'] ?? '')) ?: null,
                    'fecha_compra' => $data['po_fecha_compra'] ?? $po->fecha_compra,
                    'fecha_compromiso' => $data['po_fecha_compromiso'] ?: null,
                    'observaciones' => $poObs !== '' ? $poObs : null,
                ]);
            }

            $obs = trim((string) ($data['observaciones'] ?? ''));
            $updates = [
                'producto_id' => (int) $data['producto_id'],
                'material_id' => (int) $data['material_id'],
                'nivel_fundicion_id' => $order->tipo_pedido === 'modelo'
                    ? null
                    : (! empty($data['nivel_fundicion_id']) ? (int) $data['nivel_fundicion_id'] : $order->nivel_fundicion_id),
                'requiere_maquinado' => $order->tipo_pedido === 'modelo' ? false : (bool) $data['requiere_maquinado'],
                'observaciones' => $obs !== '' ? $obs : null,
            ];

            if (! $hasWorkOrders) {
                $updates['cantidad'] = $qty;
                $updates['cantidad_pendiente'] = $qty;
                $updates['peso_unitario_kg'] = $unitKg;
                $updates['peso_por_fundir_kg'] = round($qty * $unitKg, 3);
            }

            if ($user->canViewFinancials()) {
                $updates['tipo_pago'] = ($data['tipo_pago'] ?? '') !== '' ? $data['tipo_pago'] : null;
                $updates['monto_total'] = isset($data['monto_total']) && $data['monto_total'] !== '' ? (float) $data['monto_total'] : null;
                $updates['monto_anticipo'] = isset($data['monto_anticipo']) && $data['monto_anticipo'] !== '' ? (float) $data['monto_anticipo'] : null;
                $updates['fecha_proximo_pago'] = ! empty($data['fecha_proximo_pago']) ? $data['fecha_proximo_pago'] : null;
            }

            $order->update($updates);

            AuditLog::create([
                'usuario_id' => $user->id,
                'accion' => 'pedido.editado_comercial',
                'entidad' => 'pedidos',
                'entidad_id' => $order->id,
                'detalles' => [
                    'codigo' => $order->codigo,
                    'po_numero_interno' => $po?->numero_interno,
                    'cantidad' => $order->cantidad,
                    'peso_unitario_kg' => $order->peso_unitario_kg,
                ],
            ]);

            $freshOrder = $order->fresh(['purchaseOrder.company', 'purchaseOrder.client', 'product', 'material', 'castingLevel']);
            $this->regenerateInternalPurchaseOrderPdf($freshOrder, $user);

            return $freshOrder;
        }, 3);
    }

    private function regenerateInternalPurchaseOrderPdf(Order $order, User $user): void
    {
        $oldAttachments = Attachment::query()
            ->where('entidad_tipo', Order::class)
            ->where('entidad_id', $order->id)
            ->where('categoria', self::INTERNAL_PO_CATEGORY)
            ->get();

        foreach ($oldAttachments as $old) {
            $oldPath = $old->ruta_storage;
            $old->delete();
            if ($oldPath) {
                AttachmentService::resolveDiskForPath($oldPath)?->delete($oldPath);
            }
        }

        $rawPo = $order->purchaseOrder?->numero_interno ?: $order->codigo;
        $safePo = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) $rawPo) ?: $order->codigo;
        $pdfBytes = $this->pdf->internalPurchaseOrder($order)->output();

        $this->attachments->storeBinary(
            $pdfBytes,
            "OC_Interna_{$safePo}_{$order->codigo}.pdf",
            'pdf',
            'application/pdf',
            Order::class,
            $order->id,
            self::INTERNAL_PO_CATEGORY,
            $user,
            'Respaldo actualizado automáticamente al editar el pedido',
        );
    }

    public function replaceInternalPurchaseOrder(
        int $orderId,
        UploadedFile $file,
        User $user,
        ?string $notes = null,
    ): Attachment {
        abort_unless($user->activo && $user->canManage(), 403);

        $order = Order::query()->findOrFail($orderId);

        /** @var Attachment|null $existing */
        $existing = Attachment::query()
            ->where('entidad_tipo', Order::class)
            ->where('entidad_id', $order->id)
            ->where('categoria', self::INTERNAL_PO_CATEGORY)
            ->latest('id')
            ->first();

        if ($existing) {
            return $this->attachments->replace(
                $existing,
                $file,
                $user,
                $notes,
                [self::INTERNAL_PO_CATEGORY],
            );
        }

        return $this->attachments->store(
            $file,
            Order::class,
            $order->id,
            self::INTERNAL_PO_CATEGORY,
            $user,
            $notes,
        );
    }

    public function replaceDrawingAttachment(
        int $orderId,
        int $attachmentId,
        UploadedFile $file,
        User $user,
        ?string $notes = null,
    ): Attachment {
        abort_unless($user->activo && $user->canManage(), 403);

        $attachment = Attachment::query()
            ->where('id', $attachmentId)
            ->where('entidad_tipo', Order::class)
            ->where('entidad_id', $orderId)
            ->firstOrFail();

        return $this->attachments->replace(
            $attachment,
            $file,
            $user,
            $notes,
            self::EDITABLE_DRAWING_CATEGORIES,
        );
    }

    public function deleteDrawingAttachment(int $orderId, int $attachmentId, User $user): void
    {
        abort_unless($user->activo && $user->canManage(), 403);

        $attachment = Attachment::query()
            ->where('id', $attachmentId)
            ->where('entidad_tipo', Order::class)
            ->where('entidad_id', $orderId)
            ->firstOrFail();

        if (! in_array($attachment->categoria, self::EDITABLE_DRAWING_CATEGORIES, true)) {
            throw ValidationException::withMessages([
                'archivo' => 'Solo se pueden eliminar dibujos o fotos del modelo desde esta vista; la Orden de compra interna solo se puede reemplazar.',
            ]);
        }

        $this->attachments->delete($attachment, $user);
    }

    /**
     * Elimina permanentemente un pedido, sus archivos físicos y registros relacionados (solo Master)
     * dejando trazabilidad completa en bitácora de auditoría.
     */
    public function deleteOrderPermanently(int $orderId, User $user, ?string $reason = null): void
    {
        abort_unless($user->activo && $user->isMaster(), 403);

        DB::transaction(function () use ($orderId, $user, $reason): void {
            $order = Order::query()
                ->with(['purchaseOrder.client:id,nombre', 'purchaseOrder.company:id,codigo', 'product:id,codigo_interno,nombre'])
                ->lockForUpdate()
                ->findOrFail($orderId);

            $purchaseOrderId = $order->orden_compra_id;
            $snapshot = [
                'codigo' => $order->codigo,
                'empresa' => $order->purchaseOrder?->company?->codigo,
                'cliente' => $order->purchaseOrder?->client?->nombre,
                'po_numero_interno' => $order->purchaseOrder?->numero_interno,
                'producto' => $order->product?->nombre,
                'cantidad' => $order->cantidad,
                'motivo' => trim((string) ($reason ?? '')) ?: 'Eliminación definitiva autorizada por Master',
            ];

            // Eliminar archivos adjuntos y sus ficheros físicos
            $attachments = Attachment::query()
                ->where('entidad_tipo', Order::class)
                ->where('entidad_id', $order->id)
                ->get();

            $deletedFiles = [];
            foreach ($attachments as $att) {
                $deletedFiles[] = $att->nombre_original;
                $path = $att->ruta_storage;
                $att->delete();
                if ($path) {
                    AttachmentService::resolveDiskForPath($path)?->delete($path);
                }
            }

            // Eliminar registros dependientes del pedido
            $order->carRequests()->delete();
            $order->checklistSteps()->delete();
            $order->workOrders()->delete();
            Order::query()->where('pedido_padre_id', $order->id)->delete();

            $deletedOrderId = $order->id;
            $order->delete();

            // Si la Orden de compra quedó sin pedidos, eliminarla también
            if ($purchaseOrderId && ! Order::query()->where('orden_compra_id', $purchaseOrderId)->exists()) {
                PurchaseOrder::query()->whereKey($purchaseOrderId)->delete();
            }

            AuditLog::create([
                'usuario_id' => $user->id,
                'accion' => 'pedido.eliminado_master',
                'entidad' => 'pedidos',
                'entidad_id' => $deletedOrderId,
                'detalles' => $snapshot + ['archivos_eliminados' => $deletedFiles],
            ]);

            NavBadges::flush();
        }, 3);
    }
}

