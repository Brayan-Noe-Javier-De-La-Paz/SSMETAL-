<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    public function download(Request $request, Attachment $attachment): StreamedResponse
    {
        abort_unless($request->user()?->activo, 403);

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('local');
        abort_unless($disk->exists($attachment->ruta_storage), 404);

        return $disk->download(
            $attachment->ruta_storage,
            $attachment->nombre_original,
        );
    }

    public function preview(Request $request, Attachment $attachment): StreamedResponse
    {
        abort_unless($request->user()?->activo, 403);

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('local');
        abort_unless($disk->exists($attachment->ruta_storage), 404);

        $ext = strtolower((string) $attachment->extension);
        $mime = $this->inlineMimeForExtension($ext, $attachment->mime_type ?: 'application/octet-stream');

        return $disk->response($attachment->ruta_storage, $attachment->nombre_original, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="'.addslashes(basename($attachment->nombre_original)).'"',
        ]);
    }

    public function previewTemp(Request $request, string $filename): StreamedResponse
    {
        abort_unless($request->user()?->activo, 403);
        abort_unless($request->hasValidSignature(), 403);

        $safeName = basename($filename);
        $storage = FileUploadConfiguration::storage();
        $path = FileUploadConfiguration::path($safeName);
        abort_unless($storage->exists($path), 404);

        $temp = TemporaryUploadedFile::createFromLivewire($safeName);
        $originalName = $temp->getClientOriginalName() ?: $safeName;
        $ext = strtolower((string) pathinfo($originalName, PATHINFO_EXTENSION));

        abort_unless(in_array($ext, ['pdf', 'jpg', 'jpeg', 'png', 'webp'], true), 415);

        $mime = $this->inlineMimeForExtension($ext);

        return response()->stream(function () use ($storage, $path): void {
            $stream = $storage->readStream($path);
            if (is_resource($stream)) {
                fpassthru($stream);
                fclose($stream);
            }
        }, 200, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="'.addslashes(basename($originalName)).'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function inlineMimeForExtension(string $ext, string $fallback = 'application/octet-stream'): string
    {
        return match ($ext) {
            'pdf' => 'application/pdf',
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => $fallback,
        };
    }
}
