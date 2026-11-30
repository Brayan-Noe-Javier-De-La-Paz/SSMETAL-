<!DOCTYPE html>
<html lang="es" x-data="{ floor: false }" :data-density="floor ? 'floor' : null">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>SSMF · SFS | Catálogo UI Glassmorphism</title>
    <link rel="icon" href="{{ asset('Imagenes/Logo.png') }}">
    @livewireStyles
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="antialiased">
    <header class="glass-3 sticky top-0 z-30 border-b border-white/10">
        <div class="mx-auto flex max-w-480 items-center justify-between gap-3 px-4 py-3 sm:px-6 lg:px-8">
            <div class="flex min-w-0 items-center gap-3">
                <x-ui.icon name="nav.brand" size="lg" class="text-ember-500" />
                <div class="min-w-0">
                    <p class="text-label text-ember-400">Fase 2 · Catálogo visual</p>
                    <p class="text-h3 truncate">SSMF · SFS Design System</p>
                </div>
            </div>
            <div class="flex shrink-0 items-center gap-2">
                <x-ui.btn variant="ghost" size="sm" icon="action.density" x-on:click="floor = !floor">
                    <span x-text="floor ? 'Modo Oficina' : 'Modo Piso (48px+)'"></span>
                </x-ui.btn>
                @auth
                    <x-ui.btn variant="ghost" size="sm" icon="action.back" :href="route('backlog')">Volver</x-ui.btn>
                @endauth
            </div>
        </div>
    </header>

    <main>
        <x-ui.page class="space-y-8 pt-6">
            <x-ui.page-header title="Sistema de Diseño Glassmorphism" eyebrow="SSMF · SFS · Plan v3"
                subtitle="Paleta 60-30-10, capas de vidrio, escala tipográfica industrial, semáforo Verde/Naranja/Roja, checklist de 13 etapas y catálogo Lucide."
                icon="view.executive">
                <x-ui.btn variant="ghost" icon="action.download_pdf"
                    x-on:click="$dispatch('toast', { type: 'info', message: 'Generación de PDF lista con DomPDF v3.' })">
                    Ejemplo PDF
                </x-ui.btn>
                <x-ui.btn variant="primary" icon="action.create_work_order"
                    x-on:click="$dispatch('open-modal', 'demo-modal')">
                    Probar Modal
                </x-ui.btn>
            </x-ui.page-header>

            @include('ui.partials.tokens')
            @include('ui.partials.controls')
            @include('ui.partials.data')
            @include('ui.partials.overlays')
            @include('ui.partials.icons')
        </x-ui.page>
    </main>

    <x-ui.toast />
    @livewireScripts
</body>

</html>

