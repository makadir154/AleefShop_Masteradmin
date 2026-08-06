@if ($items->lastPage() > 1)
    @php
        $current = $items->currentPage();
        $last = $items->lastPage();
        $delta = 2; // how many pages to show around current

        $start = max(2, $current - $delta);
        $end   = min($last - 1, $current + $delta);
    @endphp

    <div class="flex items-center justify-between gap-3">
        <div class="text-sm text-gray-500">
            Showing {{ $items->firstItem() ?? 0 }} - {{ $items->lastItem() ?? 0 }} of {{ $items->total() }}
        </div>
        <div class="flex flex-wrap items-center gap-2">
            {{-- Prev --}}
            <button
                class="h-10 px-3 border-2 border-gray-200 hover:bg-gray-50 disabled:opacity-50"
                data-page="{{ max(1, $current - 1) }}"
                @disabled($items->onFirstPage())
            >Prev</button>
            {{-- Page 1 --}}
            <button
                class="h-10 px-3 border-2 {{ $current == 1 ? 'border-gray-900 bg-green-900 text-white' : 'border-gray-200 hover:bg-gray-50' }}"
                @if($current != 1) data-page="1" @else disabled @endif
            >1</button>

            {{-- Left dots --}}
            @if ($start > 2)
                <span class="h-10 px-2 flex items-center text-gray-400 select-none">…</span>
            @endif

            {{-- Middle pages --}}
            @for ($p = $start; $p <= $end; $p++)
                @if ($p === $current)
                    <button class="h-10 px-3 border-2 border-gray-900 bg-green-900 text-white" disabled>{{ $p }}</button>
                @else
                    <button class="h-10 px-3 border-2 border-gray-200 hover:bg-gray-50" data-page="{{ $p }}">{{ $p }}</button>
                @endif
            @endfor

            {{-- Right dots --}}
            @if ($end < $last - 1)
                <span class="h-10 px-2 flex items-center text-gray-400 select-none">…</span>
            @endif

            {{-- Last page --}}
            @if ($last > 1)
                <button
                    class="h-10 px-3 border-2 {{ $current == $last ? 'border-gray-900 bg-green-900 text-white' : 'border-gray-200 hover:bg-gray-50' }}"
                    @if($current != $last) data-page="{{ $last }}" @else disabled @endif
                >{{ $last }}</button>
            @endif

            {{-- Next --}}
            <button
                class="h-10 px-3 border-2 border-gray-200 hover:bg-gray-50 disabled:opacity-50"
                data-page="{{ min($last, $current + 1) }}"
                @disabled(!$items->hasMorePages())
            >Next</button>
        </div>
    </div>
@endif
