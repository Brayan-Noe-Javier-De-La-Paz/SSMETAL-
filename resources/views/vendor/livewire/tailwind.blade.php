@php
    use App\Support\Ui\Presets;

    if (! isset($scrollTo)) {
        $scrollTo = 'body';
    }

    $scrollIntoViewJsSnippet = ($scrollTo !== false)
        ? <<<JS
           (\$el.closest('{$scrollTo}') || document.querySelector('{$scrollTo}')).scrollIntoView()
        JS
        : '';
@endphp

<div>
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
                    <button
                        type="button"
                        wire:click="previousPage('{{ $paginator->getPageName() }}')"
                        x-on:click="{{ $scrollIntoViewJsSnippet }}"
                        wire:loading.attr="disabled"
                        dusk="previousPage{{ $paginator->getPageName() == 'page' ? '' : '.' . $paginator->getPageName() }}"
                        aria-label="Anterior"
                        class="{{ Presets::get('pagination.btn') }}"
                    >
                        <x-ui.icon name="action.prev" size="sm" />
                        <span class="hidden sm:inline">Anterior</span>
                    </button>
                @endif

                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span class="{{ Presets::get('pagination.dots') }}" aria-hidden="true">{{ $element }}</span>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            <span wire:key="paginator-{{ $paginator->getPageName() }}-page{{ $page }}">
                                @if ($page == $paginator->currentPage())
                                    <span aria-current="page" class="{{ Presets::get('pagination.active') }}">{{ $page }}</span>
                                @else
                                    <button
                                        type="button"
                                        wire:click="gotoPage({{ $page }}, '{{ $paginator->getPageName() }}')"
                                        x-on:click="{{ $scrollIntoViewJsSnippet }}"
                                        wire:loading.attr="disabled"
                                        class="{{ Presets::get('pagination.btn') }}"
                                        aria-label="Ir a página {{ $page }}"
                                    >
                                        {{ $page }}
                                    </button>
                                @endif
                            </span>
                        @endforeach
                    @endif
                @endforeach

                @if ($paginator->hasMorePages())
                    <button
                        type="button"
                        wire:click="nextPage('{{ $paginator->getPageName() }}')"
                        x-on:click="{{ $scrollIntoViewJsSnippet }}"
                        wire:loading.attr="disabled"
                        dusk="nextPage{{ $paginator->getPageName() == 'page' ? '' : '.' . $paginator->getPageName() }}"
                        aria-label="Siguiente"
                        class="{{ Presets::get('pagination.btn') }}"
                    >
                        <span class="hidden sm:inline">Siguiente</span>
                        <x-ui.icon name="action.next" size="sm" />
                    </button>
                @else
                    <span aria-disabled="true" aria-label="Siguiente" class="{{ Presets::get('pagination.disabled') }}">
                        <span class="hidden sm:inline">Siguiente</span>
                        <x-ui.icon name="action.next" size="sm" />
                    </span>
                @endif
            </div>
        </nav>
    @endif
</div>

