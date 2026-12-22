<?php

namespace App\Services\Engineering;

use App\Models\Attachment;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\Material;
use App\Models\Order;
use App\Models\User;
use App\Models\WarehouseModel;
use App\Support\Labels;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AttachmentService
{
    public const DISK = 'documents';

    public const ALLOWED_EXTENSIONS = ['pdf', 'dwg', 'jpg', 'jpeg', 'png', 'webp'];

    public const FISCAL_CERTIFICATE_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png', 'webp'];

    public const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    public const MAX_BYTES = 20_971_520; // 20 MB

    public static function resolveDiskForPath(?string $path): ?FilesystemAdapter
    {
        if (! is_string($path) || $path === '') {
            return null;
        }

        foreach ([self::DISK, 'local'] as $diskName) {
            /** @var FilesystemAdapter $disk */
            $disk = Storage::disk($diskName);
            if ($disk->exists($path)) {
                return $disk;
            }
        }

        return null;
    }

    public function store(
        UploadedFile $file,
        string $entityType,
        int $entityId,
        string $category,
        User $user,
        ?string $notes = null,
        ?string $customBaseName = null,
    ): Attachment {
        abort_unless(
            $user->canManage()
            || $user->canFabricateModel()
            || $user->canValidateEngineering()
            || $user->canManageWarehouse()
            || $user->canInspect(),
            403
        );

        Validator::make(
            ['entidad_tipo' => $entityType, 'categoria' => $category, 'notas' => $notes],
            [
                'entidad_tipo' => ['required', Rule::in([Order::class, WarehouseModel::class, Client::class, Material::class])],
                'categoria' => ['required', Rule::in(array_keys(Labels::options('attachment_category')))],
                'notas' => ['nullable', 'string', 'max:500'],
            ],
        )->validate();

        $extension = strtolower((string) (pathinfo($file->getClientOriginalName(), PATHINFO_EXTENSION) ?: $file->getClientOriginalExtension()));
        $allowedExtensions = $category === 'constancia_situacion_fiscal'
            ? self::FISCAL_CERTIFICATE_EXTENSIONS
            : self::ALLOWED_EXTENSIONS;

        if (! in_array($extension, $allowedExtensions, true)) {
            throw ValidationException::withMessages([
                'archivo' => $category === 'constancia_situacion_fiscal'
                    ? 'La constancia debe ser un archivo PDF o imagen (JPG, PNG, WEBP).'
                    : 'Solo se permiten archivos PDF, DWG o imágenes (JPG, PNG, WEBP).',
            ]);
        }

        $size = (int) ($file->getSize() ?? 0);
        if ($size > self::MAX_BYTES) {
            throw ValidationException::withMessages([
                'archivo' => 'El archivo excede el tamaño máximo permitido (20 MB).',
            ]);
        }

        $filename = now()->format('Y-m-d').'_'.Str::uuid()->toString().'.'.$extension;
        $directory = $this->buildDirectory($entityType, $entityId, $category);

        $storedPath = Storage::disk(self::DISK)->putFileAs($directory, $file, $filename);
        if (! $storedPath) {
            throw ValidationException::withMessages([
                'archivo' => 'No se pudo almacenar el archivo en el servidor.',
            ]);
        }

        $cleanBase = $customBaseName !== null
            ? trim((string) preg_replace('/[^A-Za-z0-9_\-]/', '_', $customBaseName), '_')
            : '';
        $displayName = $cleanBase !== '' ? "{$cleanBase}.{$extension}" : $file->getClientOriginalName();

        return DB::transaction(function () use ($file, $entityType, $entityId, $category, $user, $notes, $storedPath, $extension, $size, $displayName): Attachment {
            $attachment = Attachment::create([
                'entidad_tipo' => $entityType,
                'entidad_id' => $entityId,
                'subido_por' => $user->id,
                'categoria' => $category,
                'nombre_original' => $displayName,
                'ruta_storage' => $storedPath,
                'extension' => $extension,
                'mime_type' => $extension === 'dwg' && in_array($file->getClientMimeType(), [null, '', 'application/octet-stream'], true)
                    ? 'application/acad'
                    : $file->getClientMimeType(),
                'tamano_bytes' => $size,
                'notas' => $notes ? trim($notes) : null,
            ]);

            AuditLog::create([
                'usuario_id' => $user->id,
                'accion' => 'documento.subido',
                'entidad' => 'archivos_adjuntos',
                'entidad_id' => $attachment->id,
                'detalles' => [
                    'archivo' => $attachment->nombre_original,
                    'extension' => $extension,
                    'categoria' => $category,
                ],
            ]);

            return $attachment;
        }, 3);
    }

    public function storeBinary(
        string $contents,
        string $originalName,
        string $extension,
        string $mimeType,
        string $entityType,
        int $entityId,
        string $category,
        User $user,
        ?string $notes = null,
    ): Attachment {
        abort_unless($user->activo, 403);

        $ext = strtolower($extension);
        $filename = now()->format('Y-m-d').'_'.Str::uuid()->toString().'.'.$ext;
        $directory = $this->buildDirectory($entityType, $entityId, $category);
        $storedPath = "{$directory}/{$filename}";

        $written = Storage::disk(self::DISK)->put($storedPath, $contents);
        if (! $written) {
            throw ValidationException::withMessages([
                'archivo' => 'No se pudo almacenar el documento generado en el servidor.',
            ]);
        }

        $size = strlen($contents);

        return DB::transaction(function () use (
            $entityType,
            $entityId,
            $user,
            $category,
            $originalName,
            $storedPath,
            $ext,
            $mimeType,
            $size,
            $notes,
        ): Attachment {
            $attachment = Attachment::create([
                'entidad_tipo' => $entityType,
                'entidad_id' => $entityId,
                'subido_por' => $user->id,
                'categoria' => $category,
                'nombre_original' => $originalName,
                'ruta_storage' => $storedPath,
                'extension' => $ext,
                'mime_type' => $mimeType,
                'tamano_bytes' => $size,
                'notas' => $notes ? trim($notes) : null,
            ]);

            AuditLog::create([
                'usuario_id' => $user->id,
                'accion' => 'documento.generado',
                'entidad' => 'archivos_adjuntos',
                'entidad_id' => $attachment->id,
                'detalles' => [
                    'archivo' => $attachment->nombre_original,
                    'extension' => $ext,
                    'categoria' => $category,
                ],
            ]);

            return $attachment;
        }, 3);
    }

    /**
     * Reemplaza un documento existente manteniendo su registro y trazabilidad.
     *
     * @param  array<int, string>|null  $allowedCategories  Categorías permitidas en la vista actual.
     */
    public function replace(
        Attachment $attachment,
        UploadedFile $file,
        User $user,
        ?string $notes = null,
        ?array $allowedCategories = null,
    ): Attachment {
        abort_unless(
            $user->canManage()
            || $user->canFabricateModel()
            || $user->canValidateEngineering()
            || $user->canManageWarehouse()
            || $user->canInspect(),
            403
        );

        if ($allowedCategories !== null && ! in_array($attachment->categoria, $allowedCategories, true)) {
            throw ValidationException::withMessages([
                'archivo' => 'Este documento pertenece a otra etapa del proceso y solo puede reemplazarse desde su propia vista.',
            ]);
        }

        Validator::make(
            ['notas' => $notes],
            ['notas' => ['nullable', 'string', 'max:500']],
        )->validate();

        $category = (string) $attachment->categoria;
        $extension = strtolower((string) (pathinfo($file->getClientOriginalName(), PATHINFO_EXTENSION) ?: $file->getClientOriginalExtension()));
        $allowedExtensions = $category === 'constancia_situacion_fiscal'
            ? self::FISCAL_CERTIFICATE_EXTENSIONS
            : self::ALLOWED_EXTENSIONS;

        if (! in_array($extension, $allowedExtensions, true)) {
            throw ValidationException::withMessages([
                'archivo' => $category === 'constancia_situacion_fiscal'
                    ? 'La constancia debe ser un archivo PDF o imagen (JPG, PNG, WEBP).'
                    : 'Solo se permiten archivos PDF, DWG o imágenes (JPG, PNG, WEBP).',
            ]);
        }

        $size = (int) ($file->getSize() ?? 0);
        if ($size > self::MAX_BYTES) {
            throw ValidationException::withMessages([
                'archivo' => 'El archivo excede el tamaño máximo permitido (20 MB).',
            ]);
        }

        $filename = now()->format('Y-m-d').'_'.Str::uuid()->toString().'.'.$extension;
        $directory = $this->buildDirectory((string) $attachment->entidad_tipo, (int) $attachment->entidad_id, $category);

        $storedPath = Storage::disk(self::DISK)->putFileAs($directory, $file, $filename);
        if (! $storedPath) {
            throw ValidationException::withMessages([
                'archivo' => 'No se pudo almacenar el archivo en el servidor.',
            ]);
        }

        return DB::transaction(function () use ($attachment, $file, $user, $notes, $storedPath, $extension, $size): Attachment {
            $oldPath = $attachment->ruta_storage;
            $oldName = $attachment->nombre_original;

            $attachment->update([
                'subido_por' => $user->id,
                'nombre_original' => $file->getClientOriginalName(),
                'ruta_storage' => $storedPath,
                'extension' => $extension,
                'mime_type' => $extension === 'dwg' && in_array($file->getClientMimeType(), [null, '', 'application/octet-stream'], true)
                    ? 'application/acad'
                    : $file->getClientMimeType(),
                'tamano_bytes' => $size,
                'notas' => $notes !== null && trim($notes) !== '' ? trim($notes) : $attachment->notas,
            ]);

            if ($oldPath && $oldPath !== $storedPath) {
                self::resolveDiskForPath($oldPath)?->delete($oldPath);
            }

            AuditLog::create([
                'usuario_id' => $user->id,
                'accion' => 'documento.reemplazado',
                'entidad' => 'archivos_adjuntos',
                'entidad_id' => $attachment->id,
                'detalles' => [
                    'archivo_anterior' => $oldName,
                    'archivo_nuevo' => $attachment->nombre_original,
                    'extension' => $extension,
                    'categoria' => $attachment->categoria,
                ],
            ]);

            return $attachment->fresh();
        }, 3);
    }

    public function delete(Attachment $attachment, User $user): void
    {
        abort_unless($user->canValidateEngineering() || $user->canManageUsers(), 403);

        DB::transaction(function () use ($attachment, $user): void {
            $path = $attachment->ruta_storage;
            $name = $attachment->nombre_original;
            $id = $attachment->id;

            $attachment->delete();

            if ($path) {
                self::resolveDiskForPath($path)?->delete($path);
            }

            AuditLog::create([
                'usuario_id' => $user->id,
                'accion' => 'documento.eliminado',
                'entidad' => 'archivos_adjuntos',
                'entidad_id' => $id,
                'detalles' => ['archivo' => $name],
            ]);
        }, 3);
    }

    private function buildDirectory(string $entityType, int $entityId, string $category): string
    {
        $safeCategory = preg_replace('/[^a-z0-9_]+/', '_', strtolower($category)) ?: 'general';

        return match ($entityType) {
            Client::class => $this->buildClientDirectory($entityId, $safeCategory),
            Material::class => "materiales/{$entityId}/{$safeCategory}",
            Order::class => $this->buildOrderDirectory($entityId, $safeCategory),
            WarehouseModel::class => $this->buildModelDirectory($entityId, $safeCategory),
            default => "otros/{$entityId}/{$safeCategory}",
        };
    }

    private function buildClientDirectory(int $clientId, string $category): string
    {
        $name = Client::query()->whereKey($clientId)->value('nombre');
        $slug = Str::limit(Str::slug((string) $name), 50, '');
        $folder = $slug !== '' ? "{$clientId}-{$slug}" : "{$clientId}-cliente";

        return "informacion_cliente/{$folder}/{$category}";
    }

    private function buildOrderDirectory(int $orderId, string $category): string
    {
        $code = Order::query()->whereKey($orderId)->value('codigo');
        $safeCode = preg_replace('/[^A-Za-z0-9\-_]+/', '', (string) $code) ?? '';
        $folder = $safeCode !== '' ? $safeCode : (string) $orderId;

        return "pedidos/{$folder}/{$category}";
    }

    private function buildModelDirectory(int $modelId, string $category): string
    {
        $code = WarehouseModel::query()->whereKey($modelId)->value('codigo_interno');
        $safeCode = preg_replace('/[^A-Za-z0-9\-_]+/', '', (string) $code) ?? '';
        $folder = $safeCode !== '' ? $safeCode : (string) $modelId;

        return "modelos/{$folder}/{$category}";
    }
}
