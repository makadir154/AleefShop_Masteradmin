@if ($items->hasPages())
    <div class="flex flex-wrap gap-1">
        @if (!$items->onFirstPage())
            <a href="#" data-page="{{ $items->currentPage() - 1 }}" class="c-btn !h-8">Prev</a>
        @endif
        @foreach ($items->getUrlRange(max(1, $items->currentPage() - 2), min($items->lastPage(), $items->currentPage() + 2)) as $page => $url)
            <a href="#" data-page="{{ $page }}" class="c-btn !h-8 {{ $items->currentPage() == $page ? 'c-btn-p' : '' }}">{{ $page }}</a>
        @endforeach
        @if ($items->hasMorePages())
            <a href="#" data-page="{{ $items->currentPage() + 1 }}" class="c-btn !h-8">Next</a>
        @endif
    </div>
@endif
