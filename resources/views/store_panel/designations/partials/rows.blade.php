@forelse($items as $r)
    <tr class="hover:bg-gray-50">
        <td class="px-4 py-3 font-mono font-bold">{{ $items->firstItem() + $loop->index }}</td>
        <td class="px-4 py-3 font-medium">{{ $r->name }} @if((int)($r->store_id ?? 0) === 0)<span class="ml-2 text-[10px] font-black uppercase text-gray-400">Shared</span>@endif</td>
        <td class="px-4 py-3">
            @if ($r->status === 'active')
                <span
                    class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-green-600 text-white">Active</span>
            @else
                <span
                    class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-gray-200 text-gray-600">Inactive</span>
            @endif
        </td>
        <td class="px-4 py-3 text-right">
            <div class="flex justify-end gap-2">
                @if((int)($r->store_id ?? 0) === 0)
                    <span class="text-xs font-bold text-gray-400">Read only</span>
                @else
                    <button class="p-2 hover:bg-gray-100 rounded" data-edit data-id="{{ $r->id }}"
                        data-name="{{ e($r->name) }}" data-status="{{ $r->status }}" aria-label="Edit {{ $r->name }}">Edit</button>
                    <button class="p-2 text-red-600 hover:bg-red-50 rounded" data-delete data-id="{{ $r->id }}"
                        data-name="{{ e($r->name) }}" aria-label="Delete {{ $r->name }}">Delete</button>
                @endif
            </div>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="4" class="px-4 py-6 text-center text-gray-500">No roles found.</td>
    </tr>
@endforelse
