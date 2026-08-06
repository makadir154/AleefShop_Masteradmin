@forelse($items as $u)
    <tr>
        <td class="px-4">{{ $loop->iteration }}</td>
        <td class="px-4 py-3">
            <div class="font-semibold text-gray-900">{{ $u->unit }}</div>
        </td>

        <td class="px-4 py-3 text-right">
            <div class="inline-flex gap-2">
                <button type="button" class="h-10 px-3 border-2 border-gray-200 hover:bg-gray-50" data-edit
                    data-id="{{ $u->id }}" data-unit="{{ $u->unit }}">
                    Edit
                </button>

                <button type="button" class="h-10 px-3 border-2 border-red-200 text-red-700 hover:bg-red-50" data-delete
                    data-id="{{ $u->id }}" data-unit="{{ $u->unit }}">
                    Delete
                </button>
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
