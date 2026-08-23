@forelse($items as $item)
<tr class="border-b hover:bg-gray-50">
    <td class="p-3 font-mono font-bold">{{ $items->firstItem() + $loop->index }}</td>
    <td class="p-3">
        <div class="flex items-center gap-3">
            @if($item->image_url)
                <img src="{{ $item->image_url }}" alt="{{ $item->title }}" class="h-14 w-24 object-cover border">
            @endif
            <div>
                <div class="font-bold">{{ $item->title }}</div>
                <div class="text-xs text-gray-500">{{ $item->subtitle ?: '-' }}</div>
                @if($item->link_url)
                    <div class="text-xs text-blue-600 truncate max-w-xs">{{ $item->link_url }}</div>
                @endif
            </div>
        </div>
    </td>
    <td class="p-3">
        <div>{{ ucwords(str_replace('_', ' ', $item->position)) }}</div>
        <div class="text-xs text-gray-500">Sort: {{ $item->sort_order }}</div>
        <div class="text-xs text-gray-500">
            {{ $item->starts_at?->format('Y-m-d H:i') ?? 'Any time' }} — {{ $item->ends_at?->format('Y-m-d H:i') ?? 'No end' }}
        </div>
    </td>
    <td class="p-3 text-center">
        <span class="inline-flex px-2 py-1 text-xs border {{ $item->is_active ? 'border-green-300 text-green-700' : 'border-gray-300 text-gray-500' }}">
            {{ $item->is_active ? 'Active' : 'Inactive' }}
        </span>
    </td>
    <td class="p-3 text-right whitespace-nowrap">
        <button
            type="button"
            class="p-2 border rounded"
            data-banner-edit
            data-id="{{ $item->id }}"
            data-title="{{ e($item->title) }}"
            data-subtitle="{{ e($item->subtitle) }}"
            data-link_url="{{ e($item->link_url) }}"
            data-position="{{ $item->position }}"
            data-sort_order="{{ $item->sort_order }}"
            data-is_active="{{ $item->is_active ? 1 : 0 }}"
            data-starts_at="{{ $item->starts_at?->format('Y-m-d\TH:i') }}"
            data-ends_at="{{ $item->ends_at?->format('Y-m-d\TH:i') }}"
        >Edit</button>
        <button type="button" class="p-2 border border-red-200 text-red-600 rounded" data-banner-delete data-id="{{ $item->id }}">Delete</button>
    </td>
</tr>
@empty
<tr><td colspan="5" class="p-6 text-center text-gray-500">No banners found.</td></tr>
@endforelse
