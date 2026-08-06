@forelse($items as $item)
    <tr class="hover:bg-gray-50">
        <td class="p-3">
            {{ $items->firstItem() + $loop->index }}
        </td>

        <td class="p-3">
            <div class="font-semibold">
                {{ $item->name ?? 'N/A' }}
            </div>
        </td>

        <td class="p-3 text-right">
            {{ number_format((float) $item->price, 2) }}
        </td>

        <td class="p-3 text-center">
            <span
                class="px-2 py-1 text-xs {{ $item->status ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">
                {{ $item->status ? 'Active' : 'Inactive' }}
            </span>
        </td>

        <td class="p-3 text-right">
            <div class="inline-flex gap-2">
                <button type="button" class="p-2 border rounded" data-edit data-id="{{ $item->id }}"
                    data-name="{{ e($item->name) }}" data-price="{{ $item->price }}"
                    data-status="{{ $item->status ? 1 : 0 }}">
                    ✎
                </button>

                <button type="button" class="p-2 border border-red-200 text-red-600 rounded" data-delete
                    data-id="{{ $item->id }}">
                    🗑
                </button>
            </div>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="5" class="p-6 text-center text-gray-500">
            No add-on found.
        </td>
    </tr>
@endforelse
