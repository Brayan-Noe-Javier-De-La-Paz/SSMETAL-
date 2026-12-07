<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $empresa_id
 * @property int $cliente_id
 * @property string|null $numero_interno
 * @property string|null $numero_externo
 * @property DateTimeInterface|null $fecha_compra
 * @property DateTimeInterface|null $fecha_compromiso
 * @property-read Company|null $company
 * @property-read Client|null $client
 * @property-read Collection<int, Order> $orders
 */
class PurchaseOrder extends Model
{
    use HasUuid;
    public const CREATED_AT = 'creado_en';

    public const UPDATED_AT = 'actualizado_en';

    protected $table = 'ordenes_compra';

    protected $guarded = ['id'];

    public function company()
    {
        return $this->belongsTo(Company::class, 'empresa_id');
    }

    public function client()
    {
        return $this->belongsTo(Client::class, 'cliente_id');
    }

    public function orders()
    {
        return $this->hasMany(Order::class, 'orden_compra_id');
    }

    protected function casts(): array
    {
        return ['fecha_compra' => 'date', 'fecha_compromiso' => 'date'];
    }
}
