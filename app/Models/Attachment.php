<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property bool $exists
 * @property string $uuid
 * @property string $entidad_tipo
 * @property int $entidad_id
 * @property int $subido_por
 * @property string $categoria
 * @property string $nombre_original
 * @property string $ruta_storage
 * @property string $extension
 * @property string|null $mime_type
 * @property int $tamano_bytes
 * @property string|null $notas
 */
class Attachment extends Model
{
    use HasUuid;
    public const CREATED_AT = 'creado_en';

    public const UPDATED_AT = 'actualizado_en';

    protected $table = 'archivos_adjuntos';

    protected $guarded = ['id'];

    public function uploader()
    {
        return $this->belongsTo(User::class, 'subido_por');
    }
}
