@php
    use App\Support\Format;
    use App\Support\Ui\Presets;

    $status = $client->fiscalCertificateStatus();
    $expiresAt = $client->fiscalCertificateExpiresAt();
    $history = $client->fiscalCertificates;
@endphp

<div class="rounded-xl border border-white/10 bg-white/3 p-3 space-y-2.5">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <span class="text-xs font-semibold text-slate-200">Historial de Constancias de Situación Fiscal</span>
        <x-ui.badge group="fiscal_certificate_status" :value="$status" />
    </div>

    @if ($client->fecha_constancia_fiscal && $expiresAt)
        <p class="text-meta">
            Emitida el <strong class="text-slate-200 num">{{ Format::date($client->fecha_constancia_fiscal) }}</strong>
            · {{ $status === 'vencida' ? 'Caducó el' : 'Vigente hasta el' }}
            <strong class="text-slate-100 num">{{ Format::date($expiresAt) }}</strong>.
        </p>
    @elseif ($history->isNotEmpty())
        <p class="text-xs text-warn">
            Archivo guardado sin fecha de emisión. Captura la fecha arriba para activar los avisos automáticos de vencimiento.
        </p>
    @endif

    @if ($history->isEmpty())
        <p class="text-meta">Aún no se han subido archivos de constancia para este cliente.</p>
    @else
        <ul class="space-y-1.5 max-h-48 overflow-y-auto pr-1">
            @foreach ($history as $doc)
                <li class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-white/8 bg-ink-950/60 px-2.5 py-2 text-xs">
                    <div class="min-w-0 flex-1">
                        <div class="font-medium text-slate-100 truncate">{{ $doc->nombre_original }}</div>
                        <div class="text-meta">
                            {{ Format::dateTime($doc->creado_en) }}
                            @if ($doc->notas)
                                · {{ $doc->notas }}
                            @endif
                        </div>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <x-ui.btn
                            size="sm"
                            variant="secondary"
                            icon="action.view"
                            :href="route('attachments.preview', $doc)"
                            target="_blank"
                            class="min-h-8 px-2.5 text-xs"
                        >
                            Ver
                        </x-ui.btn>
                        <x-ui.btn
                            size="sm"
                            variant="ghost"
                            icon="action.download"
                            :href="route('attachments.download', $doc)"
                            class="min-h-8 px-2.5 text-xs border-white/20 bg-white/8 hover:bg-white/15"
                        >
                            Descargar
                        </x-ui.btn>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</div>

