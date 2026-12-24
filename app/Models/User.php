<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use App\Services\Engineering\AttachmentService;
use App\Support\Labels;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * @property int $id
 * @property string $uuid
 * @property string $nombre
 * @property string $usuario
 * @property string|null $correo
 * @property string $contrasena
 * @property int|null $empresa_id
 * @property string $perfil
 * @property bool $activo
 * @property string|null $firma_ruta
 * @property bool $modo_piso
 */
class User extends Authenticatable
{
    use HasFactory, HasUuid, Notifiable;

    public const CREATED_AT = 'creado_en';

    public const UPDATED_AT = 'actualizado_en';

    protected $table = 'usuarios';

    protected $fillable = [
        'titulo',
        'nombres',
        'apellido_paterno',
        'apellido_materno',
        'puesto',
        'nombre',
        'usuario',
        'correo',
        'contrasena',
        'perfil',
        'activo',
        'firma_ruta',
        'modo_piso',
        'empresa_id',
    ];

    protected $hidden = ['contrasena', 'token_recordar'];

    protected function casts(): array
    {
        return [
            'contrasena' => 'hashed',
            'activo' => 'boolean',
            'modo_piso' => 'boolean',
            'correo_verificado_en' => 'datetime',
        ];
    }

    public function company()
    {
        return $this->belongsTo(Company::class, 'empresa_id');
    }

    public static function composeFullName(
        ?string $title,
        ?string $firstNames,
        ?string $paternal,
        ?string $maternal,
    ): ?string {
        return Client::composeContactFullName($title, $firstNames, $paternal, $maternal);
    }

    /** @return array{titulo: ?string, nombres: ?string, apellido_paterno: ?string, apellido_materno: ?string} */
    public function resolvedNameParts(): array
    {
        if (filled($this->titulo) || filled($this->nombres) || filled($this->apellido_paterno) || filled($this->apellido_materno)) {
            return [
                'titulo' => filled($this->titulo) ? trim((string) $this->titulo) : null,
                'nombres' => filled($this->nombres) ? trim((string) $this->nombres) : null,
                'apellido_paterno' => filled($this->apellido_paterno) ? trim((string) $this->apellido_paterno) : null,
                'apellido_materno' => filled($this->apellido_materno) ? trim((string) $this->apellido_materno) : null,
            ];
        }

        $legacy = trim((string) ($this->nombre ?? ''));
        if ($legacy === '') {
            return ['titulo' => null, 'nombres' => null, 'apellido_paterno' => null, 'apellido_materno' => null];
        }

        $detectedTitle = null;
        foreach (array_keys(Labels::options('contact_title')) as $abbr) {
            if (str_starts_with($legacy, $abbr.' ')) {
                $detectedTitle = $abbr;
                $legacy = trim(substr($legacy, strlen($abbr) + 1));
                break;
            }
        }

        $words = preg_split('/\s+/u', $legacy) ?: [];
        $count = count($words);

        if ($count >= 3) {
            return [
                'titulo' => $detectedTitle,
                'nombres' => implode(' ', array_slice($words, 0, $count - 2)),
                'apellido_paterno' => $words[$count - 2],
                'apellido_materno' => $words[$count - 1],
            ];
        }

        if ($count === 2) {
            return [
                'titulo' => $detectedTitle,
                'nombres' => $words[0],
                'apellido_paterno' => $words[1],
                'apellido_materno' => null,
            ];
        }

        return [
            'titulo' => $detectedTitle,
            'nombres' => $legacy,
            'apellido_paterno' => null,
            'apellido_materno' => null,
        ];
    }

    public function hasSignature(): bool
    {
        if (! filled($this->firma_ruta)) {
            return false;
        }

        return AttachmentService::resolveDiskForPath($this->firma_ruta) !== null;
    }

    public function signatureDataUri(): ?string
    {
        if (! filled($this->firma_ruta)) {
            return null;
        }

        $disk = AttachmentService::resolveDiskForPath($this->firma_ruta);
        if (! $disk) {
            return null;
        }

        $bytes = $disk->get($this->firma_ruta);
        if (! is_string($bytes) || $bytes === '') {
            return null;
        }

        return 'data:image/png;base64,'.base64_encode($bytes);
    }

    public function signatureUrl(): ?string
    {
        if (! $this->hasSignature()) {
            return null;
        }

        return route('users.signature', ['user' => $this->id, 'v' => $this->actualizado_en?->timestamp ?? 1]);
    }

    public function isMaster(): bool
    {
        return $this->activo && $this->perfil === 'master';
    }

    public function canManageUsers(): bool
    {
        return $this->activo && in_array($this->perfil, ['master', 'administrador'], true);
    }

    public function canViewExecutive(): bool
    {
        return $this->activo && in_array($this->perfil, ['master', 'administrador', 'direccion', 'supervisor'], true);
    }

    /**
     * Acceso confidencial a montos, anticipos, saldos y PDF para Finanzas (exclusivo Ventas, Dirección y Master/Admin).
     */
    public function canViewFinancials(): bool
    {
        return $this->activo && in_array($this->perfil, ['master', 'administrador', 'direccion', 'ventas'], true);
    }

    public function canManage(): bool
    {
        return $this->activo && in_array($this->perfil, ['master', 'administrador', 'supervisor', 'ventas', 'compras'], true);
    }

    /**
     * Edición controlada de pedidos generados (exclusivo Master, Administrador y Ventas).
     */
    public function canEditOrders(): bool
    {
        return $this->activo && in_array($this->perfil, ['master', 'administrador', 'ventas'], true);
    }

    public function canManageWarehouse(): bool
    {
        return $this->activo && in_array($this->perfil, ['master', 'administrador', 'almacen', 'supervisor'], true);
    }

    public function canFabricateModel(): bool
    {
        return $this->activo && in_array($this->perfil, ['master', 'administrador', 'supervisor', 'almacen', 'produccion', 'ingenieria'], true);
    }

    public function canValidateEngineering(): bool
    {
        return $this->activo && in_array($this->perfil, ['master', 'administrador', 'ingenieria', 'supervisor'], true);
    }

    public function canOperate(): bool
    {
        return $this->activo && in_array($this->perfil, ['master', 'administrador', 'supervisor', 'operador', 'produccion'], true);
    }

    public function canInspect(): bool
    {
        return $this->activo && in_array($this->perfil, ['master', 'administrador', 'supervisor', 'calidad'], true);
    }

    public function canMachine(): bool
    {
        return $this->activo && in_array($this->perfil, ['master', 'administrador', 'maquinados', 'supervisor'], true);
    }

    protected $rememberTokenName = 'token_recordar';

    public function getAuthPasswordName(): string
    {
        return 'contrasena';
    }

    public function getEmailForPasswordReset(): string
    {
        return (string) $this->correo;
    }

    public function getEmailForVerification(): string
    {
        return (string) $this->correo;
    }

    public function routeNotificationForMail($notification = null): string
    {
        return (string) $this->correo;
    }
}
