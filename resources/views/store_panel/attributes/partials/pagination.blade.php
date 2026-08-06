@if ($items->hasPages())
    <div class="flex flex-wrap items-center gap-2">
        @if ($items->onFirstPage())
            <span class="px-3 h-9 inline-flex items-center border-2 border-gray-200 text-gray-400">
                Prev
            </span>
        @else
            <a href="#" data-page="{{ $items->currentPage() - 1 }}"
                class="px-3 h-9 inline-flex items-center border-2 border-gray-200 hover:bg-gray-50">
                Prev
            </a>
        @endif

        @foreach ($items->getUrlRange(1, $items->lastPage()) as $page => $url)
            @if ($page == $items->currentPage())
                <span class="px-3 h-9 inline-flex items-center border-2 border-green-900 bg-green-900 text-white">
                    {{ $page }}
                </span>
            @else
                <a href="#" data-page="{{ $page }}"
                    class="px-3 h-9 inline-flex items-center border-2 border-gray-200 hover:bg-gray-50">
                    {{ $page }}
                </a>
            @endif
        @endforeach

        @if ($items->hasMorePages())
            <a href="#" data-page="{{ $items->currentPage() + 1 }}"
                class="px-3 h-9 inline-flex items-center border-2 border-gray-200 hover:bg-gray-50">
                Next
            </a>
        @else
            <span class="px-3 h-9 inline-flex items-center border-2 border-gray-200 text-gray-400">
                Next
            </span>
        @endif
    </div>
@endif