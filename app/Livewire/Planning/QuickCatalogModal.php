<?php

namespace App\Livewire\Planning;

use App\Models\Material;
use App\Models\User;
use App\Services\Catalogs\QuickCatalogService;
use App\Services\Engineering\AttachmentService;
use App\Support\Labels;
use App\Support\Ui\SearchableOptions;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

class QuickCatalogModal extends Component
{
    use WithFileUploads;

    public bool $open = false;

    public string $kind = 'client';

    public string $clientMode = 'simple';

    // Cliente (básico + extenso)
    public string $client_nombre = '';

    public string $client_razon_social = '';

    public string $client_rfc = '';

    public string $client_uso_cfdi = '';

    public string $client_correo_empresa = '';

    public string $client_fecha_constancia_fiscal = '';

    public mixed $client_constancia_archivo = null;

    public string $client_correo = '';

    public string $client_telefono = '';

    public string $client_contacto_titulo = '';

    public string $client_contacto_nombres = '';

    public string $client_contacto_apellido_paterno = '';

    public string $client_contacto_apellido_materno = '';

    public string $client_contacto_nombre = '';

    public string $client_contacto_puesto = '';

    public string $client_ciudad_estado = '';

    public string $client_direccion_fiscal = '';

    public string $client_direccion_entrega = '';

    /** @var array<string, string> */
    public array $client_fiscal_addr = [
        'calle' => '',
        'numero' => '',
        'colonia' => '',
        'codigo_postal' => '',
        'ciudad' => '',
        'estado' => '',
    ];

    /** @var array<string, string> */
    public array $client_entrega_addr = [
        'calle' => '',
        'numero' => '',
        'colonia' => '',
        'codigo_postal' => '',
        'ciudad' => '',
        'estado' => '',
        'referencias' => '',
    ];

    public bool $client_misma_direccion_entrega = false;

    public string $client_notas = '';

    // Material
    public string $material_nombre = '';

    public string $material_tipo = 'fundicion';

    public string $material_familia_carga = '';

    public bool $loadGroupModalOpen = false;

    public string $new_load_group_name = '';

    /** @var array<string, string> */
    public array $customLoadGroups = [];

    public string $material_descripcion = '';

    // Producto
    public string $product_codigo_interno = '';

    public string $product_codigo_cliente = '';

    public string $product_nombre = '';

    public string $product_material_id = '';

    public string $product_peso_unitario_kg = '';

    public bool $product_requiere_maquinado = false;

    #[On('open-quick-catalog')]
    public function open(string $kind, string $defaultMaterialKind = 'fundicion'): void
    {
        abort_unless($this->currentUser()?->canManage(), 403);

        if (! in_array($kind, ['client', 'material', 'product'], true)) {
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
        $this->loadGroupModalOpen = false;
        $this->new_load_group_name = '';
        $this->resetErrorBag();
    }

    public function handleEscape(): void
    {
        if ($this->loadGroupModalOpen) {
            $this->closeLoadGroupModal();

            return;
        }

        $this->close();
    }

    public function switchToMaterial(): void
    {
        abort_unless($this->currentUser()?->canManage(), 403);
        $this->kind = 'material';
        $this->material_tipo = 'fundicion';
        $this->resetErrorBag();
    }

    public function openLoadGroupModal(): void
    {
        abort_unless($this->currentUser()?->canManage(), 403);
        $this->new_load_group_name = '';
        $this->resetErrorBag(['new_load_group_name']);
        $this->loadGroupModalOpen = true;
    }

    public function updatedClientConstanciaArchivo(): void
    {
        $this->resetErrorBag('client_constancia_archivo');

        if (! $this->client_constancia_archivo instanceof UploadedFile) {
            return;
        }

        $ext = strtolower((string) (pathinfo($this->client_constancia_archivo->getClientOriginalName(), PATHINFO_EXTENSION)
            ?: $this->client_constancia_archivo->getClientOriginalExtension()));

        if (! in_array($ext, AttachmentService::FISCAL_CERTIFICATE_EXTENSIONS, true)) {
            $this->client_constancia_archivo = null;
            $this->client_fecha_constancia_fiscal = '';
            $this->addError('client_constancia_archivo', 'La constancia fiscal debe ser PDF o imagen (JPG, PNG, WEBP).');

            return;
        }

        if ((int) ($this->client_constancia_archivo->getSize() ?? 0) > AttachmentService::MAX_BYTES) {
            $this->client_constancia_archivo = null;
            $this->client_fecha_constancia_fiscal = '';
            $this->addError('client_constancia_archivo', 'La constancia fiscal no debe superar 20 MB.');
        }
    }

    public function clearClientCertificate(): void
    {
        $this->client_constancia_archivo = null;
        $this->client_fecha_constancia_fiscal = '';
        $this->resetErrorBag('client_constancia_archivo');
    }

    public function closeLoadGroupModal(): void
    {
        $this->loadGroupModalOpen = false;
        $this->new_load_group_name = '';
        $this->resetErrorBag(['new_load_group_name']);
    }

    public function confirmLoadGroup(): void
    {
        abort_unless($this->currentUser()?->canManage(), 403);
        $this->resetErrorBag(['new_load_group_name']);

        $slug = Material::normalizeLoadGroup($this->new_load_group_name);
        if ($slug === null) {
            $this->addError('new_load_group_name', 'Escribe un nombre válido para el nuevo grupo de carga.');

            return;
        }

        $existing = $this->loadGroupOptions();
        $alreadyExists = array_key_exists($slug, $existing);
        $label = $alreadyExists ? $existing[$slug] : Labels::get('material_load_family', $slug);

        if (! $alreadyExists) {
            $this->customLoadGroups[$slug] = $label;
        }

        $this->material_familia_carga = $slug;
        $this->loadGroupModalOpen = false;
        $this->new_load_group_name = '';

        $this->dispatch(
            'toast',
            type: $alreadyExists ? 'info' : 'success',
            message: $alreadyExists
                ? "El grupo «{$label}» ya existía y fue seleccionado."
                : "Grupo «{$label}» agregado y seleccionado. Se guardará junto con este material.",
        );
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

        $loadGroupOptions = $this->loadGroupOptions();
        $materialRecords = Material::query()
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'tipo', 'familia_carga', 'descripcion']);

        return view('livewire.planning.quick-catalog-modal', [
            'materials' => $materialRecords->pluck('nombre', 'id')->all(),
            'materialOptions' => SearchableOptions::materials($materialRecords, true),
            'cfdiUseOptions' => Labels::options('cfdi_use'),
            'contactTitleOptions' => Labels::options('contact_title'),
            'materialKindOptions' => Labels::options('material_kind'),
            'materialLoadFamilyOptions' => $loadGroupOptions,
            'selectedCustomLoadGroupLabel' => $this->customLoadGroups[$this->material_familia_carga] ?? null,
            'canConfirmLoadGroup' => Material::normalizeLoadGroup($this->new_load_group_name) !== null,
            'canSave' => $this->canSave(),
        ]);
    }

    private function canSave(): bool
    {
        return match ($this->kind) {
            'client' => trim($this->client_nombre) !== '',
            'material' => trim($this->material_nombre) !== ''
                && in_array($this->material_tipo, ['fundicion', 'modelo'], true),
            'product' => trim($this->product_codigo_interno) !== ''
                && trim($this->product_nombre) !== ''
                && is_numeric($this->product_material_id)
                && is_numeric($this->product_peso_unitario_kg)
                && (float) $this->product_peso_unitario_kg >= 0,
            default => false,
        };
    }

    /** @return array{0: int, 1: string} */
    private function saveClient(QuickCatalogService $service, User $user): array
    {
        $fiscalFile = $this->client_constancia_archivo instanceof UploadedFile
            ? $this->client_constancia_archivo
            : null;

        $client = $service->createClient([
            'nombre' => $this->client_nombre,
            'razon_social' => $this->client_razon_social,
            'rfc' => $this->client_rfc,
            'uso_cfdi' => $this->client_uso_cfdi,
            'correo_empresa' => $this->client_correo_empresa,
            'fecha_constancia_fiscal' => $this->client_fecha_constancia_fiscal,
            'correo' => $this->client_correo,
            'telefono' => $this->client_telefono,
            'contacto_titulo' => $this->client_contacto_titulo,
            'contacto_nombres' => $this->client_contacto_nombres,
            'contacto_apellido_paterno' => $this->client_contacto_apellido_paterno,
            'contacto_apellido_materno' => $this->client_contacto_apellido_materno,
            'contacto_nombre' => $this->client_contacto_nombre,
            'contacto_puesto' => $this->client_contacto_puesto,
            'ciudad_estado' => $this->client_ciudad_estado,
            'direccion_fiscal' => $this->client_direccion_fiscal,
            'direccion_fiscal_datos' => $this->client_fiscal_addr,
            'direccion_entrega' => $this->client_direccion_entrega,
            'direccion_entrega_datos' => $this->client_entrega_addr,
            'misma_direccion_entrega' => $this->client_misma_direccion_entrega,
            'notas' => $this->client_notas,
        ], $user, $fiscalFile);

        return [$client->id, "Cliente {$client->nombre}"];
    }

    /** @return array{0: int, 1: string} */
    private function saveMaterial(QuickCatalogService $service, User $user): array
    {
        $loadGroup = $this->material_tipo === 'fundicion'
            ? ($this->material_familia_carga ?: null)
            : null;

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

    /**
     * @param  array<string, array<int, string>>  $errors
     * @return array<string, array<int, string>>
     */
    private function mapErrorKeys(array $errors): array
    {
        $prefix = match ($this->kind) {
            'client' => 'client_',
            'material' => 'material_',
            default => 'product_',
        };

        $mapped = [];
        foreach ($errors as $key => $messages) {
            if ($this->kind === 'client') {
                if ($key === 'constancia_fiscal') {
                    $mappedKey = 'client_constancia_archivo';
                } elseif (str_starts_with($key, 'direccion_fiscal_datos.')) {
                    $mappedKey = 'client_fiscal_addr.'.substr($key, strlen('direccion_fiscal_datos.'));
                } elseif (str_starts_with($key, 'direccion_entrega_datos.')) {
                    $mappedKey = 'client_entrega_addr.'.substr($key, strlen('direccion_entrega_datos.'));
                } else {
                    $mappedKey = $prefix.$key;
                }
            } else {
                $mappedKey = $prefix.$key;
            }
            $mapped[$mappedKey] = $messages;
        }

        return $mapped;
    }

    private function resetFields(): void
    {
        $this->reset([
            'client_nombre', 'client_razon_social', 'client_rfc',
            'client_uso_cfdi', 'client_correo_empresa', 'client_fecha_constancia_fiscal', 'client_constancia_archivo',
            'client_correo', 'client_telefono',
            'client_contacto_titulo', 'client_contacto_nombres', 'client_contacto_apellido_paterno', 'client_contacto_apellido_materno',
            'client_contacto_nombre', 'client_contacto_puesto',
            'client_ciudad_estado', 'client_direccion_fiscal', 'client_direccion_entrega',
            'client_notas',
            'material_nombre', 'material_familia_carga', 'new_load_group_name', 'material_descripcion',
            'product_codigo_interno', 'product_codigo_cliente', 'product_nombre',
            'product_material_id', 'product_peso_unitario_kg',
        ]);
        $this->client_fiscal_addr = [
            'calle' => '', 'numero' => '', 'colonia' => '', 'codigo_postal' => '', 'ciudad' => '', 'estado' => '',
        ];
        $this->client_entrega_addr = [
            'calle' => '', 'numero' => '', 'colonia' => '', 'codigo_postal' => '', 'ciudad' => '', 'estado' => '', 'referencias' => '',
        ];
        $this->client_misma_direccion_entrega = false;
        $this->clientMode = 'simple';
        $this->material_tipo = 'fundicion';
        $this->loadGroupModalOpen = false;
        $this->customLoadGroups = [];
        $this->product_requiere_maquinado = false;
    }

    /** @return array<string, string> */
    private function loadGroupOptions(): array
    {
        return Material::loadGroupOptions() + $this->customLoadGroups;
    }

    private function currentUser(): ?User
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user;
    }
}
