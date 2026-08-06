@if ($items->hasPages())
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="text-sm text-gray-500">
            Showing
            <span class="font-semibold text-gray-800">{{ $items->firstItem() }}</span>
            to
            <span class="font-semibold text-gray-800">{{ $items->lastItem() }}</span>
            of
            <span class="font-semibold text-gray-800">{{ $items->total() }}</span>
            results
        </div>

        <div class="flex items-center gap-1 flex-wrap justify-end">
            @if ($items->onFirstPage())
                <span class="h-9 px-3 inline-flex items-center justify-center border border-gray-200 text-gray-400 bg-gray-50 cursor-not-allowed">
                    Prev
                </span>
            @else
                <a href="#" data-page="{{ $items->currentPage() - 1 }}"
                    class="h-9 px-3 inline-flex items-center justify-center border border-gray-200 hover:bg-gray-50">
                    Prev
                </a>
            @endif

            @php
                $start = max(1, $items->currentPage() - 2);
                $end = min($items->lastPage(), $items->currentPage() + 2);
            @endphp

            @if ($start > 1)
                <a href="#" data-page="1"
                    class="h-9 min-w-9 px-3 inline-flex items-center justify-center border border-gray-200 hover:bg-gray-50">
                    1
                </a>

                @if ($start > 2)
                    <span class="h-9 px-2 inline-flex items-center justify-center text-gray-400">
                        ...
                    </span>
                @endif
            @endif

            @for ($page = $start; $page <= $end; $page++)
                @if ($page == $items->currentPage())
                    <span class="h-9 min-w-9 px-3 inline-flex items-center justify-center border border-green-900 bg-green-900 text-white font-semibold">
                        {{ $page }}
                    </span>
                @else
                    <a href="#" data-page="{{ $page }}"
                        class="h-9 min-w-9 px-3 inline-flex items-center justify-center border border-gray-200 hover:bg-gray-50">
                        {{ $page }}
                    </a>
                @endif
            @endfor

            @if ($end < $items->lastPage())
                @if ($end < $items->lastPage() - 1)
                    <span class="h-9 px-2 inline-flex items-center justify-center text-gray-400">
                        ...
                    </span>
                @endif

                <a href="#" data-page="{{ $items->lastPage() }}"
                    class="h-9 min-w-9 px-3 inline-flex items-center justify-center border border-gray-200 hover:bg-gray-50">
                    {{ $items->lastPage() }}
                </a>
            @endif

            @if ($items->hasMorePages())
                <a href="#" data-page="{{ $items->currentPage() + 1 }}"
                    class="h-9 px-3 inline-flex items-center justify-center border border-gray-200 hover:bg-gray-50">
                    Next
                </a>
            @else
                <span class="h-9 px-3 inline-flex items-center justify-center border border-gray-200 text-gray-400 bg-gray-50 cursor-not-allowed">
                    Next
                </span>
            @endif
        </div>
    </div>
@endif
