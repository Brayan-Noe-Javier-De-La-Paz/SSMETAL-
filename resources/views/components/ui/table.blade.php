@props(['compact' => false])
{{-- Tabla responsiva estándar. Se escribe HTML plano (<table><thead><tr><th>…); el estilo viene del
     contenedor (Presets 'table.wrapper'). Marcadores: class="num" (cifra a la derecha), class="sticky-col".
     Móvil: pasa un slot "cards" y por debajo de md se muestran tarjetas en lugar de la tabla.

     <x-ui.table>
         <table>…</table>
         <x-slot:cards> @foreach(...) <x-ui.card>…</x-ui.card> @endforeach </x-slot:cards>
     </x-ui.table> --}}
@php
    $hasCards = isset($cards) && ! $cards->isEmpty();
@endphp
@if ($hasCards)
    <div class="{{ \App\Support\Ui\Presets::get('table.cards') }} md:hidden">{{ $cards }}</div>
@endif
<div {{ $attributes->twMerge(\Illuminate\Support\Arr::toCssClasses([
    \App\Support\Ui\Presets::get('table.wrapper'),
    \App\Support\Ui\Presets::get($compact ? 'table.compact' : 'table.padded'),
    'hidden md:block' => $hasCards,
])) }}>
    {{ $slot }}
</div>

