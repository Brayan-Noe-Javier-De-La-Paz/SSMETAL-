@php
    use App\Models\Client;
    use App\Support\Format;
    use App\Support\Ui\Presets;

    $hasCsfFile = $client_constancia_archivo instanceof \Illuminate\Http\UploadedFile;
    $previewClient = null;
    if ($clientMode === 'extenso' && $hasCsfFile && trim($client_fecha_constancia_fiscal) !== '') {
        try {
            $previewClient = new Client(['fecha_constancia_fiscal' => $client_fecha_constancia_fiscal]);
        } catch (\Throwable) {
            $previewClient = null;
        }
    }
    $csfPreviewStatus = $previewClient?->fiscalCertificateStatus() ?? 'sin_constancia';
    $csfPreviewExpiry = $previewClient?->fiscalCertificateExpiresAt();
@endphp

<div class="space-y-4">
    <div class="flex flex-wrap gap-2" role="group" aria-label="Formato de captura de cliente">
        <button
            type="button"
            wire:click="setClientMode('simple')"
            class="{{ Presets::get('chip.base') }} py-1.5 px-3 text-xs {{ $clientMode === 'simple' ? Presets::get('chip.active') : Presets::get('chip.inactive') }}"
        >
            Formato simple
        </button>
        <button
            type="button"
            wire:click="setClientMode('extenso')"
            class="{{ Presets::get('chip.base') }} py-1.5 px-3 text-xs {{ $clientMode === 'extenso' ? Presets::get('chip.active') : Presets::get('chip.inactive') }}"
        >
            Formato extenso
        </button>
    </div>

    @if ($clientMode === 'simple')
        <x-ui.field
            name="client_nombre"
            label="Nombre comercial"
            wire:model.live.debounce.150ms="client_nombre"
            placeholder="Ej. Bombas Industriales del Norte"
            maxlength="255"
            autocomplete="off"
            required
        />
        <x-ui.phone-field
            name="client_telefono"
            label="Teléfono (opcional)"
            wire-model="client_telefono"
            :value="$client_telefono"
            help="Elige el país de la LADA y captura los dígitos locales."
        />
        <x-ui.field
            name="client_correo"
            label="Correo (opcional)"
            type="email"
            inputmode="email"
            maxlength="255"
            data-input-mask="email"
            wire:model.blur="client_correo"
            placeholder="compras@cliente.com"
            autocomplete="off"
        />
    @else
        <div class="space-y-4">
            <div class="rounded-xl border border-white/10 bg-white/3 p-3.5 space-y-3">
                <div class="text-section text-ember-400">Datos básicos y fiscales</div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <x-ui.field
                        name="client_nombre"
                        label="Nombre comercial"
                        wire:model.live.debounce.150ms="client_nombre"
                        placeholder="Ej. Bombas Industriales"
                        maxlength="255"
                        autocomplete="off"
                        required
                    />
                    <x-ui.field
                        name="client_razon_social"
                        label="Razón social"
                        wire:model.blur="client_razon_social"
                        placeholder="Ej. Bombas Industriales SA de CV"
                        maxlength="255"
                        autocomplete="off"
                    />
                    <x-ui.field
                        name="client_rfc"
                        label="RFC"
                        maxlength="13"
                        data-input-mask="rfc"
                        class="uppercase placeholder:normal-case"
                        wire:model.blur="client_rfc"
                        placeholder="Ej. BIN010203ABC"
                        help="12 caracteres para empresa o 13 para persona física (sin espacios)."
                        autocomplete="off"
                    />
                    <x-ui.searchable-select
                        name="client_uso_cfdi"
                        label="Uso de CFDI"
                        :options="$cfdiUseOptions"
                        :value="$client_uso_cfdi"
                        wire-model="client_uso_cfdi"
                        placeholder="Buscar clave (ej. G03) o concepto…"
                        empty-text="Sin usos de CFDI coincidentes."
                        help="Clave SAT para facturación electrónica (CFDI 4.0)."
                    />
                    <div class="sm:col-span-2">
                        <x-ui.field
                            name="client_correo_empresa"
                            label="Correo de la empresa"
                            type="email"
                            inputmode="email"
                            maxlength="255"
                            data-input-mask="email"
                            wire:model.blur="client_correo_empresa"
                            placeholder="facturacion@empresa.com"
                            help="Correo corporativo o de facturación de la empresa."
                            autocomplete="off"
                        />
                    </div>
                </div>
            </div>

            <div class="rounded-xl border border-white/10 bg-white/3 p-3.5 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="text-section text-ember-400">Constancia de Situación Fiscal</div>
                    @if ($hasCsfFile && $previewClient && $csfPreviewExpiry)
                        <x-ui.badge group="fiscal_certificate_status" :value="$csfPreviewStatus" />
                    @endif
                </div>

                <x-ui.dropzone
                    name="client_constancia_archivo"
                    label="Archivo de Constancia de Situación Fiscal"
                    wireModel="client_constancia_archivo"
                    :file="$client_constancia_archivo"
                    accept=".pdf,.jpg,.jpeg,.png,.webp"
                    hint="PDF, JPG, PNG o WEBP · Máx. 20 MB · Se archiva en la carpeta histórica del cliente."
                    clearAction="clearClientCertificate"
                />

                <div class="grid gap-3 sm:grid-cols-2 items-start">
                    <x-ui.field
                        name="client_fecha_constancia_fiscal"
                        label="Fecha de emisión de constancia"
                        type="date"
                        max="{{ today()->toDateString() }}"
                        wire:model.live="client_fecha_constancia_fiscal"
                        :disabled="! $hasCsfFile"
                        help="{{ $hasCsfFile ? 'Necesaria para calcular la vigencia (3 meses) y enviar avisos de vencimiento.' : 'Sube primero el archivo de la constancia para habilitar esta fecha.' }}"
                        autocomplete="off"
                    />
                    <div class="rounded-xl border border-white/10 bg-ink-900/50 px-3 py-2.5 text-xs space-y-1">
                        <div class="text-label">Estado de vigencia</div>
                        @if (! $hasCsfFile)
                            <div class="text-slate-400">Sube primero el archivo de la constancia para habilitar la fecha de emisión y calcular su vigencia.</div>
                        @elseif ($previewClient && $csfPreviewExpiry)
                            <div class="text-slate-100 font-medium num">
                                {{ $csfPreviewStatus === 'vencida' ? 'Caducó el ' . Format::date($csfPreviewExpiry) : 'Vigente hasta ' . Format::date($csfPreviewExpiry) }}
                            </div>
                            <div class="text-meta">
                                @if ($csfPreviewStatus === 'vencida')
                                    Se activará alerta para solicitar renovación al cliente.
                                @elseif ($csfPreviewStatus === 'por_vencer')
                                    Próxima a vencer; se mostrará recordatorio en el sistema.
                                @else
                                    Vigencia correcta para facturación y archivo.
                                @endif
                            </div>
                        @else
                            <div class="text-warn font-medium">Fecha de emisión pendiente</div>
                            <div class="text-meta">Captura la fecha de emisión para activar los avisos automáticos de vencimiento.</div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="rounded-xl border border-white/10 bg-white/3 p-3.5 space-y-3">
                <div class="text-section text-ember-400">Contacto principal</div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <x-ui.field
                        name="client_contacto_titulo"
                        label="Cargo"
                        :options="$contactTitleOptions"
                        wire:model.live="client_contacto_titulo"
                        help="Se muestra el nombre completo; se guarda la sigla."
                        autocomplete="off"
                    />
                    <x-ui.field
                        name="client_contacto_nombres"
                        label="Nombre(s)"
                        maxlength="120"
                        data-input-mask="person-name"
                        wire:model.blur="client_contacto_nombres"
                        placeholder="Ej. Carlos Alberto"
                        autocomplete="off"
                    />
                    <x-ui.field
                        name="client_contacto_apellido_paterno"
                        label="Apellido paterno"
                        maxlength="80"
                        data-input-mask="person-name"
                        wire:model.blur="client_contacto_apellido_paterno"
                        placeholder="Ej. Garza"
                        autocomplete="off"
                    />
                    <x-ui.field
                        name="client_contacto_apellido_materno"
                        label="Apellido materno"
                        maxlength="80"
                        data-input-mask="person-name"
                        wire:model.blur="client_contacto_apellido_materno"
                        placeholder="Ej. Treviño"
                        autocomplete="off"
                    />
                    <x-ui.field
                        name="client_contacto_puesto"
                        label="Puesto"
                        maxlength="120"
                        wire:model.blur="client_contacto_puesto"
                        placeholder="Ej. Compras"
                        autocomplete="off"
                    />
                    <x-ui.field
                        name="client_correo"
                        label="Correo del contacto"
                        type="email"
                        inputmode="email"
                        maxlength="255"
                        data-input-mask="email"
                        wire:model.blur="client_correo"
                        placeholder="compras@cliente.com"
                        autocomplete="off"
                    />
                    <div class="sm:col-span-2">
                        <x-ui.phone-field
                            name="client_telefono"
                            label="Teléfono"
                            wire-model="client_telefono"
                            :value="$client_telefono"
                            help="Elige el país de la LADA y captura los dígitos locales."
                        />
                    </div>
                </div>
            </div>

            @include('livewire.planning.partials.quick-client-address')
        </div>
    @endif
</div>

