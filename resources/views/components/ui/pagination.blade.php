@php
    use App\Support\Ui\Presets;

    $current = (int) $paginator->currentPage();
    $last = (int) $paginator->lastPage();
    $pageName = $paginator->getPageName();
    $isLivewire = isset($this) && $this instanceof \Livewire\Component;

    $window = 5;
    $half = intdiv($window, 2);
    $start = max(1, $current - $half);
    $end = min($last, $start + $window - 1);
    $start = max(1, $end - $window + 1);

    $showLeftDots = $start > 1;
    $showRightDots = $end < $last;
@endphp

@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Paginación" class="{{ Presets::get('pagination.nav') }}">
        <p class="{{ Presets::get('pagination.summary') }}">
            Mostrando <strong class="font-semibold text-slate-100 num">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}</strong>
            de <strong class="font-semibold text-slate-100 num">{{ $paginator->total() }}</strong>
            · Página <strong class="font-semibold text-slate-100 num">{{ $current }}</strong> de <strong class="font-semibold text-slate-100 num">{{ $last }}</strong>
        </p>

        <div class="{{ Presets::get('pagination.list') }}">
            @if ($paginator->onFirstPage())
                <span aria-disabled="true" aria-label="Anterior" class="{{ Presets::get('pagination.disabled') }}">
                    <x-ui.icon name="action.prev" size="sm" />
                    <span class="hidden sm:inline">Anterior</span>
                </span>
            @elseif ($isLivewire)
                <button
                    type="button"
                    wire:click="previousPage('{{ $pageName }}')"
                    wire:loading.attr="disabled"
                    rel="prev"
                    aria-label="Anterior"
                    class="{{ Presets::get('pagination.btn') }} cursor-pointer"
                >
                    <x-ui.icon name="action.prev" size="sm" />
                    <span class="hidden sm:inline">Anterior</span>
                </button>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Anterior" class="{{ Presets::get('pagination.btn') }}">
                    <x-ui.icon name="action.prev" size="sm" />
                    <span class="hidden sm:inline">Anterior</span>
                </a>
            @endif

            @if ($showLeftDots)
                <span class="{{ Presets::get('pagination.dots') }}" aria-hidden="true">…</span>
            @endif

            @for ($page = $start; $page <= $end; $page++)
                @if ($page === $current)
                    <span wire:key="pg-{{ $pageName }}-{{ $page }}" aria-current="page" class="{{ Presets::get('pagination.active') }}">{{ $page }}</span>
                @elseif ($isLivewire)
                    <button
                        type="button"
                        wire:key="pg-{{ $pageName }}-{{ $page }}"
                        wire:click="gotoPage({{ $page }}, '{{ $pageName }}')"
                        wire:loading.attr="disabled"
                        class="{{ Presets::get('pagination.btn') }} cursor-pointer"
                        aria-label="Ir a página {{ $page }}"
                    >
                        {{ $page }}
                    </button>
                @else
                    <a
                        href="{{ $paginator->url($page) }}"
                        class="{{ Presets::get('pagination.btn') }}"
                        aria-label="Ir a página {{ $page }}"
                    >
                        {{ $page }}
                    </a>
                @endif
            @endfor

            @if ($showRightDots)
                <span class="{{ Presets::get('pagination.dots') }}" aria-hidden="true">…</span>
            @endif

            @if ($paginator->hasMorePages())
                @if ($isLivewire)
                    <button
                        type="button"
                        wire:click="nextPage('{{ $pageName }}')"
                        wire:loading.attr="disabled"
                        rel="next"
                        aria-label="Siguiente"
                        class="{{ Presets::get('pagination.btn') }} cursor-pointer"
                    >
                        <span class="hidden sm:inline">Siguiente</span>
                        <x-ui.icon name="action.next" size="sm" />
                    </button>
                @else
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Siguiente" class="{{ Presets::get('pagination.btn') }}">
                        <span class="hidden sm:inline">Siguiente</span>
                        <x-ui.icon name="action.next" size="sm" />
                    </a>
                @endif
            @else
                <span aria-disabled="true" aria-label="Siguiente" class="{{ Presets::get('pagination.disabled') }}">
                    <span class="hidden sm:inline">Siguiente</span>
                    <x-ui.icon name="action.next" size="sm" />
                </span>
            @endif
        </div>
    </nav>
@endif
