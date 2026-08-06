@if ($items->lastPage() > 1)
    <div class="flex items-center gap-2">
        {{-- Prev --}}
        <a href="#"
           data-page="{{ max(1, $items->currentPage() - 1) }}"
           class="px-3 h-9 inline-flex items-center border-1 border-gray-200 hover:bg-gray-50">
            Prev
        </a>

        {{-- Pages (compact) --}}
        @php
            $start = max(1, $items->currentPage() - 2);
            $end   = min($items->lastPage(), $items->currentPage() + 2);
        @endphp

        @if($start > 1)
            <a href="#" data-page="1"
               class="px-3 h-9 inline-flex items-center border-1 border-gray-200 hover:bg-gray-50">1</a>
            @if($start > 2)
                <span class="px-2 text-gray-500">…</span>
            @endif
        @endif

        @for($p=$start; $p<=$end; $p++)
            <a href="#"
               data-page="{{ $p }}"
               class="px-3 h-9 inline-flex items-center border-1 {{ $p==$items->currentPage() ? 'border-gray-900 bg-green-900 text-white' : 'border-gray-200 hover:bg-gray-50' }}">
                {{ $p }}
            </a>
        @endfor

        @if($end < $items->lastPage())
            @if($end < $items->lastPage() - 1)
                <span class="px-2 text-gray-500">…</span>
            @endif
            <a href="#"
               data-page="{{ $items->lastPage() }}"
               class="px-3 h-9 inline-flex items-center border-1 border-gray-200 hover:bg-gray-50">
                {{ $items->lastPage() }}
            </a>
        @endif

        {{-- Next --}}
        <a href="#"
           data-page="{{ min($items->lastPage(), $items->currentPage() + 1) }}"
           class="px-3 h-9 inline-flex items-center border-1 border-gray-200 hover:bg-gray-50">
            Next
        </a>
    </div>
@endif
