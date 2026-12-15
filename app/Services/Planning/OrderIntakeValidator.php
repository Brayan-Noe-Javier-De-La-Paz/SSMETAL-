<?php

namespace App\Services\Planning;

use App\Models\Product;
use App\Support\Labels;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Validación unificada y reglas condicionales para el alta comercial de pedidos.
 */
class OrderIntakeValidator
{
    /**
     * @param  array<string, mixed>  $payload
     * @return array{po: array<string, mixed>|null, order: array<string, mixed>, flow: string, kind: string}
     */
    public function validateOrderAndPurchase(array $payload, string $poMode): array
    {
        $kind = (string) ($payload['tipo_pedido'] ?? '');
        $flow = $kind === 'modelo'
            ? 'sin_modelo'
            : (string) ($payload['flujo_entrada'] ?? '');

        $normalized = $payload;
        $normalized['flujo_entrada'] = $flow;
        if ($kind === 'modelo') {
            $normalized['nivel_fundicion_id'] = null;
            $normalized['requiere_maquinado'] = false;
        }
        if (empty($normalized['material_id']) && is_numeric($normalized['producto_id'] ?? null)) {
            $normalized['material_id'] = Product::query()->whereKey((int) $normalized['producto_id'])->value('material_id');
        }

        $paymentType = $this->nullableTrim(is_string($normalized['tipo_pago'] ?? null) ? $normalized['tipo_pago'] : null);
        $normalized['tipo_pago'] = $paymentType;
        $normalized['monto_total'] = ($normalized['monto_total'] ?? '') === '' ? null : $normalized['monto_total'];
        $normalized['monto_anticipo'] = ($normalized['monto_anticipo'] ?? '') === '' ? null : $normalized['monto_anticipo'];
        $normalized['fecha_proximo_pago'] = $this->nullableTrim(
            is_string($normalized['fecha_proximo_pago'] ?? null) ? $normalized['fecha_proximo_pago'] : null,
        );

        $isCreditPayment = $paymentType !== null && str_starts_with($paymentType, 'credito_');
        $requiresNextPaymentDate = match (true) {
            $paymentType === 'sin_anticipo', $isCreditPayment => true,
            $paymentType === 'anticipo' => ! is_numeric($normalized['monto_total'])
                || ! is_numeric($normalized['monto_anticipo'])
                || (float) $normalized['monto_anticipo'] < (float) $normalized['monto_total'],
            default => false,
        };

        $poErrors = null;
        $poData = null;
        if ($poMode === 'nueva') {
            try {
                $poData = $this->validatePurchaseData($normalized, 'po_', true);
            } catch (ValidationException $e) {
                $poErrors = $e->validator->errors();
            }
        }

        $orderValidator = Validator::make($normalized, [
            'orden_compra_id' => $poMode === 'existente'
                ? ['required', 'integer', 'exists:ordenes_compra,id']
                : ['nullable', 'integer', 'exists:ordenes_compra,id'],
            'producto_id' => ['required', 'integer', 'exists:productos,id'],
            'material_id' => ['required', 'integer', 'exists:materiales,id'],
            'nivel_fundicion_id' => ['nullable', 'integer', 'exists:niveles_fundicion,id'],
            'flujo_entrada' => ['required', Rule::in(['con_modelo', 'sin_modelo'])],
            'es_proyecto_nuevo' => ['nullable', 'boolean'],
            'tipo_pedido' => ['required', Rule::in(['fundicion', 'modelo'])],
            'cantidad' => ['required', 'integer', 'min:1', 'max:1000000'],
            'peso_unitario_kg' => $kind === 'modelo'
                ? ['nullable', 'numeric', 'min:0', 'max:999999999']
                : ['required', 'numeric', 'min:0.001', 'max:999999999'],
            'requiere_maquinado' => $kind === 'fundicion'
                ? ['required', 'boolean']
                : ['nullable', 'boolean'],
            'observaciones' => ['nullable', 'string', 'max:5000'],
            'tipo_pago' => ['nullable', 'string', Rule::in(array_keys(Labels::options('payment_terms')))],
            'monto_total' => $paymentType !== null
                ? ['required', 'numeric', 'min:0.01', 'max:999999999.99']
                : ['nullable', 'numeric', 'min:0.01', 'max:999999999.99'],
            'monto_anticipo' => match (true) {
                $paymentType === 'anticipo' => ['required', 'numeric', 'min:0.01', 'lte:monto_total'],
                $isCreditPayment => ['nullable', 'numeric', 'min:0', 'lte:monto_total'],
                default => ['nullable', 'numeric', 'min:0', 'max:999999999.99'],
            },
            'fecha_proximo_pago' => $requiresNextPaymentDate
                ? ['required', 'date']
                : ['nullable', 'date'],
            'cotizacion_modelo' => ['nullable', 'string', 'max:500'],
            'medidas_bosquejo' => ['nullable', 'string', 'max:2000'],
            'acreditacion_visual_notas' => ['nullable', 'string', 'max:1000'],
        ], [
            'tipo_pedido.required' => 'Selecciona si el pedido es de Fundición o Solo Fabricación de Modelo.',
            'flujo_entrada.required' => 'Indica si necesitan fabricar el modelo o ya existe uno.',
            'requiere_maquinado.required' => 'Indica si las piezas requerirán maquinado posterior.',
            'peso_unitario_kg.required' => 'Captura el peso unitario (kg) para pedidos de fundición.',
            'peso_unitario_kg.min' => 'El peso unitario debe ser mayor a 0 kg en pedidos de fundición.',
            'tipo_pago.required' => 'Selecciona una modalidad de pago.',
            'tipo_pago.in' => 'Selecciona una modalidad de pago válida.',
            'monto_total.required' => 'Captura el monto total acordado del pedido.',
            'monto_total.min' => 'El monto total del pedido debe ser mayor a $0.00.',
            'monto_anticipo.required' => 'Captura el monto del anticipo o abono recibido.',
            'monto_anticipo.min' => 'El anticipo debe ser mayor a $0.00.',
            'monto_anticipo.lte' => 'El anticipo no puede ser mayor al precio total del pedido.',
            'fecha_proximo_pago.required' => 'Indica la fecha próxima en que se liquidará el pago.',
        ]);

        if ($poErrors !== null || $orderValidator->fails()) {
            $bag = $orderValidator->errors();
            if ($poErrors !== null) {
                $bag->merge($poErrors);
            }

            throw ValidationException::withMessages($bag->toArray());
        }

        return [
            'po' => $poData,
            'order' => $orderValidator->validated(),
            'flow' => $flow,
            'kind' => $kind,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function validatePurchaseData(array $payload, string $prefix = '', bool $requireCommitment = true): array
    {
        $source = $prefix === '' ? $payload : [
            'empresa_id' => $payload[$prefix.'empresa_id'] ?? null,
            'cliente_id' => $payload[$prefix.'cliente_id'] ?? null,
            'numero_interno' => $payload[$prefix.'numero_interno'] ?? null,
            'numero_externo' => $payload[$prefix.'numero_externo'] ?? null,
            'fecha_compra' => $payload[$prefix.'fecha_compra'] ?? null,
            'fecha_compromiso' => $payload[$prefix.'fecha_compromiso'] ?? null,
        ];

        $internal = $this->nullableTrim(is_string($source['numero_interno'] ?? null) ? $source['numero_interno'] : null);
        $external = $this->nullableTrim(is_string($source['numero_externo'] ?? null) ? $source['numero_externo'] : null);

        $commitmentRules = [$requireCommitment ? 'required' : 'nullable', 'date'];
        if (! empty($source['fecha_compra'])) {
            $commitmentRules[] = 'after_or_equal:'.$prefix.'fecha_compra';
        }

        $rules = [
            $prefix.'empresa_id' => ['required', 'integer', 'exists:empresas,id'],
            $prefix.'cliente_id' => ['required', 'integer', 'exists:clientes,id'],
            $prefix.'numero_interno' => [
                'required',
                'string',
                'max:120',
                Rule::unique('ordenes_compra', 'numero_interno'),
            ],
            $prefix.'numero_externo' => ['nullable', 'string', 'max:120'],
            $prefix.'fecha_compra' => ['nullable', 'date'],
            $prefix.'fecha_compromiso' => $commitmentRules,
        ];

        $input = [
            $prefix.'empresa_id' => $source['empresa_id'] ?? null,
            $prefix.'cliente_id' => $source['cliente_id'] ?? null,
            $prefix.'numero_interno' => $internal,
            $prefix.'numero_externo' => $external,
            $prefix.'fecha_compra' => $source['fecha_compra'] ?? null,
            $prefix.'fecha_compromiso' => $source['fecha_compromiso'] ?? null,
        ];

        $validated = Validator::make($input, $rules, [
            $prefix.'numero_interno.required' => 'La Orden de Compra Interna es obligatoria para subir pedidos al Backlog.',
            $prefix.'numero_interno.unique' => 'Esa Orden de Compra Interna ya existe en el sistema. No se permiten duplicados.',
            $prefix.'fecha_compromiso.required' => 'La fecha compromiso es obligatoria para priorizar el Backlog.',
            $prefix.'fecha_compromiso.after_or_equal' => 'La fecha de compromiso no puede ser anterior a la compra.',
        ])->validate();

        return [
            'empresa_id' => (int) $validated[$prefix.'empresa_id'],
            'cliente_id' => (int) $validated[$prefix.'cliente_id'],
            'numero_interno' => $internal,
            'numero_externo' => $external,
            'fecha_compra' => $validated[$prefix.'fecha_compra'] ?? null,
            'fecha_compromiso' => $validated[$prefix.'fecha_compromiso'] ?? null,
        ];
    }

    public function nullableTrim(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $trimmed = trim($value);

        return $trimmed !== '' ? $trimmed : null;
    }

    public function suggestCreditDueDate(string $paymentType, ?string $purchaseDate = null): string
    {
        $days = match ($paymentType) {
            'credito_15' => 15,
            'credito_30' => 30,
            'credito_45' => 45,
            'credito_60' => 60,
            default => 0,
        };

        $base = \Carbon\CarbonImmutable::today();
        if ($purchaseDate !== null && trim($purchaseDate) !== '') {
            try {
                $base = \Carbon\CarbonImmutable::parse($purchaseDate);
            } catch (\Throwable) {
                $base = \Carbon\CarbonImmutable::today();
            }
        }

        return $base->addDays($days)->toDateString();
    }

    /**
     * Lista legible de requisitos obligatorios faltantes para habilitar el botón de alta.
     *
     * @param  array<string, mixed>  $state
     * @return array<int, string>
     */
    public function missingRequiredFields(array $state, bool $hasEvidenceFile = false): array
    {
        $missing = $this->missingPurchaseFields($state);

        $kind = (string) ($state['tipo_pedido'] ?? '');
        if (! in_array($kind, ['fundicion', 'modelo'], true)) {
            $missing[] = 'Tipo de pedido';
        }

        foreach ($this->missingModelAndItemFields($state, $kind) as $item) {
            $missing[] = $item;
        }

        return $missing;
    }

    /**
     * @param  array<string, mixed>  $state
     * @return array<int, string>
     */
    private function missingPurchaseFields(array $state): array
    {
        if (($state['modo_compra'] ?? 'nueva') === 'existente') {
            return is_numeric($state['orden_compra_id'] ?? null) ? [] : ['Orden de compra existente'];
        }

        $missing = [];
        if (! is_numeric($state['po_empresa_id'] ?? null)) {
            $missing[] = 'Empresa';
        }
        if (! is_numeric($state['po_cliente_id'] ?? null)) {
            $missing[] = 'Cliente';
        }
        if ($this->nullableTrim($state['po_numero_interno'] ?? null) === null) {
            $missing[] = 'Orden de compra interna';
        }

        $buyDate = $this->nullableTrim($state['po_fecha_compra'] ?? null);
        $commitDate = $this->nullableTrim($state['po_fecha_compromiso'] ?? null);
        if ($commitDate === null) {
            $missing[] = 'Fecha compromiso';
        } elseif ($buyDate !== null && $commitDate < $buyDate) {
            $missing[] = 'Fecha compromiso válida';
        }

        return $missing;
    }

    /**
     * @param  array<string, mixed>  $state
     * @return array<int, string>
     */
    private function missingModelAndItemFields(array $state, string $kind): array
    {
        $missing = [];
        $flow = (string) ($state['flujo_entrada'] ?? '');

        if ($kind === 'fundicion' && ! in_array($flow, ['sin_modelo', 'con_modelo'], true)) {
            $missing[] = 'Si requiere fabricar modelo';
        }

        if ($kind === 'fundicion' && ($state['requiere_maquinado'] ?? null) === null) {
            $missing[] = 'Si requiere maquinado';
        }
        if (! is_numeric($state['producto_id'] ?? null)) {
            $missing[] = 'Producto';
        } elseif (! is_numeric($state['material_id'] ?? null)) {
            $missing[] = 'Material';
        }
        $qty = $state['cantidad'] ?? null;
        if (! is_numeric($qty) || (int) $qty < 1) {
            $missing[] = 'Cantidad';
        }
        if ($kind === 'fundicion') {
            $unitKg = $state['peso_unitario_kg'] ?? null;
            if (! is_numeric($unitKg) || (float) $unitKg <= 0) {
                $missing[] = 'Peso unitario (kg)';
            }
        }

        $paymentType = $this->nullableTrim(is_string($state['tipo_pago'] ?? null) ? $state['tipo_pago'] : null);
        if ($paymentType !== null) {
            $totalAmount = $state['monto_total'] ?? null;
            $depositAmount = $state['monto_anticipo'] ?? null;
            $nextDate = $this->nullableTrim(is_string($state['fecha_proximo_pago'] ?? null) ? $state['fecha_proximo_pago'] : null);

            if (! is_numeric($totalAmount) || (float) $totalAmount <= 0) {
                $missing[] = 'Monto total del pedido';
            }
            if ($paymentType === 'anticipo' && (! is_numeric($depositAmount) || (float) $depositAmount <= 0)) {
                $missing[] = 'Anticipo recibido';
            }
            $needsDate = $paymentType === 'sin_anticipo'
                || str_starts_with($paymentType, 'credito_')
                || ($paymentType === 'anticipo' && (! is_numeric($totalAmount) || ! is_numeric($depositAmount) || (float) $depositAmount < (float) $totalAmount));
            if ($needsDate && $nextDate === null) {
                $missing[] = 'Fecha de próximo pago';
            }
        }

        return $missing;
    }
}
