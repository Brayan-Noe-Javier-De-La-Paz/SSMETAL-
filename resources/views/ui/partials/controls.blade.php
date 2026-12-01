<section class="space-y-4">
    <h2 class="text-h2">2. Botones, semáforo de franjas, campos y pestañas</h2>

    <div class="grid gap-4 lg:grid-cols-2">
        <x-ui.card variant="flat" title="Botones (máx. 1 primario AA por bloque) y píldoras de semáforo"
            icon="action.create_work_order">
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.btn variant="primary" icon="action.save">Guardar fusión</x-ui.btn>
                <x-ui.btn variant="secondary" icon="action.create_work_order">Levantar OT</x-ui.btn>
                <x-ui.btn variant="ghost" icon="action.edit">Editar</x-ui.btn>
                <x-ui.btn variant="danger" icon="action.close">Cancelar OT</x-ui.btn>
                <x-ui.btn variant="ghost" size="icon" icon="action.print" aria-label="Imprimir" />
            </div>

            <div class="mt-4 flex flex-wrap gap-2">
                <x-ui.badge variant="ok" icon="state.available">Disponible / Verde</x-ui.badge>
                <x-ui.badge variant="ember" icon="field.time_slot">Franja Naranja</x-ui.badge>
                <x-ui.badge variant="warn" icon="state.maintenance">Mantenimiento</x-ui.badge>
                <x-ui.badge variant="bad" icon="state.late">Tardado / Roja</x-ui.badge>
                <x-ui.badge variant="info" icon="state.in_progress">En proceso</x-ui.badge>
                <x-ui.badge variant="neutral" icon="state.company">SSMF</x-ui.badge>
            </div>
        </x-ui.card>

        <x-ui.card variant="flat" title="Agenda semanal · Semáforo de franjas horarias" icon="nav.melting_planner">
            <div class="space-y-2.5">
                @foreach ($slots as $slot)
                    <div class="glass-solid flex flex-col gap-2 rounded-xl p-3 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <p class="text-body font-medium" data-numeric>{{ $slot['range'] }}</p>
                            <p class="text-meta truncate">{{ $slot['detail'] }}</p>
                        </div>
                        <x-ui.badge :variant="$slot['variant']" icon="field.time_slot">{{ $slot['label'] }}</x-ui.badge>
                    </div>
                @endforeach
            </div>
        </x-ui.card>
    </div>

    <x-ui.card variant="flat" title="Alertas unificadas (x-ui.alert) y guía rápida (x-ui.help-tip)" icon="misc.tip" class="space-y-3">
        <div class="grid gap-3 md:grid-cols-2">
            <x-ui.alert variant="ok" title="Operación completada" dismissible>
                Se registró el avance y el saldo pendiente se actualizó en el backlog.
            </x-ui.alert>
            <x-ui.alert variant="warn" title="Modelo pendiente en Almacén" actionLabel="Ir a Almacén" actionHref="#almacen">
                Antes de levantar una OT de fundición debes registrar la recepción física del modelo.
            </x-ui.alert>
        </div>
        <x-ui.help-tip :steps="['Revisa el semáforo lateral para ubicar lo urgente.', 'Haz clic en la acción principal resaltada de cada fila.', 'Usa el menú de tres puntos para opciones secundarias.']" />
    </x-ui.card>

    <x-ui.card variant="flat" title="Pestañas (x-ui.tabs) y campos (x-ui.field)" icon="field.code">
        <x-ui.tabs :tabs="[
            'fusion' => ['label' => 'Armado de carga', 'icon' => 'nav.melting_planner'],
            'almacen' => ['label' => 'Almacén de modelo', 'icon' => 'nav.warehouse'],
            'adjuntos' => ['label' => 'Planos PDF / DWG', 'icon' => 'field.attachment'],
        ]">
            <div x-show="tab === 'fusion'" class="grid gap-4 md:grid-cols-3">
                <x-ui.field name="demo_material" label="Material" :options="['acero' => 'Acero al Carbón', 'nodular' => 'Hierro Nodular', '316' => 'Acero Inoxidable 316']" value="acero" />
                <x-ui.field name="demo_piezas" label="Cantidad de piezas" type="number" value="10" help="Pendientes del pedido: 30 pzas" />
                <x-ui.field name="demo_peso" label="Peso total calculado (kg)" type="number" value="500" />
            </div>
            <div x-show="tab === 'almacen'" x-cloak class="grid gap-4 md:grid-cols-2">
                <x-ui.field name="demo_codigo" label="Código interno de modelo" value="MOD-2020-VV" />
                <x-ui.field name="demo_ubicacion" label="Ubicación física (Estante / Repisa)" value="Estante 4 · Repisa 3 · Vaso verde" />
            </div>
            <div x-show="tab === 'adjuntos'" x-cloak class="text-body text-slate-300">
                Carga segura de archivos <strong>.pdf</strong> y <strong>.dwg</strong> ligados al modelo o ingeniería.
            </div>
        </x-ui.tabs>
    </x-ui.card>
</section>

