<?php

namespace App\Services\Catalogs;

use App\Models\AuditLog;
use App\Models\CastingLevel;
use App\Models\Client;
use App\Models\Material;
use App\Models\Product;
use App\Models\User;
use App\Support\AuditLogPresenter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Alta rápida y reutilizable de clientes, materiales, productos y niveles desde flujos operativos o catálogos.
 */
class QuickCatalogService
{
    /** @param array<string, mixed> $payload */
    public function createClient(array $payload, User $user): Client
    {
        abort_unless($user->canManage(), 403);

        $data = Validator::make($payload, [
            'nombre' => ['required', 'string', 'max:255', Rule::unique('clientes', 'nombre')],
            'razon_social' => ['nullable', 'string', 'max:255'],
            'rfc' => ['nullable', 'string', 'max:30'],
            'correo' => ['nullable', 'email', 'max:255'],
            'telefono' => ['nullable', 'string', 'max:40'],
            'contacto_nombre' => ['nullable', 'string', 'max:180'],
            'contacto_puesto' => ['nullable', 'string', 'max:120'],
            'direccion_fiscal' => ['nullable', 'string', 'max:500'],
            'direccion_entrega' => ['nullable', 'string', 'max:500'],
            'ciudad_estado' => ['nullable', 'string', 'max:160'],
            'condiciones_pago' => ['nullable', 'string', 'max:120'],
            'notas' => ['nullable', 'string', 'max:3000'],
        ], [
            'nombre.unique' => 'Ya existe un cliente registrado con ese nombre.',
        ])->validate();

        /** @var Client $client */
        $client = $this->persist('clientes', new Client, [
            'nombre' => trim($data['nombre']),
            'razon_social' => $this->nullableTrim($data['razon_social'] ?? null),
            'rfc' => $this->nullableTrim($data['rfc'] ?? null),
            'correo' => $this->nullableTrim($data['correo'] ?? null),
            'telefono' => $this->nullableTrim($data['telefono'] ?? null),
            'contacto_nombre' => $this->nullableTrim($data['contacto_nombre'] ?? null),
            'contacto_puesto' => $this->nullableTrim($data['contacto_puesto'] ?? null),
            'direccion_fiscal' => $this->nullableTrim($data['direccion_fiscal'] ?? null),
            'direccion_entrega' => $this->nullableTrim($data['direccion_entrega'] ?? null),
            'ciudad_estado' => $this->nullableTrim($data['ciudad_estado'] ?? null),
            'condiciones_pago' => $this->nullableTrim($data['condiciones_pago'] ?? null),
            'notas' => $this->nullableTrim($data['notas'] ?? null),
        ], $user);

        return $client;
    }

    /** @param array<string, mixed> $payload */
    public function createMaterial(array $payload, User $user): Material
    {
        abort_unless($user->canManage(), 403);

        $data = Validator::make($payload, [
            'nombre' => ['required', 'string', 'max:255', Rule::unique('materiales', 'nombre')],
            'tipo' => ['required', Rule::in(['fundicion', 'modelo'])],
            'familia_carga' => ['nullable', 'string', 'max:60'],
            'descripcion' => ['nullable', 'string', 'max:3000'],
        ], [
            'nombre.unique' => 'Ya existe un material registrado con ese nombre.',
        ])->validate();

        /** @var Material $material */
        $material = $this->persist('materiales', new Material, [
            'nombre' => trim($data['nombre']),
            'tipo' => $data['tipo'],
            'familia_carga' => $data['tipo'] === 'fundicion' ? Material::normalizeLoadGroup($data['familia_carga'] ?? null) : null,
            'descripcion' => $this->nullableTrim($data['descripcion'] ?? null),
        ], $user);

        return $material;
    }

    /** @param array<string, mixed> $payload */
    public function createProduct(array $payload, User $user): Product
    {
        abort_unless($user->canManage(), 403);

        $data = Validator::make($payload, [
            'codigo_interno' => [
                'required',
                'string',
                'max:255',
                Rule::unique('productos', 'codigo_interno')
                    ->where('nombre', $payload['nombre'] ?? null)
                    ->where('material_id', $payload['material_id'] ?? null),
            ],
            'codigo_cliente' => ['nullable', 'string', 'max:120'],
            'nombre' => ['required', 'string', 'max:500'],
            'material_id' => ['required', 'integer', 'exists:materiales,id'],
            'peso_unitario_kg' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'requiere_maquinado' => ['nullable', 'boolean'],
        ], [
            'codigo_interno.unique' => 'Ya existe un producto con ese código interno, nombre y material.',
        ])->validate();

        /** @var Product $product */
        $product = $this->persist('productos', new Product, [
            'codigo_interno' => trim($data['codigo_interno']),
            'codigo_cliente' => $this->nullableTrim($data['codigo_cliente'] ?? null),
            'nombre' => trim($data['nombre']),
            'material_id' => (int) $data['material_id'],
            'peso_unitario_kg' => (float) $data['peso_unitario_kg'],
            'requiere_maquinado' => ! empty($data['requiere_maquinado']),
        ], $user);

        return $product;
    }

    /** @param array<string, mixed> $payload */
    public function createLevel(array $payload, User $user): CastingLevel
    {
        abort_unless($user->canManage(), 403);

        $data = Validator::make($payload, [
            'nivel' => ['required', 'integer', 'between:1,255'],
            'nombre' => ['nullable', 'string', 'max:255'],
        ], [
            'nivel.required' => 'Captura el número de nivel.',
            'nivel.between' => 'El nivel debe ser un número entre 1 y 255.',
        ])->validate();

        $nivel = (int) $data['nivel'];
        $resolvedName = $this->nullableTrim($data['nombre'] ?? null) ?? "Nivel {$nivel}";

        if (CastingLevel::query()->where('nivel', $nivel)->where('nombre', $resolvedName)->exists()) {
            throw ValidationException::withMessages([
                'nombre' => "Ya existe el nivel {$nivel} con ese mismo nombre o descripción.",
            ]);
        }

        /** @var CastingLevel $level */
        $level = $this->persist('levels', new CastingLevel, [
            'nivel' => $nivel,
            'nombre' => $resolvedName,
        ], $user);

        return $level;
    }

    /** @param array<string, mixed> $attributes */
    private function persist(string $catalog, Model $model, array $attributes, User $user): Model
    {
        return DB::transaction(function () use ($catalog, $model, $attributes, $user): Model {
            $model->fill($attributes)->save();

            AuditLog::create([
                'usuario_id' => $user->id,
                'accion' => 'catalogo.guardado',
                'entidad' => $catalog,
                'entidad_id' => $model->getKey(),
                'detalles' => AuditLogPresenter::catalogDetails($catalog, $model, true, 'Alta rápida'),
            ]);

            return $model->refresh();
        }, 3);
    }

    private function nullableTrim(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $trimmed = trim($value);

        return $trimmed !== '' ? $trimmed : null;
    }
}
