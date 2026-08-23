@forelse($items as $u)
    <tr>
        <td class="px-4">{{ $items->firstItem() + $loop->index }}</td>
        <td class="px-4 py-3">
            <div class="font-semibold text-gray-900">{{ $u->unit }} @if((int)($u->store_id ?? 0) === 0)<span class="ml-2 text-[10px] font-black uppercase text-gray-400">Shared</span>@endif</div>
        </td>

        <td class="px-4 py-3 text-right">
            <div class="inline-flex gap-2">
                @if((int)($u->store_id ?? 0) === 0)
                    <span class="inline-flex h-10 items-center px-3 text-xs font-bold text-gray-400">Read only</span>
                @else
                    <button type="button" class="h-10 px-3 border-2 border-gray-200 hover:bg-gray-50" data-edit
                        data-id="{{ $u->id }}" data-unit="{{ $u->unit }}" aria-label="Edit {{ $u->unit }}">
                        Edit
                    </button>
                    <button type="button" class="h-10 px-3 border-2 border-red-200 text-red-700 hover:bg-red-50" data-delete
                        data-id="{{ $u->id }}" data-unit="{{ $u->unit }}" aria-label="Delete {{ $u->unit }}">
                        Delete
                    </button>
                @endif
            </div>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="3" class="px-4 py-8 text-center text-gray-500">
            No units found.
        </td>
    </tr>
@endforelse
