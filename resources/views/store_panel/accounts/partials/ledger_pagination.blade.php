@if ($items->lastPage() > 1)
    <div class="flex flex-wrap gap-2 justify-end">
        {{-- Prev --}}
        @if ($items->currentPage() > 1)
            <a href="javascript:void(0)" data-page="{{ $items->currentPage() - 1 }}"
                class="h-9 px-3 inline-flex items-center border-2 border-gray-200 hover:bg-gray-50">
                ← Prev
            </a>
        @endif

        {{-- Pages --}}
        @foreach ($items->getUrlRange(1, $items->lastPage()) as $page => $url)
            <a href="javascript:void(0)" data-page="{{ $page }}"
                class="h-9 px-3 inline-flex items-center border-2 border-gray-200 hover:bg-gray-50
                      {{ $page == $items->currentPage() ? 'bg-green-900 text-white border-gray-900' : '' }}">
                {{ $page }}
            </a>
        @endforeach

        {{-- Next --}}
        @if ($items->currentPage() < $items->lastPage())
            <a href="javascript:void(0)" data-page="{{ $items->currentPage() + 1 }}"
                class="h-9 px-3 inline-flex items-center border-2 border-gray-200 hover:bg-gray-50">
                Next →
            </a>
        @endif
    </div>
@endif
