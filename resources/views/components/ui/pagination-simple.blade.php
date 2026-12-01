@php
    use App\Support\Ui\Presets;
@endphp

@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Paginación" class="{{ Presets::get('pagination.nav') }}">
        <p class="{{ Presets::get('pagination.summary') }}">
            Página <strong class="font-semibold text-slate-100 num">{{ $paginator->currentPage() }}</strong>
        </p>

        <div class="{{ Presets::get('pagination.list') }}">
            @if ($paginator->onFirstPage())
                <span aria-disabled="true" aria-label="Anterior" class="{{ Presets::get('pagination.disabled') }}">
                    <x-ui.icon name="action.prev" size="sm" />
                    <span>Anterior</span>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Anterior" class="{{ Presets::get('pagination.btn') }}">
                    <x-ui.icon name="action.prev" size="sm" />
                    <span>Anterior</span>
                </a>
            @endif

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Siguiente" class="{{ Presets::get('pagination.btn') }}">
                    <span>Siguiente</span>
                    <x-ui.icon name="action.next" size="sm" />
                </a>
            @else
                <span aria-disabled="true" aria-label="Siguiente" class="{{ Presets::get('pagination.disabled') }}">
                    <span>Siguiente</span>
                    <x-ui.icon name="action.next" size="sm" />
                </span>
            @endif
        </div>
    </nav>
@endif

