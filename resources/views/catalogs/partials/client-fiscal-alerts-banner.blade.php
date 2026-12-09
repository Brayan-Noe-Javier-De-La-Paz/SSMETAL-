@php
    use App\Support\Format;

    $expiredCount = (int) ($fiscalAlerts['expired_count'] ?? 0);
    $soonCount = (int) ($fiscalAlerts['soon_count'] ?? 0);
    $items = $fiscalAlerts['items'] ?? collect();
    $variant = $expiredCount > 0 ? 'bad' : 'warn';

    $summaryParts = [];
    if ($expiredCount > 0) {
        $summaryParts[] = $expiredCount . ($expiredCount === 1 ? ' constancia vencida' : ' constancias vencidas');
    }
    if ($soonCount > 0) {
        $summaryParts[] = $soonCount . ($soonCount === 1 ? ' por vencer' : ' por vencer');
    }
@endphp

<x-ui.alert :variant="$variant" :title="'Renovación de Constancia de Situación Fiscal: ' . implode(' · ', $summaryParts)">
    <p class="text-xs text-slate-300">
        La Constancia de Situación Fiscal tiene una vigencia de 3 meses. Selecciona un cliente para subir el archivo renovado (las anteriores se conservan en historial):
    </p>
    <div class="flex flex-wrap gap-2 pt-2">
        @foreach ($items as $alertClient)
            @php
                $isExpired = $alertClient->isFiscalCertificateExpired();
                $expiresAt = $alertClient->fiscalCertificateExpiresAt();
            @endphp
            <a
                href="{{ route('catalogs.index', ['clientes', 'edit' => $alertClient->id]) }}"
                class="inline-flex items-center gap-2 rounded-xl border px-3 py-1.5 text-xs font-medium transition {{ $isExpired ? 'border-bad/40 bg-bad/15 text-red-200 hover:bg-bad/25' : 'border-warn/40 bg-warn/15 text-amber-200 hover:bg-warn/25' }}"
            >
                <span class="truncate max-w-44">{{ $alertClient->nombre }}</span>
                @if ($expiresAt)
                    <span class="num opacity-85">{{ $isExpired ? 'Venció' : 'Vence' }} {{ Format::date($expiresAt) }}</span>
                @endif
                <span class="underline underline-offset-2">Renovar</span>
            </a>
        @endforeach
    </div>
</x-ui.alert>

