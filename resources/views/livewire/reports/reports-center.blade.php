@php
    use App\Support\Format;
@endphp

<div class="space-y-5 min-w-0 w-full">
    <x-ui.page>
        <x-ui.page-header
            title="Reportes y Exportaciones"
            eyebrow="Histórico y documentos"
            icon="view.reports"
            subtitle="Exportación oficial en Excel (.xlsx), PDF institucional, CSV legado e impresión"
        >
            <x-ui.btn variant="ghost" icon="action.print" :href="route('reports.print', array_filter(['empresa_id' => $companyId, 'from' => $from, 'to' => $to]))" target="_blank">
                Vista impresión
            </x-ui.btn>
            <x-ui.btn variant="primary" icon="action.download_excel" :href="route('exports.excel.backlog', array_filter(['empresa_id' => $companyId]))">
                Excel Backlog (.xlsx)
            </x-ui.btn>
        </x-ui.page-header>

        {{-- Centro de descargas rápidas PDF / Excel --}}
        @include('livewire.reports.partials.exports-bar')

        {{-- Filtros de OTs terminadas --}}
        <x-ui.card variant="flat" class="space-y-3">
            <div class="grid gap-4 grid-cols-[repeat(auto-fit,minmax(min(100%,14rem),1fr))] items-end">
                <x-ui.field
                    name="search"
                    label="Buscar OT, pedido, cliente o pieza"
                    wire:model.live.debounce.350ms="search"
                    placeholder="Buscar por folio…"
                />
                <x-ui.field name="companyId" label="Empresa" :options="$companies" wire:model.live="companyId" />
                <x-ui.field name="from" label="Terminada desde" type="date" wire:model.live="from" />
                <x-ui.field name="to" label="Terminada hasta" type="date" wire:model.live="to" />
            </div>

            @if ($hasFilters)
                <div class="flex justify-end">
                    <x-ui.btn size="sm" variant="ghost" icon="action.filter_clear" wire:click="clearFilters">
                        Limpiar filtros
                    </x-ui.btn>
                </div>
            @endif
        </x-ui.card>

        {{-- Skeleton al filtrar o paginar reportes --}}
        <x-ui.skeleton variant="table" :count="6" :columns="7" wire:loading.block wire:target="search,companyId,from,to,clearFilters,gotoPage,nextPage,previousPage" />

        {{-- Tabla responsiva de OTs terminadas e inspecciones --}}
        <div wire:loading.remove wire:target="search,companyId,from,to,clearFilters,gotoPage,nextPage,previousPage" class="space-y-4">
        @if ($workOrders->isEmpty())
            <x-ui.empty
                icon="view.reports"
                title="Sin órdenes terminadas en este rango"
                hint="Ajusta los filtros o completa una orden de trabajo para visualizarla aquí."
            />
        @else
            <x-ui.table>
                <table>
                    <thead>
                        <tr>
                            <th class="sticky-col">
                                <span class="inline-flex items-center gap-1.5">
                                    <x-ui.icon name="nav.orders" size="sm" class="text-ember-400" />
                                    <span>Orden de trabajo</span>
                                </span>
                            </th>
                            <th>
                                <span class="inline-flex items-center gap-1.5">
                                    <x-ui.icon name="kpi.company" size="sm" class="text-ember-400" />
                                    <span>Cliente</span>
                                </span>
                            </th>
                            <th class="text-right">
                                <span class="inline-flex items-center justify-end gap-1.5">
                                    <x-ui.icon name="kpi.pending_kg" size="sm" class="text-ember-400" />
                                    <span>Peso</span>
                                </span>
                            </th>
                            <th>
                                <span class="inline-flex items-center gap-1.5">
                                    <x-ui.icon name="field.date" size="sm" class="text-ember-400" />
                                    <span>Finalización</span>
                                </span>
                            </th>
                            <th>
                                <span class="inline-flex items-center gap-1.5">
                                    <x-ui.icon name="nav.inspections" size="sm" class="text-ember-400" />
                                    <span>Química</span>
                                </span>
                            </th>
                            <th>
                                <span class="inline-flex items-center gap-1.5">
                                    <x-ui.icon name="nav.quality" size="sm" class="text-ember-400" />
                                    <span>Dictamen</span>
                                </span>
                            </th>
                            <th class="text-right">
                                <span class="inline-flex items-center justify-end gap-1.5">
                                    <x-ui.icon name="field.attachment" size="sm" class="text-ember-400" />
                                    <span>Documentos</span>
                                </span>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($workOrders as $wo)
                            @php
                                $latest = $wo->inspections->sortByDesc('id')->first();
                                $order = $wo->order;
                            @endphp
                            <tr wire:key="rep-wo-{{ $wo->id }}">
                                <td class="sticky-col">
                                    <div class="font-bold text-slate-50 num whitespace-nowrap">{{ $wo->codigo }}</div>
                                    @if ($order)
                                        <a
                                            href="{{ route('orders.progress', $order) }}"
                                            title="Ver progreso del pedido"
                                            class="text-meta text-ember-400 hover:underline num text-left"
                                        >
                                            {{ $order->codigo }}
                                        </a>
                                    @else
                                        <div class="text-meta num">{{ Format::EMPTY }}</div>
                                    @endif
                                </td>
                                <td>
                                    <div class="font-medium text-slate-100 truncate max-w-56">
                                        {{ $order?->purchaseOrder?->company?->codigo ?? '' }} · {{ $order?->purchaseOrder?->client?->nombre ?? Format::EMPTY }}
                                    </div>
                                    <div class="text-meta truncate max-w-56">{{ $order?->product?->nombre ?? Format::EMPTY }}</div>
                                </td>
                                <td class="text-right num whitespace-nowrap">{{ Format::kg($wo->peso_kg, 0) }}</td>
                                <td class="num whitespace-nowrap">
                                    <div>{{ Format::dateTime($wo->terminado_en) }}</div>
                                    @if ($wo->terminado_a_tiempo !== null)
                                        <span class="text-xs {{ $wo->terminado_a_tiempo ? 'text-ok' : 'text-bad' }}">
                                            {{ $wo->terminado_a_tiempo ? 'A tiempo' : 'Fuera de tiempo' }}
                                        </span>
                                    @endif
                                </td>
                                <td class="num whitespace-nowrap text-meta">
                                    @if ($latest)
                                        C: {{ $latest->carbono !== null ? Format::number($latest->carbono, 2) : Format::EMPTY }} ·
                                        Si: {{ $latest->silicio !== null ? Format::number($latest->silicio, 2) : Format::EMPTY }} ·
                                        Mn: {{ $latest->manganeso !== null ? Format::number($latest->manganeso, 2) : Format::EMPTY }}
                                    @else
                                        {{ Format::EMPTY }}
                                    @endif
                                </td>
                                <td>
                                    @if ($latest)
                                        <x-ui.badge group="verdict" :value="$latest->dictamen" />
                                    @else
                                        <x-ui.badge variant="neutral">Sin inspección</x-ui.badge>
                                    @endif
                                </td>
                                <td class="text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1">
                                        <x-ui.btn size="sm" variant="ghost" icon="action.download_pdf" :href="route('exports.pdf.quality', $wo)">
                                            Calidad
                                        </x-ui.btn>
                                        @if ($order)
                                            <x-ui.btn size="sm" variant="ghost" icon="misc.rules" :href="route('exports.pdf.checklist', $order)">
                                                Checklist
                                            </x-ui.btn>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <x-slot:cards>
                    @foreach ($workOrders as $wo)
                        @php
                            $latest = $wo->inspections->sortByDesc('id')->first();
                        @endphp
                        <x-ui.card wire:key="rep-card-{{ $wo->id }}" variant="solid" class="space-y-2">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <div class="font-bold text-slate-50 num">{{ $wo->codigo }}</div>
                                    @if ($wo->order)
                                        <a
                                            href="{{ route('orders.progress', $wo->order) }}"
                                            title="Ver progreso del pedido"
                                            class="text-xs font-semibold text-ember-400 hover:underline num text-left"
                                        >
                                            {{ $wo->order->codigo }}
                                        </a>
                                    @endif
                                    <div class="text-meta">{{ $wo->order?->purchaseOrder?->client?->nombre ?? Format::EMPTY }}</div>
                                </div>
                                @if ($latest)
                                    <x-ui.badge group="verdict" :value="$latest->dictamen" />
                                @else
                                    <x-ui.badge variant="neutral">Sin inspección</x-ui.badge>
                                @endif
                            </div>
                            <div class="text-meta num">Peso: {{ Format::kg($wo->peso_kg, 0) }} · {{ Format::dateTime($wo->terminado_en) }}</div>
                            <div class="flex flex-wrap gap-2 pt-1">
                                <x-ui.btn size="sm" variant="ghost" icon="action.download_pdf" :href="route('exports.pdf.quality', $wo)">PDF Calidad</x-ui.btn>
                            </div>
                        </x-ui.card>
                    @endforeach
                </x-slot:cards>
            </x-ui.table>

            <div class="pt-2">{{ $workOrders->links() }}</div>
        @endif
        </div>
    </x-ui.page>
</div>

