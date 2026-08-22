@forelse($items as $i => $item)
    @php
        $sl = ($items->currentPage() - 1) * $items->perPage() + ($i + 1);
    @endphp

    <tr class="hover:bg-gray-50">
        <td class="px-4 py-3 font-mono font-bold">{{ $sl }}</td>

        <td class="px-4 py-3 font-bold text-gray-900">{{ $item->name }} @if((int)$item->store_id === 0)<span class="ml-2 text-[10px] font-black uppercase text-gray-400">Shared</span>@endif</td>

        <td class="px-4 py-3 font-mono text-xs text-gray-500">{{ $item->slug }}</td>

        <td class="px-4 py-3 text-gray-600">
            {{ \Illuminate\Support\Str::limit($item->description, 70) ?: '-' }}
        </td>

        <td class="px-4 py-3">
            @if($item->status === 'active')
                <span class="px-2.5 py-0.5 text-xs font-bold bg-green-100 text-green-800">Active</span>
            @else
                <span class="px-2.5 py-0.5 text-xs font-bold bg-red-100 text-red-800">Inactive</span>
            @endif
        </td>

        <td class="px-4 py-3">
            <div class="flex justify-end gap-2">
                @if((int)$item->store_id === 0)
                    <span class="text-xs font-bold text-gray-400">Read only</span>
                @else
                <button class="p-2 hover:bg-gray-100 rounded border border-gray-200"
                    data-edit
                    data-item='@json($item)'
                    title="Edit">
                    Edit
                </button>

                <button class="p-2 text-red-700 hover:bg-red-50 rounded border border-red-200"
                    data-delete
                    data-id="{{ $item->id }}"
                    data-name="{{ e($item->name) }}"
                    title="Delete">
                    Delete
                </button>
                @endif
            </div>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="6" class="px-4 py-10 text-center text-gray-500">
            No generics found.
        </td>
    </tr>
@endforelse