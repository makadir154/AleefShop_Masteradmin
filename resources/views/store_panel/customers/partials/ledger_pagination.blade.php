@if ($items->lastPage() > 1)
    <div class="flex flex-wrap gap-2 justify-end">
        <button type="button"
            class="h-9 px-3 border-2 border-gray-200 hover:bg-gray-50 disabled:opacity-50"
            data-ledger-page="{{ max(1, $items->currentPage() - 1) }}"
            @disabled($items->onFirstPage())>
            Prev
        </button>

        @for ($p = 1; $p <= $items->lastPage(); $p++)
            @if ($p === $items->currentPage())
                <button type="button" class="h-9 px-3 border-2 border-gray-900 bg-green-900 text-white" disabled>
                    {{ $p }}
                </button>
            @else
                <button type="button"
                    class="h-9 px-3 border-2 border-gray-200 hover:bg-gray-50"
                    data-ledger-page="{{ $p }}">
                    {{ $p }}
                </button>
            @endif
        @endfor

        <button type="button"
            class="h-9 px-3 border-2 border-gray-200 hover:bg-gray-50 disabled:opacity-50"
            data-ledger-page="{{ min($items->lastPage(), $items->currentPage() + 1) }}"
            @disabled(! $items->hasMorePages())>
            Next
        </button>
    </div>
@endif
