<?php

namespace App\Support\Ui;

use App\Models\Client;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

final class FiscalAlerts
{
    private const CACHE_KEY = 'ssmf_fiscal_alerts_v2';

    /**
     * Resumen de clientes cuya Constancia de Situación Fiscal ya caducó o está próxima a vencer.
     *
     * @return array{expired_count: int, soon_count: int, total_count: int, items: Collection<int, Client>}
     */
    public static function summary(int $limit = 20): array
    {
        if (app()->runningUnitTests()) {
            return self::compute($limit);
        }

        // Laravel 13 usa cache.serializable_classes = false: solo guardar arrays planos en caché.
        $cached = Cache::remember(self::CACHE_KEY, now()->addSeconds(60), static function (): array {
            $data = self::compute(50);

            return [
                'expired_count' => $data['expired_count'],
                'soon_count' => $data['soon_count'],
                'total_count' => $data['total_count'],
                'items' => $data['items']->map(static fn (Client $client): array => $client->getAttributes())->all(),
            ];
        });

        $rawItems = is_array($cached['items'] ?? null) ? array_slice($cached['items'], 0, $limit) : [];

        return [
            'expired_count' => (int) ($cached['expired_count'] ?? 0),
            'soon_count' => (int) ($cached['soon_count'] ?? 0),
            'total_count' => (int) ($cached['total_count'] ?? 0),
            'items' => Client::hydrate($rawItems),
        ];
    }

    public static function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @return array{expired_count: int, soon_count: int, total_count: int, items: Collection<int, Client>}
     */
    private static function compute(int $limit): array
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

