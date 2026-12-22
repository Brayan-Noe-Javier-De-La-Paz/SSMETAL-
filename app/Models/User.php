<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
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
 * @property bool $modo_piso
 */
class User extends Authenticatable
{
    use HasFactory, HasUuid, Notifiable;
    public const CREATED_AT = 'creado_en';

    public const UPDATED_AT = 'actualizado_en';

    protected $table = 'usuarios';

    protected $fillable = ['nombre', 'usuario', 'correo', 'contrasena', 'perfil', 'activo', 'modo_piso', 'empresa_id'];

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
