@php
    use App\Support\AuditLogPresenter;
    use App\Support\Format;
@endphp

<x-ui.card title="Actividad reciente en planta" icon="misc.history" variant="solid" class="space-y-4">
    @if ($recentActivity->isEmpty())
        <x-ui.empty
            icon="misc.history"
            title="Sin movimientos recientes"
            hint="Los movimientos operativos de pedidos, calidad, fusiones y almacén aparecerán aquí."
        />
    @else
        <div class="divide-y divide-white/10">
            @foreach ($recentActivity as $log)
                @php
                    $meta = AuditLogPresenter::actionMeta($log->accion);
                @endphp
                <div wire:key="act-{{ $log->id }}" class="py-3 first:pt-0 last:pb-0 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div class="min-w-0 space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-ui.badge :variant="$meta['variant']">{{ $meta['label'] }}</x-ui.badge>
                            <span class="text-meta">{{ $log->user?->nombre ?? 'Sistema' }}</span>
                        </div>
                        <p class="text-body text-slate-200 truncate" title="{{ AuditLogPresenter::describe($log) }}">
                            {{ AuditLogPresenter::describe($log) }}
                        </p>
                    </div>
                    <time class="text-meta num shrink-0 whitespace-nowrap">
                        {{ Format::dateTime($log->creado_en) }}
                    </time>
                </div>
            @endforeach
        </div>

        @if (auth()->user()?->canManageUsers())
            <div class="pt-2 border-t border-white/10 flex justify-end no-print">
                <x-ui.btn size="sm" variant="ghost" icon="nav.audit" :href="route('admin.audit')">
                    Ver bitácora completa
                </x-ui.btn>
            </div>
        @endif
    @endif
</x-ui.card>

