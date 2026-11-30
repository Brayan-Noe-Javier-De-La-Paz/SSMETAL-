{{-- Contenedor estándar de página: centrado, con tope de ancho, sin overflow y con despeje inferior
     para toasts y barra de gestos. Toda vista nueva va dentro de <x-ui.page>. --}}
<div {{ $attributes->twMerge(\App\Support\Ui\Presets::get('page.container')) }}>
    {{ $slot }}
</div>
