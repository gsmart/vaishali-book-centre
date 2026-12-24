{{-- $items: a cursor paginator. public/js/site.js follows this link as the visitor scrolls. --}}
@if ($items->hasMorePages())
    <div class="vbc-load-more"><a class="vbc-packaging-view-button" href="{{ $items->nextPageUrl() }}" rel="nofollow" data-infinite-next>Load more</a></div>
@endif
