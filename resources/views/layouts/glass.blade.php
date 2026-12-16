<!DOCTYPE html>
<html lang="es" class="bg-ink-950" @if (auth()->user()?->modo_piso) data-density="floor" @endif>

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? null ? $title . ' · SSMF · SFS' : 'SSMF · SFS | Control de producción' }}</title>
    <link rel="icon" href="{{ asset('Imagenes/Logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>

<body
    x-data="{
        mobileMenu: false,
        collapsed: localStorage.getItem('ssmf_sidebar_collapsed') === '1',
        toggleCollapse() {
            this.collapsed = !this.collapsed;
            localStorage.setItem('ssmf_sidebar_collapsed', this.collapsed ? '1' : '0');
        }
    }"
    x-effect="localStorage.setItem('ssmf_sidebar_collapsed', collapsed ? '1' : '0')"
    class="bg-transparent text-slate-100 font-sans m-0 min-h-dvh w-full max-w-full overflow-x-clip flex flex-row"
>
    {{-- Barra superior fina de carga para peticiones Livewire/navegación --}}
    <div id="ssmf-top-loader" class="pointer-events-none fixed top-0 inset-x-0 z-50 h-0.5 opacity-0 transition-opacity duration-150 overflow-hidden no-print" aria-hidden="true">
        <div class="ssmf-progress-bar"></div>
    </div>

    @auth
        <x-nav.sidebar />
    @endauth

    <div class="flex-1 min-w-0 w-full flex flex-col min-h-dvh lg:h-dvh lg:overflow-hidden">
        @auth
            <x-nav.topbar :title="$title ?? null" />
        @endauth

        <main class="flex-1 min-h-0 min-w-0 w-full lg:overflow-y-auto py-4 sm:py-5 space-y-5">
            @if (session('success'))
                <div class="mx-4 sm:mx-6 lg:mx-8">
                    <x-ui.alert variant="ok" dismissible>{{ session('success') }}</x-ui.alert>
                </div>
            @endif

            @if (session('warning'))
                <div class="mx-4 sm:mx-6 lg:mx-8">
                    <x-ui.alert variant="warn" dismissible>{{ session('warning') }}</x-ui.alert>
                </div>
            @endif

            @if (session('info'))
                <div class="mx-4 sm:mx-6 lg:mx-8">
                    <x-ui.alert variant="info" dismissible>{{ session('info') }}</x-ui.alert>
                </div>
            @endif

            @if ($errors->any())
                <div class="mx-4 sm:mx-6 lg:mx-8">
                    <x-ui.alert variant="bad" title="Revisa lo siguiente antes de continuar" dismissible data-validation-alert>
                        <ul class="list-disc list-inside space-y-0.5 text-slate-200">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </x-ui.alert>
                </div>
            @endif

            {{ $slot ?? '' }}
            @yield('content')
        </main>

        <footer
            x-data="{
                open: false,
                help: null,
                setHelp(detail) {
                    this.help = detail;
                    this.open = false;
                }
            }"
            x-on:ssmf-view-help.window="setHelp($event.detail)"
            x-on:keydown.escape.window="open = false"
            class="relative shrink-0 px-4 sm:px-6 py-2.5 border-t border-white/10 text-meta flex flex-wrap items-center justify-between gap-2 no-print"
        >
            <span>Steel Fused Solutions and SS Metal Foundry · {{ now()->year }}</span>

            <div x-show="help" x-cloak class="relative" x-on:click.outside="open = false">
                <button
                    type="button"
                    x-on:click="open = ! open"
                    class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/5 px-3 py-1 text-xs font-medium text-slate-200 hover:border-ember-500/45 hover:text-ember-300 transition cursor-pointer"
                >
                    <x-ui.icon name="misc.tip" size="sm" class="text-ember-400" />
                    <span x-text="help?.title || '¿Cómo usar esta vista?'"></span>
                </button>

                <div
                    x-show="open"
                    x-transition
                    class="absolute bottom-full left-1/2 -translate-x-1/2 mb-2 z-50 w-[min(92vw,34rem)] rounded-2xl border border-ember-500/35 bg-ink-950/95 backdrop-blur-md p-4 shadow-2xl text-left space-y-2"
                >
                    <div class="flex items-center justify-between gap-2 border-b border-white/10 pb-2">
                        <span class="text-xs font-semibold text-ember-400" x-text="help?.title || '¿Cómo usar esta vista?'"></span>
                        <button type="button" x-on:click="open = false" class="text-xs text-slate-400 hover:text-slate-100 cursor-pointer">Cerrar</button>
                    </div>
                    <p x-show="help?.subtitle" class="text-xs text-slate-300" x-text="help?.subtitle"></p>
                    <ul x-show="help?.steps?.length" class="space-y-1 text-xs text-slate-200 list-disc list-inside">
                        <template x-for="(step, idx) in (help?.steps || [])" :key="idx">
                            <li x-text="step"></li>
                        </template>
                    </ul>
                </div>
            </div>

            <span>Control de producción · <time class="num">{{ now()->format('d/m/Y H:i') }}</time></span>
        </footer>
    </div>

    @auth
        <livewire:shared.global-search />
    @endauth
    <x-ui.toast />
    @livewireScripts
</body>

</html>
