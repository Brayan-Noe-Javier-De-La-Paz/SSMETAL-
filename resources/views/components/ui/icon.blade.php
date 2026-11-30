@props(['name', 'size' => 'md'])
{{-- Icono por clave semántica (config/ui_icons.php). Decorativo: aria-hidden. Si es el único contenido
     de un botón, el botón lleva aria-label. Sin el paquete Lucide instalado pinta un hueco del mismo tamaño. --}}
@php
    $sizeClass = \App\Support\Ui\Presets::get('icon.' . $size);
@endphp
@if (\App\Support\Ui\Icons::available())
    <x-dynamic-component :component="\App\Support\Ui\Icons::component($name)" {{ $attributes->twMerge($sizeClass)->merge(['aria-hidden' => 'true', 'data-icon' => $name]) }} />
@else
    <span
        {{ $attributes->twMerge($sizeClass, 'inline-block')->merge(['aria-hidden' => 'true', 'data-icon' => $name]) }}></span>
@endif
