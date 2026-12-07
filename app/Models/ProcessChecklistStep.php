<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;

class ProcessChecklistStep extends Model
{
    use HasUuid;
    public const CREATED_AT = 'creado_en';

    public const UPDATED_AT = 'actualizado_en';

    protected $table = 'checklist_procesos';

    protected $guarded = ['id'];

    public function order()
    {
        return $this->belongsTo(Order::class, 'pedido_id');
    }

    public function responsible()
    {
        return $this->belongsTo(User::class, 'responsable_id');
    }

    protected function casts(): array
    {
        return ['completado_en' => 'datetime'];
    }
}
