@forelse($items as $item)
<tr class="border-b hover:bg-gray-50">
    <td class="p-3 font-mono font-bold">{{ $items->firstItem() + $loop->index }}</td>
    <td class="p-3">
        <div class="font-bold">{{ $item->display_name }}</div>
        <div class="text-xs text-gray-500">{{ $item->code ?: 'No code' }}</div>
    </td>
    <td class="p-3">
        <div>{{ $item->phone ?: '-' }}</div>
        <div class="text-xs text-gray-500">{{ $item->email ?: '-' }}</div>
    </td>
    <td class="p-3">
        <div>{{ $item->address ?: '-' }}</div>
        <div class="text-xs text-gray-500">{{ collect([$item->area, $item->city])->filter()->join(', ') ?: '-' }}</div>
    </td>
    <td class="p-3 text-right">
        <div class="font-mono font-bold">{{ number_format((float)$item->point_balance, 3) }}</div>
        <div class="text-xs text-gray-500">Value: {{ number_format((float)$item->point_value, 2) }}</div>
    </td>
    <td class="p-3 text-right whitespace-nowrap">
        <a href="{{ route('store-panel.customers.show', $item->id) }}" class="inline-flex px-3 py-2 border rounded">View</a>
        <a href="{{ route('store-panel.customers.edit', $item->id) }}" class="inline-flex px-3 py-2 border rounded">Edit</a>
    </td>
</tr>
@empty
<tr><td colspan="6" class="p-6 text-center text-gray-500">No customers found.</td></tr>
@endforelse
