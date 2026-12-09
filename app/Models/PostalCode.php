<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Catálogo local de códigos postales (SEPOMEX) usado para autocompletar direcciones sin internet.
 *
 * @property int $id
 * @property string $codigo_postal
 * @property string $colonia
 * @property string|null $tipo_asentamiento
 * @property string $municipio
 * @property string|null $ciudad
 * @property string $estado
 * @property string $origen
 */
class PostalCode extends Model
{
    public const CREATED_AT = 'creado_en';

    public const UPDATED_AT = 'actualizado_en';

    /** Origen de cada fila: importación oficial o consulta en línea guardada. */
    public const ORIGIN_SEPOMEX = 'sepomex';

    public const ORIGIN_REMOTE = 'remoto';

    protected $table = 'codigos_postales';

    protected $guarded = ['id'];
}

