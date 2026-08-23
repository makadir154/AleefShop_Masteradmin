@forelse($items as $attribute)
    <tr class="hover:bg-gray-50">
        <td class="px-4 py-3">{{ $items->firstItem() + $loop->index }}</td>
        <td class="px-4 py-3">
            <div class="font-semibold text-gray-900">
                {{ $attribute->name ?: '-' }}
            </div>
        </td>

        <td class="px-4 py-3 text-gray-700">
            {{ optional($attribute->created_at)->format('Y-m-d H:i') ?? '-' }}
        </td>

        <td class="px-4 py-3 text-right">
            <div class="flex justify-end gap-2">
                <button type="button" class="px-3 h-9 inline-flex items-center border-2 border-gray-200 hover:bg-gray-50"
                    data-edit data-id="{{ $attribute->id }}" data-name="{{ e($attribute->name) }}">
                    ✎ Edit
                </button>

                <button type="button"
                    class="px-3 h-9 inline-flex items-center border-2 border-red-200 text-red-700 hover:bg-red-50"
                    data-delete data-id="{{ $attribute->id }}" data-name="{{ e($attribute->name) }}">
                    🗑 Delete
                </button>
            </div>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="4" class="px-4 py-8 text-center text-gray-500">
            No attributes found.
        </td>
    </tr>
@endforelse
