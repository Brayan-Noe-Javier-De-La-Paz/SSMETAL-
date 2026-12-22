@extends('layouts.app')

@section('title', 'Catálogos · ' . $title . ' · SSMF · SFS')

@section('content')
    @php
        use App\Support\Format;
        use App\Support\Ui\Presets;
        use App\Support\Ui\SearchableOptions;

        $tabs = [
            'clientes' => 'Clientes',
            'materiales' => 'Materiales',
            'productos' => 'Productos',
            'hornos' => 'Hornos',
            'purchases' => 'Órdenes de compra',
            'levels' => 'Niveles de fundición',
        ];
    @endphp

    <div class="min-w-0 w-full flex-1 min-h-0 flex flex-col gap-3 lg:h-full lg:overflow-hidden">
        <x-ui.page-header
            eyebrow="Administración"
            :title="'Catálogos · ' . $title"
            subtitle="Clientes, materiales, productos, hornos, órdenes de compra y niveles de fundición."
            icon="view.catalogs"
        >
            <div class="flex flex-wrap items-center gap-2">
                <nav aria-label="Catálogos disponibles" class="flex flex-wrap gap-1.5">
                    @foreach ($tabs as $key => $tabLabel)
                        <a
                            href="{{ route('catalogs.index', $key) }}"
                            wire:navigate.hover
                            @class([
                                Presets::get('chip.base'),
                                Presets::get($catalog === $key ? 'chip.active' : 'chip.inactive'),
                            ])
                        >
                            <span>{{ $tabLabel }}</span>
                            <span class="{{ Presets::get('chip.count') }}">{{ Format::number($counts[$key] ?? 0, 0) }}</span>
                        </a>
                    @endforeach
                </nav>

                @if (in_array($catalog, ['clientes', 'materiales', 'productos'], true))
                    <button
                        type="button"
                        x-data
                        @click="$dispatch('open-excel-import')"
                        class="inline-flex min-h-9 cursor-pointer items-center gap-1.5 rounded-xl border border-ember-400/35 bg-ember-500/15 px-3 text-xs font-semibold text-ember-200 transition hover:bg-ember-500/25 shrink-0"
                    >
                        <x-ui.icon name="action.download_excel" size="sm" />
                        <span>Carga Excel</span>
                    </button>
                @endif
            </div>
        </x-ui.page-header>

        @if (in_array($catalog, ['clientes', 'materiales', 'productos'], true))
            @include('catalogs.partials.excel-import-bar')
        @endif

        @if ($catalog === 'clientes' && ($fiscalAlerts['total_count'] ?? 0) > 0)
            <div class="shrink-0 min-w-0">
                @include('catalogs.partials.client-fiscal-alerts-banner')
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-start min-w-0 flex-1 min-h-0">
            <div class="lg:col-span-4 min-w-0 min-h-0 lg:max-h-full lg:overflow-y-auto pr-1">
            <x-ui.card
                variant="raised"
                :title="$editing->exists ? 'Editar registro' : 'Nuevo registro'"
                :icon="$editing->exists ? 'action.edit' : 'action.add'"
            >
                <form data-dirty-guard class="space-y-4" method="post" enctype="multipart/form-data" autocomplete="off" action="{{ route('catalogs.save', [$catalog, $editing->id]) }}">
                    @csrf
                    @if ($catalog === 'clientes')
                        @include('catalogs.partials.client-form')
                    @elseif ($catalog === 'materiales')
                        @include('catalogs.partials.material-form')
                    @elseif ($catalog === 'levels')
                        @include('catalogs.partials.level-form')
                    @else
                        @foreach ($fields as $nombre => $label)
                            @php
                                $options = match ($nombre) {
                                    'empresa_id' => $empresas->pluck('nombre', 'id')->all(),
                                    'cliente_id' => $clientes->pluck('nombre', 'id')->all(),
                                    'material_id' => $materiales->pluck('nombre', 'id')->all(),
                                    'tipo' => $materialKindOptions,
                                    'familia_carga' => $materialLoadFamilyOptions,
                                    'estado' => $furnaceStatusOptions,
                                    default => null,
                                };
                                $value = $editing->$nombre;
                                if ($value instanceof \DateTimeInterface) {
                                    $value = $value->format('Y-m-d');
                                } elseif ($nombre === 'tipo' && ! $editing->exists) {
                                    $value = 'fundicion';
                                } elseif ($nombre === 'estado' && ! $editing->exists) {
                                    $value = 'disponible';
                                }
                                $tipo = match (true) {
                                    in_array($nombre, ['fecha_compra', 'fecha_compromiso'], true) => 'date',
                                    in_array($nombre, ['nivel', 'peso_unitario_kg', 'capacidad_kg', 'temperatura_actual'], true) => 'number',
                                    $nombre === 'descripcion' => 'textarea',
                                    $nombre === 'correo' => 'email',
                                    default => 'text',
                                };
                                $isRequired = match ($catalog) {
                                    'materiales' => in_array($nombre, ['nombre', 'tipo'], true),
                                    'productos' => in_array($nombre, ['codigo_interno', 'nombre', 'material_id', 'peso_unitario_kg'], true),
                                    'hornos' => in_array($nombre, ['nombre', 'capacidad_kg', 'estado'], true),
                                    'purchases' => in_array($nombre, ['empresa_id', 'cliente_id', 'numero_interno'], true),
                                    'levels' => $nombre === 'nivel',
                                    default => false,
                                };
                            @endphp

                            @if ($nombre === 'requiere_maquinado')
                                <label class="inline-flex min-h-11 items-center gap-2.5 text-sm text-slate-200 cursor-pointer">
                                    <input type="hidden" name="requiere_maquinado" value="0">
                                    <input
                                        type="checkbox"
                                        name="requiere_maquinado"
                                        value="1"
                                        class="size-4 rounded border-white/25 bg-ink-950 text-ember-500 focus:ring-ember-400"
                                        @checked(old('requiere_maquinado', $editing->requiere_maquinado))
                                    >
                                    <span>{{ $label }}</span>
                                </label>
                            @elseif ($catalog === 'materiales' && $nombre === 'familia_carga')
                                @include('catalogs.partials.load-group-field', [
                                    'label' => $label,
                                    'value' => $value,
                                    'options' => $options,
                                ])
                            @elseif ($nombre === 'cliente_id')
                                <x-ui.searchable-select
                                    :name="$nombre"
                                    :label="$label"
                                    :value="$value"
                                    :options="SearchableOptions::clients($clientes)"
                                    code-label="RFC"
                                    placeholder="Buscar por nombre, razón social o RFC…"
                                    empty-text="Sin clientes coincidentes."
                                    :required="$isRequired"
                                />
                            @elseif ($nombre === 'material_id')
                                <x-ui.searchable-select
                                    :name="$nombre"
                                    :label="$label"
                                    :value="$value"
                                    :options="SearchableOptions::materials($materiales, true)"
                                    placeholder="Buscar material o grupo…"
                                    empty-text="Sin materiales coincidentes."
                                    :required="$isRequired"
                                />
                            @else
                                <x-ui.field
                                    :name="$nombre"
                                    :label="$label"
                                    :value="$value"
                                    :type="$tipo"
                                    :options="$options"
                                    :required="$isRequired"
                                    :min="$catalog === 'levels' && $nombre === 'nivel' ? 1 : (in_array($nombre, ['peso_unitario_kg', 'capacidad_kg', 'temperatura_actual'], true) ? 0 : null)"
                                    :max="$catalog === 'levels' && $nombre === 'nivel' ? 255 : (in_array($nombre, ['peso_unitario_kg', 'capacidad_kg'], true) ? 999999 : ($nombre === 'temperatura_actual' ? 3000 : null))"
                                    :maxlength="in_array($nombre, ['codigo_interno', 'codigo_cliente', 'numero_interno', 'numero_externo'], true) ? 120 : ($nombre === 'nombre' ? 255 : null)"
                                    :inputmode="in_array($nombre, ['peso_unitario_kg', 'capacidad_kg'], true) ? 'decimal' : ($nombre === 'temperatura_actual' ? 'numeric' : null)"
                                    :data-input-mask="in_array($nombre, ['codigo_interno', 'codigo_cliente', 'numero_interno', 'numero_externo'], true) ? 'code' : (in_array($nombre, ['peso_unitario_kg', 'capacidad_kg'], true) ? 'decimal' : ($nombre === 'temperatura_actual' ? 'integer' : null))"
                                    :help="match (true) {
                                        $catalog === 'levels' && $nombre === 'nombre' => 'Opcional: si lo dejas vacío se guarda como «Nivel N».',
                                        $catalog === 'productos' && $nombre === 'codigo_interno' => 'Identificador interno de pieza (inicia regularmente con B o Q). Único por variante y distinto de la OC Interna.',
                                        $catalog === 'productos' && $nombre === 'codigo_cliente' => 'Código que el cliente asigna a su pieza o modelo (distinto de su Orden de Compra).',
                                        $catalog === 'purchases' && $nombre === 'numero_interno' => 'Folio interno de compra (inicia regularmente con números). Único en todo el sistema.',
                                        $catalog === 'purchases' && $nombre === 'numero_externo' => 'Folio del documento de compra enviado por el cliente (distinto del código de producto).',
                                        default => null,
                                    }"
                                    :step="in_array($nombre, ['peso_unitario_kg', 'capacidad_kg'], true) ? '0.001' : ($nombre === 'temperatura_actual' ? '1' : null)"
                                    autocomplete="off"
                                />
                            @endif
                        @endforeach
                    @endif

                    <div class="flex flex-wrap items-center gap-2.5 pt-2">
                        <x-ui.btn type="submit" variant="primary" icon="action.save" data-dirty-submit disabled>
                            Guardar
                        </x-ui.btn>
                        <span data-dirty-hint class="text-xs text-slate-400">Sin cambios pendientes por guardar.</span>
                        @if ($editing->exists)
                            <x-ui.btn variant="ghost" icon="action.close" :href="route('catalogs.index', $catalog)">
                                Cancelar edición
                            </x-ui.btn>
                        @endif
                    </div>
                </form>
            </x-ui.card>
        </div>

        <div class="lg:col-span-8 min-w-0 min-h-0 lg:h-full flex flex-col gap-2.5 lg:overflow-hidden">
            <x-ui.card variant="flat" class="p-2.5! shrink-0">
                <form method="get" action="{{ route('catalogs.index', $catalog) }}" class="flex flex-wrap items-center gap-2">
                    <div class="flex-1 min-w-48">
                        <label for="f-catalog-search" class="sr-only">Buscar en {{ strtolower($title) }}</label>
                        <input
                            id="f-catalog-search"
                            type="text"
                            name="q"
                            value="{{ $q }}"
                            placeholder="Buscar en {{ strtolower($title) }} por nombre, código o referencia…"
                            autocomplete="off"
                            class="{{ Presets::get('field.control') }} min-h-9! py-1.5! text-sm"
                        >
                    </div>
                    <x-ui.btn type="submit" size="sm" variant="secondary" icon="action.search" class="min-h-9 shrink-0">
                        Buscar
                    </x-ui.btn>
                    @if ($q !== '')
                        <x-ui.btn size="sm" variant="ghost" icon="action.close" :href="route('catalogs.index', $catalog)" class="min-h-9 shrink-0">
                            Limpiar
                        </x-ui.btn>
                    @endif
                </form>
            </x-ui.card>

            @if ($records->isEmpty())
                <x-ui.card variant="flat" class="flex-1">
                    <x-ui.empty
                        :title="$q !== '' ? 'Sin coincidencias en este catálogo' : 'Sin registros en este catálogo'"
                        :hint="$q !== '' ? 'Prueba con otro término o limpia el filtro.' : 'Usa el formulario lateral para dar de alta el primer registro.'"
                    />
                </x-ui.card>
            @else
                <div class="flex-1 min-h-0 lg:overflow-y-auto pr-1">
                <x-ui.table>
                    <table>
                        <thead>
                            <tr>
                                @foreach ($fields as $label)
                                    <th>{{ $label }}</th>
                                @endforeach
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($records as $record)
                                <tr>
                                    @foreach ($fields as $nombre => $label)
                                        <td @class(['num' => in_array($nombre, ['peso_unitario_kg', 'capacidad_kg', 'temperatura_actual'], true)])>
                                            @if ($nombre === 'requiere_maquinado')
                                                <x-ui.badge :variant="$record->$nombre ? 'ember' : 'neutral'">
                                                    {{ $record->$nombre ? 'Sí' : 'No' }}
                                                </x-ui.badge>
                                            @elseif ($nombre === 'tipo')
                                                <x-ui.badge group="material_kind" :value="$record->tipo" />
                                            @elseif ($nombre === 'familia_carga')
                                                @if ($record->familia_carga)
                                                    <x-ui.badge group="material_load_family" :value="$record->familia_carga" />
                                                @else
                                                    {{ Format::EMPTY }}
                                                @endif
                                            @elseif ($nombre === 'caracteristicas')
                                                @php($items = $record->characteristicsList())
                                                @if ($items !== [])
                                                    <div class="flex flex-wrap gap-1 max-w-md">
                                                        @foreach ($items as $item)
                                                            <x-ui.badge variant="neutral">{{ $item }}</x-ui.badge>
                                                        @endforeach
                                                    </div>
                                                @else
                                                    {{ Format::EMPTY }}
                                                @endif
                                            @elseif ($nombre === 'es_predeterminado')
                                                @if ($record->es_predeterminado)
                                                    <x-ui.badge variant="ember">Predeterminado</x-ui.badge>
                                                @else
                                                    {{ Format::EMPTY }}
                                                @endif
                                            @elseif ($nombre === 'estado')
                                                <x-ui.badge group="furnace_status" :value="$record->estado" />
                                            @elseif ($nombre === 'empresa_id')
                                                {{ $empresas->firstWhere('id', $record->$nombre)?->nombre ?? Format::EMPTY }}
                                            @elseif ($nombre === 'cliente_id')
                                                {{ $clientes->firstWhere('id', $record->$nombre)?->nombre ?? Format::EMPTY }}
                                            @elseif ($nombre === 'material_id')
                                                {{ $materiales->firstWhere('id', $record->$nombre)?->nombre ?? Format::EMPTY }}
                                            @elseif ($nombre === 'fecha_constancia_fiscal')
                                                @php($csfStatus = $record->fiscalCertificateStatus())
                                                @php($csfExpires = $record->fiscalCertificateExpiresAt())
                                                @if ($record->fecha_constancia_fiscal && $csfExpires)
                                                    <div class="flex flex-wrap items-center gap-1.5">
                                                        <x-ui.badge group="fiscal_certificate_status" :value="$csfStatus" />
                                                        <span class="text-xs text-slate-300 num" title="Emitida {{ Format::date($record->fecha_constancia_fiscal) }}">
                                                            {{ $csfStatus === 'vencida' ? 'Venció' : 'Vence' }} {{ Format::date($csfExpires) }}
                                                        </span>
                                                        @if ($record->latestFiscalCertificate)
                                                            <x-ui.btn
                                                                size="sm"
                                                                variant="secondary"
                                                                icon="action.view"
                                                                :href="route('attachments.preview', $record->latestFiscalCertificate)"
                                                                target="_blank"
                                                                class="min-h-8 px-2.5 text-xs"
                                                            >
                                                                Ver
                                                            </x-ui.btn>
                                                        @endif
                                                    </div>
                                                @elseif ($record->latestFiscalCertificate)
                                                    <div class="flex flex-wrap items-center gap-1.5">
                                                        <x-ui.badge variant="warn">Sin fecha</x-ui.badge>
                                                        <x-ui.btn
                                                            size="sm"
                                                            variant="secondary"
                                                            icon="action.view"
                                                            :href="route('attachments.preview', $record->latestFiscalCertificate)"
                                                            target="_blank"
                                                            class="min-h-8 px-2.5 text-xs"
                                                        >
                                                            Ver
                                                        </x-ui.btn>
                                                    </div>
                                                @else
                                                    {{ Format::EMPTY }}
                                                @endif
                                            @elseif ($record->$nombre instanceof \DateTimeInterface)
                                                {{ Format::date($record->$nombre) }}
                                            @elseif ($nombre === 'peso_unitario_kg')
                                                {{ Format::kg($record->$nombre, 3) }}
                                            @elseif ($nombre === 'capacidad_kg')
                                                {{ Format::kg($record->$nombre, 0) }}
                                            @elseif ($nombre === 'temperatura_actual')
                                                {{ $record->$nombre !== null ? Format::number($record->$nombre, 0) . ' °C' : Format::EMPTY }}
                                            @else
                                                {{ $record->$nombre ?? Format::EMPTY }}
                                            @endif
                                        </td>
                                    @endforeach
                                    <td class="whitespace-nowrap">
                                        <div class="flex items-center gap-1.5">
                                            @if ($catalog === 'materiales')
                                                @php($directPdf = $materialPdfById->get($record->id))
                                                @if ($directPdf)
                                                    <x-ui.btn
                                                        variant="secondary"
                                                        size="sm"
                                                        icon="action.view"
                                                        :href="route('attachments.preview', $directPdf)"
                                                        target="_blank"
                                                        class="min-h-8 px-2.5 text-xs"
                                                    >
                                                        Ver PDF
                                                    </x-ui.btn>
                                                @elseif ($record->activeSpecification || $record->specifications->isNotEmpty())
                                                    <x-ui.btn
                                                        variant="secondary"
                                                        size="sm"
                                                        icon="action.download_pdf"
                                                        :href="route('exports.pdf.material-spec', $record)"
                                                        target="_blank"
                                                        class="min-h-8 px-2.5 text-xs"
                                                    >
                                                        PDF Ficha
                                                    </x-ui.btn>
                                                @endif

                                                <form
                                                    method="post"
                                                    enctype="multipart/form-data"
                                                    action="{{ route('catalogs.materials.pdf.upload', $record) }}"
                                                    class="inline-flex"
                                                >
                                                    @csrf
                                                    <label
                                                        class="inline-flex min-h-8 cursor-pointer items-center gap-1.5 rounded-lg border px-2.5 text-xs font-semibold transition {{ $directPdf ? 'border-info/40 bg-info/12 text-info hover:bg-info/22' : 'border-ember-400/30 bg-ember-500/10 text-ember-200 hover:bg-ember-500/20' }}"
                                                        title="{{ $directPdf ? 'Reemplazar ficha técnica PDF' : 'Subir ficha técnica PDF' }}"
                                                    >
                                                        <x-ui.icon name="action.upload_file" size="sm" />
                                                        <span>{{ $directPdf ? 'Reemplazar' : 'Subir PDF' }}</span>
                                                        <input
                                                            type="file"
                                                            name="ficha_tecnica_pdf"
                                                            accept=".pdf,application/pdf"
                                                            class="sr-only"
                                                            onchange="if (this.files.length) this.form.submit();"
                                                        >
                                                    </label>
                                                </form>

                                                @if ($directPdf)
                                                    <form
                                                        method="post"
                                                        action="{{ route('catalogs.materials.pdf.delete', $record) }}"
                                                        class="inline-flex"
                                                        onsubmit="return confirm('¿Eliminar la ficha técnica PDF de {{ addslashes($record->nombre) }}?');"
                                                    >
                                                        @csrf
                                                        @method('DELETE')
                                                        <button
                                                            type="submit"
                                                            class="inline-flex min-h-8 cursor-pointer items-center gap-1 rounded-lg border border-rose-400/30 bg-rose-500/10 px-2 text-xs font-semibold text-rose-200 transition hover:bg-rose-500/20"
                                                            title="Eliminar ficha técnica PDF"
                                                        >
                                                            <x-ui.icon name="action.delete" size="sm" />
                                                        </button>
                                                    </form>
                                                @endif
                                            @endif
                                            <x-ui.btn
                                                variant="ghost"
                                                size="sm"
                                                icon="action.edit"
                                                :href="route('catalogs.index', array_filter([$catalog, 'edit' => $record->id, 'q' => $q ?: null]))"
                                                class="min-h-8 px-2.5 text-xs"
                                            >
                                                Editar
                                            </x-ui.btn>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <x-slot:cards>
                        @foreach ($records as $record)
                            <x-ui.card variant="solid" class="space-y-2">
                                <dl class="grid grid-cols-1 gap-1.5 text-sm">
                                    @foreach ($fields as $nombre => $label)
                                        <div class="flex items-baseline justify-between gap-2 border-b border-white/5 pb-1 last:border-0">
                                            <dt class="text-meta">{{ $label }}</dt>
                                            <dd class="text-right text-slate-100 font-medium min-w-0 truncate">
                                                @if ($nombre === 'requiere_maquinado')
                                                    {{ $record->$nombre ? 'Sí' : 'No' }}
                                                @elseif ($nombre === 'tipo')
                                                    {{ \App\Support\Labels::get('material_kind', $record->tipo) }}
                                                @elseif ($nombre === 'familia_carga')
                                                    {{ \App\Support\Labels::get('material_load_family', $record->familia_carga) }}
                                                @elseif ($nombre === 'caracteristicas')
                                                    @php($items = $record->characteristicsList())
                                                    {{ $items !== [] ? implode(', ', $items) : Format::EMPTY }}
                                                @elseif ($nombre === 'es_predeterminado')
                                                    {{ $record->es_predeterminado ? 'Sí (Estándar)' : Format::EMPTY }}
                                                @elseif ($nombre === 'estado')
                                                    {{ \App\Support\Labels::get('furnace_status', $record->estado) }}
                                                @elseif ($nombre === 'empresa_id')
                                                    {{ $empresas->firstWhere('id', $record->$nombre)?->nombre ?? Format::EMPTY }}
                                                @elseif ($nombre === 'cliente_id')
                                                    {{ $clientes->firstWhere('id', $record->$nombre)?->nombre ?? Format::EMPTY }}
                                                @elseif ($nombre === 'material_id')
                                                    {{ $materiales->firstWhere('id', $record->$nombre)?->nombre ?? Format::EMPTY }}
                                                @elseif ($nombre === 'fecha_constancia_fiscal')
                                                    @php($csfStatus = $record->fiscalCertificateStatus())
                                                    @php($csfExpires = $record->fiscalCertificateExpiresAt())
                                                    @if ($record->fecha_constancia_fiscal && $csfExpires)
                                                        <span class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                                            <x-ui.badge group="fiscal_certificate_status" :value="$csfStatus" />
                                                            <span class="num">{{ Format::date($csfExpires) }}</span>
                                                        </span>
                                                    @elseif ($record->latestFiscalCertificate)
                                                        <span class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                                            <x-ui.badge variant="warn">Sin fecha</x-ui.badge>
                                                            <x-ui.btn
                                                                size="sm"
                                                                variant="secondary"
                                                                icon="action.view"
                                                                :href="route('attachments.preview', $record->latestFiscalCertificate)"
                                                                target="_blank"
                                                                class="min-h-8 px-2.5 text-xs"
                                                            >
                                                                Ver
                                                            </x-ui.btn>
                                                        </span>
                                                    @else
                                                        {{ Format::EMPTY }}
                                                    @endif
                                                @elseif ($record->$nombre instanceof \DateTimeInterface)
                                                    {{ Format::date($record->$nombre) }}
                                                @elseif ($nombre === 'peso_unitario_kg')
                                                    {{ Format::kg($record->$nombre, 3) }}
                                                @elseif ($nombre === 'capacidad_kg')
                                                    {{ Format::kg($record->$nombre, 0) }}
                                                @elseif ($nombre === 'temperatura_actual')
                                                    {{ $record->$nombre !== null ? Format::number($record->$nombre, 0) . ' °C' : Format::EMPTY }}
                                                @else
                                                    {{ $record->$nombre ?? Format::EMPTY }}
                                                @endif
                                            </dd>
                                        </div>
                                    @endforeach
                                </dl>
                                <div class="pt-1">
                                    <x-ui.btn
                                        variant="ghost"
                                        size="sm"
                                        icon="action.edit"
                                        :href="route('catalogs.index', array_filter([$catalog, 'edit' => $record->id, 'q' => $q ?: null]))"
                                    >
                                        Editar
                                    </x-ui.btn>
                                </div>
                            </x-ui.card>
                        @endforeach
                    </x-slot:cards>
                </x-ui.table>
                </div>

                <div class="shrink-0 glass-1 rounded-xl px-3 py-2">
                    {{ $records->links() }}
                </div>
            @endif
        </div>
    </div>
    </div>
@endsection
