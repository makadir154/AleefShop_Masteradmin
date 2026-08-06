@if ($items->lastPage() > 1)
    <div class="inline-flex items-center gap-1">

        {{-- Prev --}}
        @php $prev = $items->currentPage() - 1; @endphp
        <a href="#"
            class="h-9 px-3 border-2 border-gray-200 hover:bg-gray-50 flex items-center {{ $items->onFirstPage() ? 'opacity-50 pointer-events-none' : '' }}"
            data-page="{{ $prev }}">
            Prev
        </a>

        {{-- Pages (compact) --}}
        @php
            $cur = $items->currentPage();
            $last = $items->lastPage();

            $start = max(1, $cur - 2);
            $end = min($last, $cur + 2);
        @endphp

        @if ($start > 1)
            <a href="#" class="h-9 px-3 border-2 border-gray-200 hover:bg-gray-50 flex items-center"
                data-page="1">1</a>
            @if ($start > 2)
                <span class="h-9 px-2 flex items-center text-gray-500">…</span>
            @endif
        @endif

        @for ($p = $start; $p <= $end; $p++)
            <a href="#"
                class="h-9 px-3 border-2 flex items-center
                      {{ $p == $cur ? 'border-gray-900 bg-green-900 text-white' : 'border-gray-200 hover:bg-gray-50' }}"
                data-page="{{ $p }}">
                {{ $p }}
            </a>
        @endfor

        @if ($end < $last)
            @if ($end < $last - 1)
                <span class="h-9 px-2 flex items-center text-gray-500">…</span>
            @endif
            <a href="#" class="h-9 px-3 border-2 border-gray-200 hover:bg-gray-50 flex items-center"
                data-page="{{ $last }}">{{ $last }}</a>
        @endif

        {{-- Next --}}
        @php $next = $items->currentPage() + 1; @endphp
        <a href="#"
            class="h-9 px-3 border-2 border-gray-200 hover:bg-gray-50 flex items-center {{ $items->hasMorePages() ? '' : 'opacity-50 pointer-events-none' }}"
            data-page="{{ $next }}">
            Next
        </a>

    </div>
@endif
