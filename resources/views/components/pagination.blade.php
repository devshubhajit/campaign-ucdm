@props(['paginator'])

@php
    $from = $paginator->firstItem() ?? 0;
    $to = $paginator->lastItem() ?? 0;
    $total = $paginator->total();
    $perPage = $paginator->perPage();
    $current = $paginator->currentPage();
    $last = max(1, (int) $paginator->lastPage());

    $onEachSide = 2;
    $pages = [];

    if ($last <= ($onEachSide * 2) + 5) {
        $pages = range(1, $last);
    } else {
        $pages[] = 1;

        $windowStart = max(2, $current - $onEachSide);
        $windowEnd = min($last - 1, $current + $onEachSide);

        if ($windowStart > 2) {
            $pages[] = '...';
        }

        for ($page = $windowStart; $page <= $windowEnd; $page++) {
            $pages[] = $page;
        }

        if ($windowEnd < $last - 1) {
            $pages[] = '...';
        }

        $pages[] = $last;
    }
@endphp

<div class="pagination">
    <p class="pagination__info">
        Showing {{ $from }}–{{ $to }} of {{ number_format($total) }}
        @if ($perPage)
            · {{ $perPage }} per page
        @endif
    </p>

    <div class="pagination__controls" aria-label="Pagination">
        @if ($paginator->onFirstPage())
            <button type="button" class="btn btn-sm btn-secondary pagination__nav" disabled>Previous</button>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" class="btn btn-sm btn-secondary pagination__nav">Previous</a>
        @endif

        <div class="pagination__pages">
            @foreach ($pages as $page)
                @if ($page === '...')
                    <span class="pagination__ellipsis" aria-hidden="true">…</span>
                @elseif ((int) $page === $current)
                    <span class="pagination__num is-active" aria-current="page">{{ $page }}</span>
                @else
                    <a href="{{ $paginator->url((int) $page) }}" class="pagination__num">{{ $page }}</a>
                @endif
            @endforeach
        </div>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" class="btn btn-sm btn-secondary pagination__nav">Next</a>
        @else
            <button type="button" class="btn btn-sm btn-secondary pagination__nav" disabled>Next</button>
        @endif
    </div>
</div>
