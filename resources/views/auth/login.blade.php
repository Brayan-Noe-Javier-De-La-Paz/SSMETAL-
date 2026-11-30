@extends('layouts.app')
@section('content')
    <section class="login panel">
        <div class="eyebrow">ACCESO AL SISTEMA</div>
        <h1>Producción bajo control.</h1>
        <p class="muted">Steel Fused Solutions and SS Metal Foundry</p>
        <form method="post" action="{{ route('login.submit') }}" class="stack">@csrf
            <x-field
                name="usuario"
                label="Usuario"
                :required="true"
                autocomplete="username"
                autofocus
            />
            <x-field
                name="contrasena"
                label="Contraseña"
                type="password"
                :required="true"
                autocomplete="current-password"
            />
            <button class="btn">Ingresar</button>
        </form>
        <p class="muted small">Acceso exclusivo para usuarios autorizados.</p>
    </section>
@endsection
