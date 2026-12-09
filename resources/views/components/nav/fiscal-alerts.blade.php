@props(['fiscalAlerts' => []])

@php
    use App\Support\Format;

    $total = (int) ($fiscalAlerts['total_count'] ?? 0);
    $expired = (int) ($fiscalAlerts['expired_count'] ?? 0);
    $items = $fiscalAlerts['items'] ?? collect();
@endphp

@if ($total > 0 && auth()->user()?->canManage())
    <div
        x-data="{ open: false }"
        x-on:click.outside="open = false"
        x-on:keydown.escape.window="open = false"
        class="relative"
    >
        <button
            type="button"
            x-on:click="open = !open"
            :aria-expanded="open.toString()"
            aria-label="Alertas de Constancias de Situación Fiscal por renovar"
            title="Constancias de Situación Fiscal vencidas o por vencer"
            class="inline-flex items-center gap-2 rounded-xl min-h-11 floor:min-h-12 px-3 border text-sm font-medium cursor-pointer transition-colors {{ $expired > 0 ? 'border-bad/40 bg-bad/15 text-red-200 hover:bg-bad/25' : 'border-warn/40 bg-warn/15 text-amber-200 hover:bg-warn/25' }}"
        >
            <x-ui.icon name="nav.notifications" size="sm" />
            <span class="hidden @4xl/topbar:inline">Constancias</span>
            <span class="{{ $expired > 0 ? 'badge-bad' : 'badge-warn' }} rounded-full px-2 py-0.5 text-xs font-bold num">
                {{ $total }}
            </span>
        </button>

        <div
            x-show="open"
            x-cloak
            x-transition.opacity.duration.150ms
            class="glass-modal absolute right-0 mt-2 w-80 sm:w-96 z-50 p-3 space-y-2.5 shadow-2xl"
            role="region"
            aria-label="Clientes con constancia fiscal vencida o por vencer"
        >
            <div class="flex items-center justify-between gap-2 border-b border-white/10 pb-2">
                <span class="text-xs font-semibold uppercase tracking-wide text-ember-400">
                    Constancias por renovar
                </span>
                <a
                    href="{{ route('catalogs.index', 'clientes') }}"
                    class="text-xs font-medium text-slate-300 hover:text-slate-100 underline underline-offset-2"
                >
                    Ir a Clientes
                </a>
            </div>

            <div class="max-h-72 overflow-y-auto space-y-2 pr-1">
                @foreach ($items as $alertClient)
                    @php
                        $status = $alertClient->fiscalCertificateStatus();
                        $expiresAt = $alertClient->fiscalCertificateExpiresAt();
                    @endphp
                    <a
                        href="{{ route('catalogs.index', ['clientes', 'edit' => $alertClient->id]) }}"
                        class="flex items-start justify-between gap-2.5 rounded-xl border border-white/10 bg-white/5 hover:bg-white/10 px-3 py-2 text-xs transition"
                    >
                        <div class="min-w-0 flex-1 space-y-0.5">
                            <div class="font-semibold text-slate-100 truncate">{{ $alertClient->nombre }}</div>
                            <div class="text-meta num">
                                @if ($expiresAt)
                                    {{ $status === 'vencida' ? 'Caducó el' : 'Vence el' }} {{ Format::date($expiresAt) }}
                                @endif
                                @if ($alertClient->rfc)
                                    · {{ $alertClient->rfc }}
                                @endif
                            </div>
                        </div>
                        <div class="flex flex-col items-end gap-1 shrink-0">
                            <x-ui.badge group="fiscal_certificate_status" :value="$status" />
                            <span class="text-ember-400 font-medium">Renovar</span>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </div>
@endif

