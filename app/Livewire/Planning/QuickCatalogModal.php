<?php

namespace App\Livewire\Planning;

use App\Models\CastingLevel;
use App\Models\Material;
use App\Models\User;
use App\Services\Catalogs\QuickCatalogService;
use App\Support\Labels;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use Livewire\Component;

class QuickCatalogModal extends Component
{
    public bool $open = false;

    public string $kind = 'client';

    public string $clientMode = 'simple';

    // Cliente (básico + extenso)
    public string $client_nombre = '';

    public string $client_razon_social = '';

    public string $client_rfc = '';

    public string $client_correo = '';

    public string $client_telefono = '';

    public string $client_contacto_nombre = '';

    public string $client_contacto_puesto = '';

    public string $client_ciudad_estado = '';

    public string $client_direccion_fiscal = '';

    public string $client_direccion_entrega = '';

    public string $client_condiciones_pago = '';

    public string $client_notas = '';

    // Material
    public string $material_nombre = '';

    public string $material_tipo = 'fundicion';

    public string $material_familia_carga = '';

    public bool $creatingLoadGroup = false;

    public string $material_nuevo_grupo_carga = '';

    public string $material_descripcion = '';

    // Producto
    public string $product_codigo_interno = '';

    public string $product_codigo_cliente = '';

    public string $product_nombre = '';

    public string $product_material_id = '';

    public string $product_peso_unitario_kg = '';

    public bool $product_requiere_maquinado = false;

    // Nivel de fundición
    public string $level_nivel = '';

    public string $level_nombre = '';

    #[On('open-quick-catalog')]
    public function open(string $kind, string $defaultMaterialKind = 'fundicion'): void
    {
        abort_unless($this->currentUser()?->canManage(), 403);

        if (! in_array($kind, ['client', 'material', 'product', 'level'], true)) {
            return;
        }

        $this->resetFields();
        $this->kind = $kind;
        $this->material_tipo = $defaultMaterialKind === 'modelo' ? 'modelo' : 'fundicion';
        $this->open = true;
        $this->resetErrorBag();
    }

    public function setClientMode(string $mode): void
    {
        abort_unless($this->currentUser()?->canManage(), 403);
        if (in_array($mode, ['simple', 'extenso'], true)) {
            $this->clientMode = $mode;
        }
    }

    public function close(): void
    {
        $this->open = false;
        $this->resetErrorBag();
    }

    public function switchToMaterial(): void
    {
        abort_unless($this->currentUser()?->canManage(), 403);
        $this->kind = 'material';
        $this->material_tipo = 'fundicion';
        $this->resetErrorBag();
    }

    public function toggleNewLoadGroup(): void
    {
        abort_unless($this->currentUser()?->canManage(), 403);
        $this->creatingLoadGroup = ! $this->creatingLoadGroup;
        if ($this->creatingLoadGroup) {
            $this->material_familia_carga = '';
        } else {
            $this->material_nuevo_grupo_carga = '';
        }
        $this->resetErrorBag(['material_familia_carga', 'material_nuevo_grupo_carga']);
    }

    public function save(QuickCatalogService $service): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canManage(), 403);
        $this->resetErrorBag();

        try {
            [$createdId, $label] = match ($this->kind) {
                'client' => $this->saveClient($service, $user),
                'material' => $this->saveMaterial($service, $user),
                'level' => $this->saveLevel($service, $user),
                default => $this->saveProduct($service, $user),
            };
        } catch (ValidationException $e) {
            $this->setErrorBag($this->mapErrorKeys($e->validator->errors()->toArray()));

            return;
        }

        $createdKind = $this->kind;
        $this->resetFields();
        $this->open = false;
        $this->dispatch('quick-catalog-created', kind: $createdKind, id: $createdId);
        $this->dispatch('toast', type: 'success', message: "{$label} registrado y seleccionado.");
    }

    public function render(): View
    {
        abort_unless($this->currentUser()?->canManage(), 403);

        return view('livewire.planning.quick-catalog-modal', [
            'materials' => Material::query()->orderBy('nombre')->pluck('nombre', 'id')->all(),
            'materialKindOptions' => Labels::options('material_kind'),
            'materialLoadFamilyOptions' => Material::loadGroupOptions(),
            'canSave' => $this->canSave(),
        ]);
    }

    private function canSave(): bool
    {
        return match ($this->kind) {
            'client' => trim($this->client_nombre) !== '',
            'material' => trim($this->material_nombre) !== ''
                && in_array($this->material_tipo, ['fundicion', 'modelo'], true)
                && (! ($this->material_tipo === 'fundicion' && $this->creatingLoadGroup) || trim($this->material_nuevo_grupo_carga) !== ''),
            'product' => trim($this->product_codigo_interno) !== ''
                && trim($this->product_nombre) !== ''
                && is_numeric($this->product_material_id)
                && is_numeric($this->product_peso_unitario_kg)
                && (float) $this->product_peso_unitario_kg >= 0,
            'level' => is_numeric($this->level_nivel)
                && (int) $this->level_nivel >= 1
                && (int) $this->level_nivel <= 255,
            default => false,
        };
    }

    /** @return array{0: int, 1: string} */
    private function saveClient(QuickCatalogService $service, User $user): array
    {
        $client = $service->createClient([
            'nombre' => $this->client_nombre,
            'razon_social' => $this->client_razon_social,
            'rfc' => $this->client_rfc,
            'correo' => $this->client_correo,
            'telefono' => $this->client_telefono,
            'contacto_nombre' => $this->client_contacto_nombre,
            'contacto_puesto' => $this->client_contacto_puesto,
            'ciudad_estado' => $this->client_ciudad_estado,
            'direccion_fiscal' => $this->client_direccion_fiscal,
            'direccion_entrega' => $this->client_direccion_entrega,
            'condiciones_pago' => $this->client_condiciones_pago,
            'notas' => $this->client_notas,
        ], $user);

        return [$client->id, "Cliente {$client->nombre}"];
    }

    /** @return array{0: int, 1: string} */
    private function saveMaterial(QuickCatalogService $service, User $user): array
    {
        $loadGroup = null;
        if ($this->material_tipo === 'fundicion') {
            if ($this->creatingLoadGroup) {
                $loadGroup = Material::normalizeLoadGroup($this->material_nuevo_grupo_carga);
                if ($loadGroup === null) {
                    throw ValidationException::withMessages([
                        'nuevo_grupo_carga' => 'Escribe el nombre del nuevo grupo de carga.',
                    ]);
                }
            } else {
                $loadGroup = $this->material_familia_carga ?: null;
            }
        }

        $material = $service->createMaterial([
            'nombre' => $this->material_nombre,
            'tipo' => $this->material_tipo,
            'familia_carga' => $loadGroup,
            'descripcion' => $this->material_descripcion,
        ], $user);

        return [$material->id, "Material {$material->nombre}"];
    }

    /** @return array{0: int, 1: string} */
    private function saveProduct(QuickCatalogService $service, User $user): array
    {
        $product = $service->createProduct([
            'codigo_interno' => $this->product_codigo_interno,
            'codigo_cliente' => $this->product_codigo_cliente,
            'nombre' => $this->product_nombre,
            'material_id' => $this->product_material_id,
            'peso_unitario_kg' => $this->product_peso_unitario_kg,
            'requiere_maquinado' => $this->product_requiere_maquinado,
        ], $user);

        return [$product->id, "Producto {$product->nombre}"];
    }

    /** @return array{0: int, 1: string} */
    private function saveLevel(QuickCatalogService $service, User $user): array
    {
        $level = $service->createLevel([
            'nivel' => $this->level_nivel,
            'nombre' => $this->level_nombre,
        ], $user);

        return [$level->id, CastingLevel::formatLabel((int) $level->nivel, (string) $level->nombre)];
    }

    /**
     * @param  array<string, array<int, string>>  $errors
     * @return array<string, array<int, string>>
     */
    private function mapErrorKeys(array $errors): array
    {
        $prefix = match ($this->kind) {
            'client' => 'client_',
            'material' => 'material_',
            'level' => 'level_',
            default => 'product_',
        };

        $mapped = [];
        foreach ($errors as $key => $messages) {
            $mapped[$prefix . $key] = $messages;
        }

        return $mapped;
    }

    private function resetFields(): void
    {
        $this->reset([
            'client_nombre', 'client_razon_social', 'client_rfc', 'client_correo',
            'client_telefono', 'client_contacto_nombre', 'client_contacto_puesto',
            'client_ciudad_estado', 'client_direccion_fiscal', 'client_direccion_entrega',
            'client_condiciones_pago', 'client_notas',
            'material_nombre', 'material_familia_carga', 'material_nuevo_grupo_carga', 'material_descripcion',
            'product_codigo_interno', 'product_codigo_cliente', 'product_nombre',
            'product_material_id', 'product_peso_unitario_kg',
            'level_nivel', 'level_nombre',
        ]);
        $this->clientMode = 'simple';
        $this->material_tipo = 'fundicion';
        $this->creatingLoadGroup = false;
        $this->product_requiere_maquinado = false;
    }

    private function currentUser(): ?User
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user;
    }
}
