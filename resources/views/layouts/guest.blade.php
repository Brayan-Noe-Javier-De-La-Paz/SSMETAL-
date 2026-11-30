<!DOCTYPE html>
<html lang="es" class="bg-ink-950">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SSMF · SFS | Acceso')</title>
    <link rel="icon" href="{{ asset('Imagenes/Logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>

<body class="bg-transparent text-slate-100 font-sans m-0 min-h-dvh flex flex-col">
    <main class="flex-1 flex items-center justify-center p-4 sm:p-6">
        @yield('content')
    </main>

    <footer class="px-4 sm:px-6 py-4 text-center text-meta">
        <span>Steel Fused Solutions and SS Metal Foundry · {{ now()->year }}</span>
    </footer>

    <x-ui.toast />
    @livewireScripts
</body>

</html>
