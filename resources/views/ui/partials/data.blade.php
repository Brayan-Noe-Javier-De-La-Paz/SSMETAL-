<section class="space-y-4">
    <h2 class="text-h2">3. KPIs, tabla responsiva y checklist de 13 etapas</h2>

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($kpis as $kpi)
            <x-ui.kpi :label="$kpi['label']" :value="$kpi['value']" :icon="$kpi['icon']" :hint="$kpi['hint']"
                :trend="$kpi['trend']" />
        @endforeach
    </div>

    <x-ui.table>
        <table>
            <thead>
                <tr>
                    <th class="sticky-col">Folio</th>
                    <th>Cliente</th>
                    <th>Producto</th>
                    <th>Material</th>
                    <th class="num">Piezas</th>
                    <th class="num">Peso/pza</th>
                    <th class="num">Total</th>
                    <th>Estado</th>
                    <th>Avance</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($orders as $order)
                    <tr>
                        <td class="sticky-col whitespace-nowrap font-medium" data-numeric>{{ $order['code'] }}</td>
                        <td class="max-w-44 truncate" title="{{ $order['client'] }}">{{ $order['client'] }}</td>
                        <td class="max-w-48 truncate" title="{{ $order['product'] }}">{{ $order['product'] }}</td>
                        <td class="whitespace-nowrap text-slate-300">{{ $order['material'] }}</td>
                        <td class="num">{{ \App\Support\Format::pieces($order['pieces']) }}</td>
                        <td class="num">{{ \App\Support\Format::kg($order['unitKg'], 1) }}</td>
                        <td class="num font-medium">{{ \App\Support\Format::kg($order['totalKg'], 0) }}</td>
                        <td><x-ui.badge group="furnace_status" :value="$order['furnaceStatus']" /></td>
                        <td class="min-w-28"><x-ui.progress :value="$order['progress']" label="Avance de OT" /></td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <x-slot:cards>
            @foreach ($orders as $order)
                <x-ui.card variant="solid">
                    <div class="flex items-start justify-between gap-2">
                        <p class="text-body min-w-0 truncate font-medium" data-numeric>{{ $order['code'] }}</p>
                        <x-ui.badge group="furnace_status" :value="$order['furnaceStatus']" />
                    </div>
                    <p class="text-meta mt-1 truncate">{{ $order['client'] }} · {{ $order['product'] }}</p>
                    <div class="text-meta mt-2 flex justify-between gap-2" data-numeric>
                        <span>{{ \App\Support\Format::pieces($order['pieces']) }}</span>
                        <span>{{ \App\Support\Format::kg($order['totalKg'], 0) }}</span>
                    </div>
                    <x-ui.progress class="mt-2" :value="$order['progress']" />
                </x-ui.card>
            @endforeach
        </x-slot:cards>
    </x-ui.table>

    <div class="grid gap-4 lg:grid-cols-[minmax(0,2fr)_minmax(18rem,1fr)]">
        <x-ui.card variant="flat" title="Ruta completa del pedido (Checklist de 13 etapas)" icon="misc.rules">
            <x-ui.checklist :steps="$checklist" />
        </x-ui.card>

        <x-ui.card variant="flat" title="Estado vacío (x-ui.empty)" icon="misc.empty">
            <x-ui.empty title="Sin partidas pendientes en esta franja"
                hint="Selecciona piezas del menú de OTs pendientes para armar la carga.">
                <x-ui.btn variant="ghost" size="sm" icon="action.add">Agregar partida</x-ui.btn>
            </x-ui.empty>
        </x-ui.card>
    </div>
</section>

