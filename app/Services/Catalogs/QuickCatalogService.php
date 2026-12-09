<?php

namespace App\Services\Catalogs;

use App\Models\AuditLog;
use App\Models\CastingLevel;
use App\Models\Client;
use App\Models\Material;
use App\Models\Product;
use App\Models\User;
use App\Services\Engineering\AttachmentService;
use App\Support\AuditLogPresenter;
use App\Support\Format;
use App\Support\InputRules;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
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
    public function createClient(array $payload, User $user, ?UploadedFile $fiscalCertificate = null): Client
    {
        abort_unless($user->canManage(), 403);

        $normalized = $payload;
        $normalized['rfc'] = InputRules::normalizeRfc(is_string($payload['rfc'] ?? null) ? $payload['rfc'] : null);
        $usoCfdi = $this->nullableTrim(is_string($payload['uso_cfdi'] ?? null) ? $payload['uso_cfdi'] : null);
        $normalized['uso_cfdi'] = $usoCfdi !== null ? mb_strtoupper($usoCfdi) : null;
        $normalized['fecha_constancia_fiscal'] = $fiscalCertificate !== null
            ? $this->nullableTrim(
                is_string($payload['fecha_constancia_fiscal'] ?? null) ? $payload['fecha_constancia_fiscal'] : null,
            )
            : null;
        $normalized['correo_empresa'] = InputRules::normalizeEmail(is_string($payload['correo_empresa'] ?? null) ? $payload['correo_empresa'] : null);
        $normalized['telefono'] = InputRules::normalizePhone(is_string($payload['telefono'] ?? null) ? $payload['telefono'] : null);
        $normalized['correo'] = InputRules::normalizeEmail(is_string($payload['correo'] ?? null) ? $payload['correo'] : null);
        $normalized['contacto_titulo'] = $this->nullableTrim(is_string($payload['contacto_titulo'] ?? null) ? $payload['contacto_titulo'] : null);
        $normalized['contacto_nombres'] = $this->nullableTrim(is_string($payload['contacto_nombres'] ?? null) ? $payload['contacto_nombres'] : null);
        $normalized['contacto_apellido_paterno'] = $this->nullableTrim(is_string($payload['contacto_apellido_paterno'] ?? null) ? $payload['contacto_apellido_paterno'] : null);
        $normalized['contacto_apellido_materno'] = $this->nullableTrim(is_string($payload['contacto_apellido_materno'] ?? null) ? $payload['contacto_apellido_materno'] : null);
        $normalized['contacto_nombre'] = $this->nullableTrim(is_string($payload['contacto_nombre'] ?? null) ? $payload['contacto_nombre'] : null);

        $data = Validator::make(
            $normalized,
            InputRules::clientRules(null, $fiscalCertificate !== null),
            InputRules::clientMessages(),
        )->validate();

        if ($fiscalCertificate !== null) {
            Validator::make(
                ['constancia_fiscal' => $fiscalCertificate],
                ['constancia_fiscal' => InputRules::fiscalCertificateFileRules()],
                InputRules::clientMessages(),
            )->validate();
        }

        $composedContact = Client::composeContactFullName(
            $data['contacto_titulo'] ?? null,
            $data['contacto_nombres'] ?? null,
            $data['contacto_apellido_paterno'] ?? null,
            $data['contacto_apellido_materno'] ?? null,
        );

        $addresses = Client::resolveAddressesForSave(
            $data,
            array_key_exists('direccion_fiscal_datos', $payload) || array_key_exists('direccion_entrega_datos', $payload),
        );

        return DB::transaction(function () use ($data, $user, $fiscalCertificate, $composedContact, $addresses): Client {
            /** @var Client $client */
            $client = $this->persist('clientes', new Client, [
                'nombre' => trim($data['nombre']),
                'razon_social' => $this->nullableTrim($data['razon_social'] ?? null),
                'rfc' => $data['rfc'] ?? null,
                'uso_cfdi' => $data['uso_cfdi'] ?? null,
                'correo_empresa' => $data['correo_empresa'] ?? null,
                'fecha_constancia_fiscal' => $data['fecha_constancia_fiscal'] ?? null,
                'correo' => $data['correo'] ?? null,
                'telefono' => $data['telefono'] ?? null,
                'contacto_titulo' => $data['contacto_titulo'] ?? null,
                'contacto_nombres' => $data['contacto_nombres'] ?? null,
                'contacto_apellido_paterno' => $data['contacto_apellido_paterno'] ?? null,
                'contacto_apellido_materno' => $data['contacto_apellido_materno'] ?? null,
                'contacto_nombre' => $composedContact ?? ($data['contacto_nombre'] ?? null),
                'contacto_puesto' => $this->nullableTrim($data['contacto_puesto'] ?? null),
                'direccion_fiscal' => $addresses['direccion_fiscal'],
                'direccion_fiscal_datos' => $addresses['direccion_fiscal_datos'],
                'direccion_entrega' => $addresses['direccion_entrega'],
                'direccion_entrega_datos' => $addresses['direccion_entrega_datos'],
                'ciudad_estado' => $addresses['ciudad_estado'],
                'condiciones_pago' => $this->nullableTrim($data['condiciones_pago'] ?? null),
                'notas' => $this->nullableTrim($data['notas'] ?? null),
            ], $user);

            if ($fiscalCertificate !== null) {
                $note = $client->fecha_constancia_fiscal
                    ? 'Constancia emitida el '.Format::date($client->fecha_constancia_fiscal)
                    : 'Constancia de Situación Fiscal';

                app(AttachmentService::class)->store(
                    $fiscalCertificate,
                    Client::class,
                    $client->id,
                    'constancia_situacion_fiscal',
                    $user,
                    $note,
                );
            }

            return $client;
        }, 3);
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

        $normalized = $payload;
        $internalCode = mb_strtoupper(trim((string) ($payload['codigo_interno'] ?? '')));
        $normalized['codigo_interno'] = $internalCode;

        $data = Validator::make($normalized, [
            'codigo_interno' => [
                'required',
                'string',
                'max:255',
                Rule::unique('productos', 'codigo_interno'),
                static function (string $attribute, mixed $value, \Closure $fail): void {
                    $code = mb_strtoupper(trim((string) $value));
                    if ($code !== '' && Product::query()->whereRaw('UPPER(codigo_interno) = ?', [$code])->exists()) {
                        $fail('Ese código interno ya está registrado en el sistema. Cada variante o material debe tener un código interno único.');
                    }
                },
            ],
            'codigo_cliente' => ['nullable', 'string', 'max:120'],
            'nombre' => ['required', 'string', 'max:500'],
            'material_id' => ['required', 'integer', 'exists:materiales,id'],
            'peso_unitario_kg' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'requiere_maquinado' => ['nullable', 'boolean'],
        ], [
            'codigo_interno.unique' => 'Ese código interno ya está registrado en el sistema. Cada variante o material debe tener un código interno único.',
        ])->validate();

        /** @var Product $product */
        $product = $this->persist('productos', new Product, [
            'codigo_interno' => $internalCode,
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
            'caracteristicas' => ['nullable', 'array'],
            'caracteristicas.*' => ['nullable', 'string', 'max:120'],
            'es_predeterminado' => ['nullable', 'boolean'],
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

        $characteristics = array_key_exists('caracteristicas', $payload)
            ? CastingLevel::normalizeCharacteristics($data['caracteristicas'] ?? [])
            : CastingLevel::defaultCharacteristicsForLevel($nivel);

        $isDefault = ! empty($data['es_predeterminado']);

        if ($isDefault) {
            CastingLevel::query()->update(['es_predeterminado' => false]);
        }

        /** @var CastingLevel $level */
        $level = $this->persist('levels', new CastingLevel, [
            'nivel' => $nivel,
            'nombre' => $resolvedName,
            'caracteristicas' => $characteristics,
            'es_predeterminado' => $isDefault,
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
