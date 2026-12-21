@use('App\Support\Icons')
@if ($paginator->hasPages())
<nav class="pagination" aria-label="Pagination">
    @if ($paginator->onFirstPage())
        <span class="btn btn--ghost btn--sm is-disabled" aria-disabled="true">Précédent</span>
    @else
        <a class="btn btn--ghost btn--sm" href="{{ $paginator->previousPageUrl() }}" rel="prev">Précédent</a>
    @endif
    <span>Page {{ $paginator->currentPage() }} sur {{ $paginator->lastPage() }}</span>
    @if ($paginator->hasMorePages())
        <a class="btn btn--ghost btn--sm" href="{{ $paginator->nextPageUrl() }}" rel="next">Suivant {{ Icons::svg('arrow', 16) }}</a>
    @else
        <span class="btn btn--ghost btn--sm is-disabled" aria-disabled="true">Suivant</span>
    @endif
</nav>
@endif
