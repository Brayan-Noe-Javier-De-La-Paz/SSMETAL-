<?php

namespace App\Services\Planning;

use Illuminate\Http\UploadedFile;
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
            'tipo_pedido' => ['required', Rule::in(['fundicion', 'modelo'])],
            'cantidad' => ['required', 'integer', 'min:1', 'max:1000000'],
            'peso_unitario_kg' => $kind === 'modelo'
                ? ['nullable', 'numeric', 'min:0', 'max:999999999']
                : ['required', 'numeric', 'min:0.001', 'max:999999999'],
            'requiere_maquinado' => $kind === 'fundicion'
                ? ['required', 'boolean']
                : ['nullable', 'boolean'],
            'observaciones' => ['nullable', 'string', 'max:5000'],
            'fecha_semana' => ['nullable', 'date'],
            'modelo_almacen_id' => ['nullable', 'integer', 'exists:modelos_almacen,id'],
            'nuevo_modelo_codigo' => [
                'nullable',
                'string',
                'max:60',
                Rule::unique('modelos_almacen', 'codigo_interno'),
            ],
            'nuevo_modelo_nombre' => ['nullable', 'required_with:nuevo_modelo_codigo', 'string', 'max:180'],
            'nuevo_modelo_zona' => ['nullable', 'string', 'max:60'],
            'nuevo_modelo_estante' => ['nullable', 'string', 'max:40'],
            'nuevo_modelo_repisa' => ['nullable', 'string', 'max:40'],
            'cotizacion_modelo' => ['nullable', 'string', 'max:500'],
            'medidas_bosquejo' => ['nullable', 'string', 'max:2000'],
            'acreditacion_visual_notas' => ['nullable', 'string', 'max:1000'],
            'confirmar_sin_evidencia' => ['nullable', 'boolean'],
            'motivo_excepcion_evidencia' => ['nullable', 'string', 'max:500'],
        ], [
            'nuevo_modelo_codigo.unique' => 'Ya existe un modelo en almacén con ese código interno.',
            'tipo_pedido.required' => 'Selecciona si el pedido es de Fundición o Solo Fabricación de Modelo.',
            'flujo_entrada.required' => 'Indica si necesitan fabricar el modelo o ya existe uno.',
            'requiere_maquinado.required' => 'Indica si las piezas requerirán maquinado posterior.',
            'peso_unitario_kg.required' => 'Captura el peso unitario (kg) para pedidos de fundición.',
            'peso_unitario_kg.min' => 'El peso unitario debe ser mayor a 0 kg en pedidos de fundición.',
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
            'empresa_id' => $payload[$prefix . 'empresa_id'] ?? null,
            'cliente_id' => $payload[$prefix . 'cliente_id'] ?? null,
            'numero_interno' => $payload[$prefix . 'numero_interno'] ?? null,
            'numero_externo' => $payload[$prefix . 'numero_externo'] ?? null,
            'fecha_compra' => $payload[$prefix . 'fecha_compra'] ?? null,
            'fecha_compromiso' => $payload[$prefix . 'fecha_compromiso'] ?? null,
        ];

        $commitmentRules = [$requireCommitment ? 'required' : 'nullable', 'date'];
        if (!empty($source['fecha_compra'])) {
            $commitmentRules[] = 'after_or_equal:' . $prefix . 'fecha_compra';
        }

        $rules = [
            $prefix . 'empresa_id' => ['required', 'integer', 'exists:empresas,id'],
            $prefix . 'cliente_id' => ['required', 'integer', 'exists:clientes,id'],
            $prefix . 'numero_interno' => [
                'nullable',
                'string',
                'max:120',
                Rule::unique('ordenes_compra', 'numero_interno')
                    ->where(fn($q) => $q->where('empresa_id', $source['empresa_id'] ?? null)),
            ],
            $prefix . 'numero_externo' => ['nullable', 'string', 'max:120'],
            $prefix . 'fecha_compra' => ['nullable', 'date'],
            $prefix . 'fecha_compromiso' => $commitmentRules,
        ];

        $input = $prefix === '' ? $source : [
            $prefix . 'empresa_id' => $source['empresa_id'],
            $prefix . 'cliente_id' => $source['cliente_id'],
            $prefix . 'numero_interno' => $source['numero_interno'],
            $prefix . 'numero_externo' => $source['numero_externo'],
            $prefix . 'fecha_compra' => $source['fecha_compra'],
            $prefix . 'fecha_compromiso' => $source['fecha_compromiso'],
        ];

        $validated = Validator::make($input, $rules, [
            $prefix . 'numero_interno.unique' => 'Ese número de compra interno ya existe para la empresa seleccionada.',
            $prefix . 'fecha_compromiso.required' => 'La fecha compromiso es obligatoria para priorizar el Backlog.',
            $prefix . 'fecha_compromiso.after_or_equal' => 'La fecha de compromiso no puede ser anterior a la compra.',
        ])->validate();

        $internal = $this->nullableTrim($validated[$prefix . 'numero_interno'] ?? null);
        $external = $this->nullableTrim($validated[$prefix . 'numero_externo'] ?? null);

        if ($internal === null && $external === null) {
            throw ValidationException::withMessages([
                $prefix . 'numero_interno' => 'Captura al menos el número interno o el externo de compra.',
                $prefix . 'numero_externo' => 'Captura al menos el número interno o el externo de compra.',
            ]);
        }

        return [
            'empresa_id' => (int) $validated[$prefix . 'empresa_id'],
            'cliente_id' => (int) $validated[$prefix . 'cliente_id'],
            'numero_interno' => $internal,
            'numero_externo' => $external,
            'fecha_compra' => $validated[$prefix . 'fecha_compra'] ?? null,
            'fecha_compromiso' => $validated[$prefix . 'fecha_compromiso'] ?? null,
        ];
    }

    /** @param array<string, mixed> $data */
    public function guardEvidenceRule(array $data, string $flow, ?UploadedFile $evidenceFile): ?string
    {
        $hasMeasures = $this->nullableTrim($data['medidas_bosquejo'] ?? null) !== null;
        $hasEvidence = $flow === 'sin_modelo'
            ? ($evidenceFile !== null || $hasMeasures)
            : ($evidenceFile !== null);

        if ($hasEvidence) {
            return null;
        }

        $confirmedException = !empty($data['confirmar_sin_evidencia']);
        $exceptionReason = $this->nullableTrim($data['motivo_excepcion_evidencia'] ?? null);

        if (!$confirmedException) {
            $message = $flow === 'sin_modelo'
                ? 'Adjunta el dibujo/bosquejo o captura las medidas de la pieza (o marca la excepción justificada).'
                : 'Adjunta la acreditación visual del modelo del cliente (o marca la excepción justificada).';

            throw ValidationException::withMessages(['evidencia' => $message]);
        }

        if ($exceptionReason === null || mb_strlen($exceptionReason) < 5) {
            throw ValidationException::withMessages([
                'motivo_excepcion_evidencia' => 'Indica un motivo válido (mínimo 5 caracteres) para ingresar el pedido sin archivo ni medidas.',
            ]);
        }

        return $exceptionReason;
    }

    public function nullableTrim(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $trimmed = trim($value);

        return $trimmed !== '' ? $trimmed : null;
    }

    /**
     * Lista legible de requisitos obligatorios faltantes para habilitar el botón de alta.
     *
     * @param  array<string, mixed>  $state
     * @return array<int, string>
     */
    public function missingRequiredFields(array $state, bool $hasEvidenceFile): array
    {
        $missing = $this->missingPurchaseFields($state);

        $kind = (string) ($state['tipo_pedido'] ?? '');
        if (! in_array($kind, ['fundicion', 'modelo'], true)) {
            $missing[] = 'Tipo de pedido';
        }

        foreach ($this->missingModelAndItemFields($state, $kind, $hasEvidenceFile) as $item) {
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
        if ($this->nullableTrim($state['po_numero_interno'] ?? null) === null
            && $this->nullableTrim($state['po_numero_externo'] ?? null) === null) {
            $missing[] = 'Número de compra (interno o del cliente)';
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
    private function missingModelAndItemFields(array $state, string $kind, bool $hasEvidenceFile): array
    {
        $missing = [];
        $flow = (string) ($state['flujo_entrada'] ?? '');

        if ($kind === 'fundicion' && ! in_array($flow, ['sin_modelo', 'con_modelo'], true)) {
            $missing[] = 'Si requiere fabricar modelo';
        }

        $effectiveFlow = $kind === 'modelo' ? 'sin_modelo' : $flow;
        if (in_array($effectiveFlow, ['sin_modelo', 'con_modelo'], true)) {
            $hasMeasures = $this->nullableTrim($state['medidas_bosquejo'] ?? null) !== null;
            $hasEvidence = $effectiveFlow === 'sin_modelo' ? ($hasEvidenceFile || $hasMeasures) : $hasEvidenceFile;
            $exceptionReason = $this->nullableTrim($state['motivo_excepcion_evidencia'] ?? null);
            $hasValidException = ! empty($state['confirmar_sin_evidencia'])
                && $exceptionReason !== null
                && mb_strlen($exceptionReason) >= 5;

            if (! $hasEvidence && ! $hasValidException) {
                $missing[] = ! empty($state['confirmar_sin_evidencia'])
                    ? 'Motivo para continuar sin archivo (mín. 5 caracteres)'
                    : ($effectiveFlow === 'sin_modelo'
                        ? 'Plano o medidas (o marcar continuar sin plano)'
                        : 'Foto del modelo físico (o marcar continuar sin foto)');
            }
        }

        if ($kind === 'fundicion' && ($state['requiere_maquinado'] ?? null) === null) {
            $missing[] = 'Si requiere maquinado';
        }
        if (! is_numeric($state['producto_id'] ?? null)) {
            $missing[] = 'Producto';
        }
        if (! is_numeric($state['material_id'] ?? null)) {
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

        return $missing;
    }
}

