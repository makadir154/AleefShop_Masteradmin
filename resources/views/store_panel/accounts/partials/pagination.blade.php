@if ($items->hasPages())
    <div class="flex flex-wrap gap-2">
        {{-- Prev --}}
        @if ($items->onFirstPage())
            <span class="h-9 px-3 inline-flex items-center border-2 border-gray-200 text-gray-400">Prev</span>
        @else
            <a data-page href="{{ $items->previousPageUrl() }}"
                class="h-9 px-3 inline-flex items-center border-2 border-gray-900 hover:bg-gray-50">Prev</a>
        @endif

        {{-- Pages --}}
        @foreach ($items->getUrlRange(1, $items->lastPage()) as $page => $url)
            @if ($page == $items->currentPage())
                <span
                    class="h-9 px-3 inline-flex items-center bg-green-900 text-white border-2 border-gray-900">{{ $page }}</span>
            @else
                <a data-page href="{{ $url }}"
                    class="h-9 px-3 inline-flex items-center border-2 border-gray-200 hover:border-gray-900 hover:bg-gray-50">{{ $page }}</a>
            @endif
        @endforeach

        {{-- Next --}}
        @if ($items->hasMorePages())
            <a data-page href="{{ $items->nextPageUrl() }}"
                class="h-9 px-3 inline-flex items-center border-2 border-gray-900 hover:bg-gray-50">Next</a>
        @else
            <span class="h-9 px-3 inline-flex items-center border-2 border-gray-200 text-gray-400">Next</span>
        @endif
    </div>
@endif
