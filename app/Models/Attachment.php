<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Attachment extends Model
{
    public const CREATED_AT = 'creado_en';

    public const UPDATED_AT = 'actualizado_en';

    protected $table = 'archivos_adjuntos';

    protected $guarded = ['id'];

    public function uploader()
    {
        return $this->belongsTo(User::class, 'subido_por');
    }
}
