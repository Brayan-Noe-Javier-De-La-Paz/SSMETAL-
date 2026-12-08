<?php

namespace App\Services\Engineering;

use App\Models\Attachment;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\User;
use App\Models\WarehouseModel;
use App\Support\Labels;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AttachmentService
{
    public const ALLOWED_EXTENSIONS = ['pdf', 'dwg', 'jpg', 'jpeg', 'png', 'webp'];

    public const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    public const MAX_BYTES = 20_971_520; // 20 MB

    public function store(
        UploadedFile $file,
        string $entityType,
        int $entityId,
        string $category,
        User $user,
        ?string $notes = null,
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
                'entidad_tipo' => ['required', Rule::in([Order::class, WarehouseModel::class])],
                'categoria' => ['required', Rule::in(array_keys(Labels::options('attachment_category')))],
                'notas' => ['nullable', 'string', 'max:500'],
            ],
        )->validate();

        $extension = strtolower((string) (pathinfo($file->getClientOriginalName(), PATHINFO_EXTENSION) ?: $file->getClientOriginalExtension()));
        if (! in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            throw ValidationException::withMessages([
                'archivo' => 'Solo se permiten archivos PDF, DWG o imágenes (JPG, PNG, WEBP).',
            ]);
        }

        $size = (int) ($file->getSize() ?? 0);
        if ($size > self::MAX_BYTES) {
            throw ValidationException::withMessages([
                'archivo' => 'El archivo excede el tamaño máximo permitido (20 MB).',
            ]);
        }

        $slug = $entityType === Order::class ? 'pedidos' : 'modelos';
        $filename = Str::uuid()->toString().'.'.$extension;
        $directory = "documentos/{$slug}/{$entityId}";

        $storedPath = Storage::disk('local')->putFileAs($directory, $file, $filename);
        if (! $storedPath) {
            throw ValidationException::withMessages([
                'archivo' => 'No se pudo almacenar el archivo en el servidor.',
            ]);
        }

        return DB::transaction(function () use ($file, $entityType, $entityId, $category, $user, $notes, $storedPath, $extension, $size): Attachment {
            $attachment = Attachment::create([
                'entidad_tipo' => $entityType,
                'entidad_id' => $entityId,
                'subido_por' => $user->id,
                'categoria' => $category,
                'nombre_original' => $file->getClientOriginalName(),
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
        $slug = $entityType === Order::class ? 'pedidos' : 'modelos';
        $filename = Str::uuid()->toString().'.'.$ext;
        $storedPath = "documentos/{$slug}/{$entityId}/{$filename}";

        $written = Storage::disk('local')->put($storedPath, $contents);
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

    public function delete(Attachment $attachment, User $user): void
    {
        abort_unless($user->canValidateEngineering() || $user->canManageUsers(), 403);

        DB::transaction(function () use ($attachment, $user): void {
            $path = $attachment->ruta_storage;
            $name = $attachment->nombre_original;
            $id = $attachment->id;

            $attachment->delete();

            if ($path && Storage::disk('local')->exists($path)) {
                Storage::disk('local')->delete($path);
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
}
