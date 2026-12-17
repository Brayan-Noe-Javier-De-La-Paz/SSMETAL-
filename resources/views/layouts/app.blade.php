<!DOCTYPE html>
<html lang="es" class="bg-ink-950 lg:h-dvh lg:overflow-hidden" @if (auth()->user()?->modo_piso) data-density="floor" @endif>

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SSMF · SFS | Control de producción')</title>
    <link rel="icon" href="{{ asset('Imagenes/Logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>

<body
    x-data="{
        mobileMenu: false,
        collapsed: true
    }"
    class="bg-transparent text-slate-100 font-sans m-0 min-h-dvh lg:h-dvh lg:overflow-hidden w-full max-w-full overflow-x-clip flex flex-row"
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
            <x-nav.topbar />
        @endauth

        <main class="@container/page flex-1 min-h-0 min-w-0 w-full lg:overflow-y-auto px-4 py-4 sm:px-6 lg:px-8 flex flex-col gap-4">
            @if (session('success'))
                <div class="glass-1 border-ok/35 px-4 py-3 text-sm text-ok flex items-center gap-2.5" role="status">
                    <x-ui.icon name="state.success" size="md" />
                    <span class="min-w-0">{{ session('success') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div class="glass-1 border-bad/35 px-4 py-3 text-sm text-bad space-y-1" role="alert">
                    <div class="font-semibold flex items-center gap-2">
                        <x-ui.icon name="state.error" size="md" />
                        <span>Revisa lo siguiente:</span>
                    </div>
                    <ul class="list-disc list-inside space-y-0.5 text-slate-200">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>

        <footer class="shrink-0 px-4 sm:px-6 py-2.5 border-t border-white/10 text-meta flex flex-wrap items-center justify-between gap-2 no-print">
            <span>Steel Fused Solutions and SS Metal Foundry · {{ now()->year }}</span>
            <span>Registro manual de producción · <time class="num">{{ now()->format('d/m/Y H:i') }}</time></span>
        </footer>
    </div>

    @auth
        <livewire:shared.global-search />
    @endauth
    <x-ui.toast />
    @livewireScripts
</body>

</html>
