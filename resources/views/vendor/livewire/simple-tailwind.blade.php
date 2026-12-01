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
                Página <strong class="font-semibold text-slate-100 num">{{ $paginator->currentPage() }}</strong>
            </p>

            <div class="{{ Presets::get('pagination.list') }}">
                @if ($paginator->onFirstPage())
                    <span aria-disabled="true" aria-label="Anterior" class="{{ Presets::get('pagination.disabled') }}">
                        <x-ui.icon name="action.prev" size="sm" />
                        <span>Anterior</span>
                    </span>
                @else
                    <button
                        type="button"
                        wire:click="previousPage('{{ $paginator->getPageName() }}')"
                        x-on:click="{{ $scrollIntoViewJsSnippet }}"
                        wire:loading.attr="disabled"
                        aria-label="Anterior"
                        class="{{ Presets::get('pagination.btn') }}"
                    >
                        <x-ui.icon name="action.prev" size="sm" />
                        <span>Anterior</span>
                    </button>
                @endif

                @if ($paginator->hasMorePages())
                    <button
                        type="button"
                        wire:click="nextPage('{{ $paginator->getPageName() }}')"
                        x-on:click="{{ $scrollIntoViewJsSnippet }}"
                        wire:loading.attr="disabled"
                        aria-label="Siguiente"
                        class="{{ Presets::get('pagination.btn') }}"
                    >
                        <span>Siguiente</span>
                        <x-ui.icon name="action.next" size="sm" />
                    </button>
                @else
                    <span aria-disabled="true" aria-label="Siguiente" class="{{ Presets::get('pagination.disabled') }}">
                        <span>Siguiente</span>
                        <x-ui.icon name="action.next" size="sm" />
                    </span>
                @endif
            </div>
        </nav>
    @endif
</div>

