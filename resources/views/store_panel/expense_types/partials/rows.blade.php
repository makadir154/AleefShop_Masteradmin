@forelse($items as $r)
    <tr class="hover:bg-gray-50">
        <td class="px-4 py-3 font-medium">{{ $loop->iteration }}</td>
        <td class="px-4 py-3 font-medium">{{ $r->name }}</td>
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
                <button class="p-2 hover:bg-gray-100 rounded" data-edit data-id="{{ $r->id }}"
                    data-name="{{ e($r->name) }}" data-status="{{ $r->status }}">✎</button>
                <button class="p-2 text-red-600 hover:bg-red-50 rounded" data-delete data-id="{{ $r->id }}"
                    data-name="{{ e($r->name) }}">🗑</button>
            </div>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="3" class="px-4 py-6 text-center text-gray-500">No expense types found.</td>
    </tr>
@endforelse
