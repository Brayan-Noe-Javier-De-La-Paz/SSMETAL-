@if ($paginator->hasPages())
    <nav class="pagination">
        @if ($paginator->previousPageUrl())
            <a class="btn secondary" href="{{ $paginator->previousPageUrl() }}">← Anterior</a>
        @endif
        <span>
            Página {{ $paginator->currentPage() }} de {{ $paginator->lastPage() }} · {{ $paginator->total() }}
            registros</span>
        @if ($paginator->nextPageUrl())
            <a class="btn secondary" href="{{ $paginator->nextPageUrl() }}">Siguiente →</a>
        @endif
    </nav>
@endif
