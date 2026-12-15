<?php

namespace App\Support\Ui;

use App\Models\Order;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

/**
 * Resumen interno confidencial de pagos de pedidos vencidos o próximos a vencer (exclusivo Ventas / Dirección).
 */
final class PaymentAlerts
{
    /**
     * @return array{overdue_count: int, soon_count: int, total_count: int, items: EloquentCollection<int, Order>}
     */
    public static function summary(int $daysAhead = 5, int $limit = 20): array
    {
        $today = CarbonImmutable::today();
        $horizon = $today->addDays(max(1, $daysAhead));

        /** @var EloquentCollection<int, Order> $orders */
        $orders = Order::query()
            ->with([
                'purchaseOrder.company:id,codigo',
                'purchaseOrder.client:id,nombre',
                'product:id,codigo_interno,nombre',
            ])
            ->whereNull('pedido_padre_id')
            ->whereNotNull('fecha_proximo_pago')
            ->where('saldo_pendiente', '>', 0)
            ->whereDate('fecha_proximo_pago', '<=', $horizon->toDateString())
            ->orderBy('fecha_proximo_pago')
            ->limit($limit)
            ->get();

        $overdueCount = 0;
        foreach ($orders as $order) {
            if ($order->fecha_proximo_pago !== null && $order->fecha_proximo_pago->lt($today)) {
                $overdueCount++;
            }
        }

        $totalCount = $orders->count();

        return [
            'overdue_count' => $overdueCount,
            'soon_count' => $totalCount - $overdueCount,
            'total_count' => $totalCount,
            'items' => $orders,
        ];
    }
}
