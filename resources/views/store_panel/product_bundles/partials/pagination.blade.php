@if ($items->hasPages())
    <div class="inline-flex items-center gap-1">
        @if ($items->onFirstPage())
            <span class="px-3 h-9 inline-flex items-center border-2 border-gray-100 text-gray-400">Prev</span>
        @else
            <a href="#" data-page="{{ $items->currentPage() - 1 }}" class="px-3 h-9 inline-flex items-center border-2 border-gray-200 hover:bg-gray-50">Prev</a>
        @endif

        <span class="px-3 h-9 inline-flex items-center border-2 border-gray-200 bg-gray-50">
            {{ $items->currentPage() }} / {{ $items->lastPage() }}
        </span>

        @if ($items->hasMorePages())
            <a href="#" data-page="{{ $items->currentPage() + 1 }}" class="px-3 h-9 inline-flex items-center border-2 border-gray-200 hover:bg-gray-50">Next</a>
        @else
            <span class="px-3 h-9 inline-flex items-center border-2 border-gray-100 text-gray-400">Next</span>
        @endif
    </div>
@endif
