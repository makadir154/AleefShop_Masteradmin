@forelse($items as $item)
<tr class="border-t border-gray-100">
    <td class="p-3 font-mono font-bold">{{ $items->firstItem() + $loop->index }}</td>
    <td class="p-3 font-medium">{{ $item->name }}</td>
    <td class="p-3 text-gray-600">{{ $item->slug ?: '—' }}</td>
    <td class="p-3">
        <span class="inline-flex px-2 py-1 text-xs rounded {{ in_array($item->status, [1, '1', 'active'], true) ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' }}">
            {{ in_array($item->status, [1, '1', 'active'], true) ? 'Active' : 'Inactive' }}
        </span>
    </td>
</tr>
@empty
<tr><td colspan="4" class="p-6 text-center text-gray-500">No categories found.</td></tr>
@endforelse
