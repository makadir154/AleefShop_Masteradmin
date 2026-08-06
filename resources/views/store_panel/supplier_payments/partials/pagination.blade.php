@if ($items->hasPages())
    <div class="flex items-center gap-1">
        {{-- Prev --}}
        <button
            class="h-9 px-3 border-1 border-gray-200 hover:bg-gray-50 {{ $items->onFirstPage() ? 'opacity-50 cursor-not-allowed' : '' }}"
            @if (!$items->onFirstPage()) data-page="{{ $items->currentPage() - 1 }}" @endif>
            Prev
        </button>

        {{-- Pages --}}
        @foreach ($items->getUrlRange(max(1, $items->currentPage() - 2), min($items->lastPage(), $items->currentPage() + 2)) as $page => $url)
            <button data-page="{{ $page }}"
                class="h-9 px-3 border-1 {{ $page == $items->currentPage() ? 'border-gray-900 bg-green-900 text-white' : 'border-gray-200 hover:bg-gray-50' }}">
                {{ $page }}
            </button>
        @endforeach

        {{-- Next --}}
        <button
            class="h-9 px-3 border-1 border-gray-200 hover:bg-gray-50 {{ $items->hasMorePages() ? '' : 'opacity-50 cursor-not-allowed' }}"
            @if ($items->hasMorePages()) data-page="{{ $items->currentPage() + 1 }}" @endif>
            Next
        </button>
    </div>
@endif
