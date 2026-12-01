@php
    use App\Support\Ui\Presets;
@endphp

@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Paginación" class="{{ Presets::get('pagination.nav') }}">
        <p class="{{ Presets::get('pagination.summary') }}">
            Mostrando <strong class="font-semibold text-slate-100 num">{{ $paginator->firstItem() }}</strong>
            a <strong class="font-semibold text-slate-100 num">{{ $paginator->lastItem() }}</strong>
            de <strong class="font-semibold text-slate-100 num">{{ $paginator->total() }}</strong> resultados
        </p>

        <div class="{{ Presets::get('pagination.list') }}">
            @if ($paginator->onFirstPage())
                <span aria-disabled="true" aria-label="Anterior" class="{{ Presets::get('pagination.disabled') }}">
                    <x-ui.icon name="action.prev" size="sm" />
                    <span class="hidden sm:inline">Anterior</span>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Anterior" class="{{ Presets::get('pagination.btn') }}">
                    <x-ui.icon name="action.prev" size="sm" />
                    <span class="hidden sm:inline">Anterior</span>
                </a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="{{ Presets::get('pagination.dots') }}" aria-hidden="true">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" class="{{ Presets::get('pagination.active') }}">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="{{ Presets::get('pagination.btn') }}" aria-label="Ir a página {{ $page }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Siguiente" class="{{ Presets::get('pagination.btn') }}">
                    <span class="hidden sm:inline">Siguiente</span>
                    <x-ui.icon name="action.next" size="sm" />
                </a>
            @else
                <span aria-disabled="true" aria-label="Siguiente" class="{{ Presets::get('pagination.disabled') }}">
                    <span class="hidden sm:inline">Siguiente</span>
                    <x-ui.icon name="action.next" size="sm" />
                </span>
            @endif
        </div>
    </nav>
@endif

