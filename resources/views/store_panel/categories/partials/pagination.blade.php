@if ($items->lastPage() > 1)
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="text-sm text-gray-500">
            Showing {{ $items->firstItem() ?? 0 }} - {{ $items->lastItem() ?? 0 }} of {{ $items->total() }}
        </div>

        <div class="flex flex-wrap gap-2">
            {{-- Prev --}}
            <button
                type="button"
                class="h-10 px-3 border-2 border-gray-200 hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed"
                data-page="{{ max(1, $items->currentPage() - 1) }}"
                @disabled($items->onFirstPage())
            >
                Prev
            </button>

            {{-- Pages --}}
            @for ($p = 1; $p <= $items->lastPage(); $p++)
                @if ($p === $items->currentPage())
                    <button
                        type="button"
                        class="h-10 px-3 border-2 border-gray-900 bg-green-900 text-white"
                        disabled
                    >
                        {{ $p }}
                    </button>
                @else
                    <button
                        type="button"
                        class="h-10 px-3 border-2 border-gray-200 hover:bg-gray-50"
                        data-page="{{ $p }}"
                    >
                        {{ $p }}
                    </button>
                @endif
            @endfor

            {{-- Next --}}
            <button
                type="button"
                class="h-10 px-3 border-2 border-gray-200 hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed"
                data-page="{{ min($items->lastPage(), $items->currentPage() + 1) }}"
                @disabled(! $items->hasMorePages())
            >
                Next
            </button>
        </div>
    </div>
@endif