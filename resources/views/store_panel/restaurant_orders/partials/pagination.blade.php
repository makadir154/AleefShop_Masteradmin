@if ($items->lastPage() > 1)
    @php
        $current = $items->currentPage();
        $last = $items->lastPage();
        $delta = 2;
        $start = max(2, $current - $delta);
        $end = min($last - 1, $current + $delta);
    @endphp

    <div class="flex items-center justify-between gap-3">
        <div class="text-sm text-gray-500">
            Showing {{ $items->firstItem() ?? 0 }} - {{ $items->lastItem() ?? 0 }} of {{ $items->total() }}
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button class="h-10 px-3 border-2 border-gray-200 hover:bg-gray-50 disabled:opacity-50"
                data-page="{{ max(1, $current - 1) }}" @disabled($items->onFirstPage())>
                Prev
            </button>

            <button
                class="h-10 px-3 border-2 {{ $current == 1 ? 'border-gray-900 bg-green-900 text-white' : 'border-gray-200 hover:bg-gray-50' }}"
                @if ($current != 1) data-page="1" @else disabled @endif>
                1
            </button>

            @if ($start > 2)
                <span class="h-10 px-2 flex items-center text-gray-400">…</span>
            @endif

            @for ($p = $start; $p <= $end; $p++)
                <button
                    class="h-10 px-3 border-2 {{ $p == $current ? 'border-gray-900 bg-green-900 text-white' : 'border-gray-200 hover:bg-gray-50' }}"
                    @if ($p != $current) data-page="{{ $p }}" @else disabled @endif>
                    {{ $p }}
                </button>
            @endfor

            @if ($end < $last - 1)
                <span class="h-10 px-2 flex items-center text-gray-400">…</span>
            @endif

            @if ($last > 1)
                <button
                    class="h-10 px-3 border-2 {{ $current == $last ? 'border-gray-900 bg-green-900 text-white' : 'border-gray-200 hover:bg-gray-50' }}"
                    @if ($current != $last) data-page="{{ $last }}" @else disabled @endif>
                    {{ $last }}
                </button>
            @endif

            <button class="h-10 px-3 border-2 border-gray-200 hover:bg-gray-50 disabled:opacity-50"
                data-page="{{ min($last, $current + 1) }}" @disabled(!$items->hasMorePages())>
                Next
            </button>
        </div>
    </div>
@endif
