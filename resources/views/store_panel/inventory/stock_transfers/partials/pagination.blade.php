@if ($items->lastPage() > 1)
<div class="flex gap-2 flex-wrap justify-end">
    <button class="h-10 px-3 border-2 border-gray-200 hover:bg-gray-50 disabled:opacity-50"
        data-page="{{ max(1, $items->currentPage() - 1) }}" @if ($items->onFirstPage()) disabled @endif>Prev</button>

    @php
        $start = max(1, $items->currentPage() - 2);
        $end = min($items->lastPage(), $items->currentPage() + 2);
    @endphp

    @if ($start > 1)
        <button class="h-10 px-3 border-2 border-gray-200 hover:bg-gray-50" data-page="1">1</button>
        @if ($start > 2)<span class="h-10 px-2 inline-flex items-center text-gray-500">...</span>@endif
    @endif

    @for ($p = $start; $p <= $end; $p++)
        @if ($p === $items->currentPage())
            <button class="h-10 px-3 border-2 border-gray-900 bg-green-900 text-white" disabled>{{ $p }}</button>
        @else
            <button class="h-10 px-3 border-2 border-gray-200 hover:bg-gray-50" data-page="{{ $p }}">{{ $p }}</button>
        @endif
    @endfor

    @if ($end < $items->lastPage())
        @if ($end < $items->lastPage() - 1)<span class="h-10 px-2 inline-flex items-center text-gray-500">...</span>@endif
        <button class="h-10 px-3 border-2 border-gray-200 hover:bg-gray-50" data-page="{{ $items->lastPage() }}">{{ $items->lastPage() }}</button>
    @endif

    <button class="h-10 px-3 border-2 border-gray-200 hover:bg-gray-50 disabled:opacity-50"
        data-page="{{ min($items->lastPage(), $items->currentPage() + 1) }}" @if (!$items->hasMorePages()) disabled @endif>Next</button>
</div>
@endif
