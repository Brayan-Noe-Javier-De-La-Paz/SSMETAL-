<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int|null $usuario_id
 * @property string $accion
 * @property string $entidad
 * @property int|null $entidad_id
 * @property array<string, mixed>|null $detalles
 * @property DateTimeInterface|null $creado_en
 * @property-read User|null $user
 */
class AuditLog extends Model
{
    use HasUuid;
    public const CREATED_AT = 'creado_en';

    public const UPDATED_AT = 'actualizado_en';

    protected $table = 'bitacora_sistema';

    protected $guarded = ['id'];

    public function user()
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    protected function casts(): array
    {
        return ['detalles' => 'array'];
    }
}
