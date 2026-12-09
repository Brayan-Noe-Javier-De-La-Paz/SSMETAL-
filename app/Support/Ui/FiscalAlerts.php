<?php

namespace App\Support\Ui;

use App\Models\Client;
use Illuminate\Support\Collection;

final class FiscalAlerts
{
    /**
     * Resumen de clientes cuya Constancia de Situación Fiscal ya caducó o está próxima a vencer.
     *
     * @return array{expired_count: int, soon_count: int, total_count: int, items: Collection<int, Client>}
     */
    public static function summary(int $limit = 20): array
    {
        $allAlerts = Client::query()
            ->withFiscalCertificateAlert()
            ->select(['id', 'nombre', 'rfc', 'uso_cfdi', 'fecha_constancia_fiscal'])
            ->get()
            ->filter(fn (Client $client): bool => in_array($client->fiscalCertificateStatus(), ['vencida', 'por_vencer'], true))
            ->values();

        $expiredCount = $allAlerts->filter(fn (Client $client): bool => $client->fiscalCertificateStatus() === 'vencida')->count();
        $soonCount = $allAlerts->filter(fn (Client $client): bool => $client->fiscalCertificateStatus() === 'por_vencer')->count();

        return [
            'expired_count' => $expiredCount,
            'soon_count' => $soonCount,
            'total_count' => $allAlerts->count(),
            'items' => $allAlerts->take($limit)->values(),
        ];
    }
}

