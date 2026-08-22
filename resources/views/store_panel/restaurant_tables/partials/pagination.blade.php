@if ($items->hasPages())
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="text-sm text-gray-500">Showing {{ $items->firstItem() }} to {{ $items->lastItem() }} of {{ $items->total() }}</div>
        <div class="flex flex-wrap gap-2">
            @if (!$items->onFirstPage())
                <a href="#" data-page="{{ $items->currentPage() - 1 }}" class="px-3 h-10 inline-flex items-center border-2 border-gray-200 rounded-xl">Prev</a>
            @endif
            @foreach ($items->getUrlRange(1, $items->lastPage()) as $page => $url)
                <a href="#" data-page="{{ $page }}" class="px-4 h-10 inline-flex items-center border-2 rounded-xl {{ $page == $items->currentPage() ? 'bg-[#107980] text-white border-[#107980]' : 'border-gray-200' }}">{{ $page }}</a>
            @endforeach
            @if ($items->hasMorePages())
                <a href="#" data-page="{{ $items->currentPage() + 1 }}" class="px-3 h-10 inline-flex items-center border-2 border-gray-200 rounded-xl">Next</a>
            @endif
        </div>
    </div>
@endif
