@if ($paginator->hasPages())
<nav class="mkt-pagination" role="navigation" aria-label="Pagination">
  @if ($paginator->onFirstPage())
    <span class="disabled">← Précédent</span>
  @else
    <a href="{{ $paginator->previousPageUrl() }}" wire:click="previousPage" wire:loading.attr="disabled">← Précédent</a>
  @endif

  @foreach ($elements as $element)
    @if (is_string($element))
      <span class="disabled">{{ $element }}</span>
    @endif

    @if (is_array($element))
      @foreach ($element as $page => $url)
        @if ($page == $paginator->currentPage())
          <span class="on">{{ $page }}</span>
        @else
          <a href="{{ $url }}" wire:click="gotoPage({{ $page }})" wire:loading.attr="disabled">{{ $page }}</a>
        @endif
      @endforeach
    @endif
  @endforeach

  @if ($paginator->hasMorePages())
    <a href="{{ $paginator->nextPageUrl() }}" wire:click="nextPage" wire:loading.attr="disabled">Suivant →</a>
  @else
    <span class="disabled">Suivant →</span>
  @endif
</nav>
@endif
