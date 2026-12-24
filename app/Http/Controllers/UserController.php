<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Company;
use App\Models\User;
use App\Services\Engineering\AttachmentService;
use App\Support\Labels;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    private const SIGNATURE_DIR = '00_SISTEMA/FIRMAS_USUARIOS';

    private const MAX_SIGNATURE_BYTES = 2_097_152; // 2 MB

    public function index(Request $r)
    {
        abort_unless($r->user()->canManageUsers(), 403);

        return view('users.index', [
            'usuarios' => User::with('company')->orderBy('nombre')->get(),
            'empresas' => Company::all(),
            'editing' => $r->filled('edit') ? User::findOrFail($r->integer('edit')) : new User,
        ]);
    }

    public function signature(Request $r, User $user): Response
    {
        abort_unless($r->user()?->activo, 403);

        if (! filled($user->firma_ruta)) {
            abort(404);
        }

        $disk = AttachmentService::resolveDiskForPath($user->firma_ruta);
        if (! $disk) {
            abort(404);
        }

        $bytes = $disk->get($user->firma_ruta);
        if (! is_string($bytes) || $bytes === '') {
            abort(404);
        }

        return response($bytes, 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function save(Request $r, ?int $id = null)
    {
        abort_unless($r->user()->canManageUsers(), 403);
        $r->merge([
            'usuario' => mb_strtolower(trim((string) $r->input('usuario'))),
            'correo' => $r->filled('correo') ? mb_strtolower(trim($r->input('correo'))) : null,
        ]);
        $d = $r->validate(
            [
                'titulo' => ['nullable', 'string', Rule::in(array_keys(Labels::options('contact_title')))],
                'nombres' => ['required_without:nombre', 'nullable', 'string', 'max:120'],
                'apellido_paterno' => ['required_without:nombre', 'nullable', 'string', 'max:80'],
                'apellido_materno' => ['nullable', 'string', 'max:80'],
                'puesto' => ['nullable', 'string', 'max:120'],
                'nombre' => ['nullable', 'string', 'max:255'],
                'usuario' => [
                    'required',
                    'string',
                    'min:3',
                    'max:50',
                    'regex:/^[a-z0-9._-]+$/',
                    Rule::unique('usuarios')->ignore($id),
                ],
                'correo' => ['nullable', 'email', 'max:255', Rule::unique('usuarios')->ignore($id)],
                'contrasena' => [
                    $id ? 'nullable' : 'required',
                    'string',
                    'max:128',
                    'confirmed',
                    Password::min(12)->mixedCase()->numbers(),
                ],
                'perfil' => ['required', Rule::in(array_keys(Labels::options('profile')))],
                'empresa_id' => 'nullable|exists:empresas,id',
                'activo' => 'nullable|boolean',
                'firma_procesada' => 'nullable|string',
                'eliminar_firma' => 'nullable|boolean',
            ],
            [
                'nombres.required_without' => 'Captura el nombre o nombres de la persona.',
                'apellido_paterno.required_without' => 'Captura el apellido paterno.',
                'usuario.regex' => 'El usuario solo puede llevar letras minúsculas, números, punto, guion y guion bajo (sin espacios).',
                'usuario.unique' => 'Ese nombre de usuario ya existe.',
                'usuario.min' => 'El usuario debe tener al menos 3 caracteres.',
                'contrasena.confirmed' => 'Tu contraseña no coincide con la confirmación.',
                'contrasena.min' => 'La contraseña es muy débil: debe tener al menos 12 caracteres.',
            ],
        );

        $composed = User::composeFullName(
            $d['titulo'] ?? null,
            $d['nombres'] ?? null,
            $d['apellido_paterno'] ?? null,
            $d['apellido_materno'] ?? null,
        );
        if ($composed !== null) {
            $d['nombre'] = $composed;
        }
        $d['puesto'] = isset($d['puesto']) && trim((string) $d['puesto']) !== '' ? trim((string) $d['puesto']) : null;

        $signatureBytes = $this->decodeSignaturePng($r->input('firma_procesada'));
        $removeSignature = $r->boolean('eliminar_firma');

        unset($d['firma_procesada'], $d['eliminar_firma']);
        if ($r->has('activo')) {
            $d['activo'] = $r->boolean('activo');
        } elseif (! $id) {
            $d['activo'] = true;
        } else {
            unset($d['activo']);
        }
        if (empty($d['contrasena'])) {
            unset($d['contrasena']);
        }
        if ($id === $r->user()->id && ((array_key_exists('activo', $d) && ! $d['activo']) || ! in_array($d['perfil'], ['master', 'administrador'], true))) {
            throw ValidationException::withMessages([
                'user' => 'No puedes desactivar tu propia cuenta ni retirar tu rol administrador.',
            ]);
        }

        DB::transaction(function () use ($id, $d, $r, $signatureBytes, $removeSignature): void {
            $u = $id ? User::findOrFail($id) : new User;
            $u->fill($d)->save();

            $signatureEvent = null;
            if ($signatureBytes !== null) {
                $oldPath = $u->firma_ruta;
                $relativePath = self::SIGNATURE_DIR.'/firma_usuario_'.$u->id.'.png';
                Storage::disk(AttachmentService::DISK)->put($relativePath, $signatureBytes);
                if ($oldPath && $oldPath !== $relativePath) {
                    AttachmentService::resolveDiskForPath($oldPath)?->delete($oldPath);
                }
                $u->update(['firma_ruta' => $relativePath]);
                $signatureEvent = 'actualizada';
            } elseif ($removeSignature && filled($u->firma_ruta)) {
                AttachmentService::resolveDiskForPath($u->firma_ruta)?->delete($u->firma_ruta);
                $u->update(['firma_ruta' => null]);
                $signatureEvent = 'eliminada';
            }

            AuditLog::create([
                'usuario_id' => $r->user()->id,
                'accion' => 'usuario.guardado',
                'entidad' => 'usuarios',
                'entidad_id' => $u->id,
                'detalles' => array_filter([
                    'nombre' => $u->nombre,
                    'usuario' => $u->usuario,
                    'perfil' => $u->perfil,
                    'activo' => $u->activo,
                    'firma_digital' => $signatureEvent,
                ], static fn ($v): bool => $v !== null),
            ]);
        });

        return redirect()->route('users.index')->with('success', 'Usuario guardado.');
    }

    public function toggleActive(Request $r, User $user)
    {
        abort_unless($r->user()->canManageUsers(), 403);

        if ($user->id === $r->user()->id && $user->activo) {
            return redirect()->route('users.index')
                ->withErrors(['user' => 'No puedes desactivar tu propia cuenta.']);
        }

        if ($user->perfil === 'master' && $user->activo) {
            $activeMasters = User::query()
                ->where('perfil', 'master')
                ->where('activo', true)
                ->count();

            if ($activeMasters <= 1) {
                return redirect()->route('users.index')
                    ->withErrors(['user' => 'Debe permanecer al menos un usuario Master activo.']);
            }
        }

        $user->update(['activo' => ! $user->activo]);

        AuditLog::create([
            'usuario_id' => $r->user()->id,
            'accion' => $user->activo ? 'usuario.activado' : 'usuario.desactivado',
            'entidad' => 'usuarios',
            'entidad_id' => $user->id,
            'detalles' => [
                'nombre' => $user->nombre,
                'usuario' => $user->usuario,
                'perfil' => $user->perfil,
                'activo' => $user->activo,
            ],
        ]);

        return redirect()->route('users.index')->with(
            'success',
            $user->activo
                ? "Acceso reactivado para {$user->nombre}."
                : "Acceso desactivado para {$user->nombre}.",
        );
    }

    private function decodeSignaturePng(mixed $raw): ?string
    {
        if (! is_string($raw) || trim($raw) === '') {
            return null;
        }

        $trimmed = trim($raw);
        if (! str_starts_with($trimmed, 'data:image/png;base64,')) {
            throw ValidationException::withMessages([
                'firma_procesada' => 'La firma procesada debe estar en formato PNG válido.',
            ]);
        }

        $binary = base64_decode(substr($trimmed, strlen('data:image/png;base64,')), true);
        if ($binary === false || strlen($binary) < 64 || strlen($binary) > self::MAX_SIGNATURE_BYTES) {
            throw ValidationException::withMessages([
                'firma_procesada' => 'La imagen de la firma es inválida o supera el tamaño permitido (2 MB).',
            ]);
        }

        if (! str_starts_with($binary, "\x89PNG\r\n\x1a\n")) {
            throw ValidationException::withMessages([
                'firma_procesada' => 'El archivo de firma no corresponde a una imagen PNG válida.',
            ]);
        }

        return $binary;
    }
}
