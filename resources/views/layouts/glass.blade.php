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
    class="bg-transparent text-slate-100 font-sans m-0 min-h-dvh w-full max-w-full overflow-x-clip flex flex-row"
>
    @auth
        <x-nav.sidebar />
    @endauth

    <div class="flex-1 min-w-0 w-full flex flex-col min-h-dvh">
        @auth
            <x-nav.topbar :title="$title ?? null" />
        @endauth

        <main class="flex-1 min-w-0 w-full py-4 sm:py-6 space-y-6">
            @if (session('success'))
                <div class="mx-4 sm:mx-6 lg:mx-8 glass-1 border-ok/35 px-4 py-3 text-sm text-ok flex items-center gap-2.5" role="status">
                    <x-ui.icon name="state.success" size="md" />
                    <span class="min-w-0">{{ session('success') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div class="mx-4 sm:mx-6 lg:mx-8 glass-1 border-bad/35 px-4 py-3 text-sm text-bad space-y-1" role="alert">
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

            {{ $slot ?? '' }}
            @yield('content')
        </main>

        <footer class="px-4 sm:px-6 py-4 border-t border-white/10 text-meta flex flex-wrap items-center justify-between gap-2 no-print">
            <span>Steel Fused Solutions and SS Metal Foundry · {{ now()->year }}</span>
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

