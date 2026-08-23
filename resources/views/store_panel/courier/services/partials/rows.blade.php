@forelse($items as $item)
    <tr class="hover:bg-gray-50">
        <td class="px-4 py-3 font-mono font-bold">{{ $items->firstItem() + $loop->index }}</td>
        <td class="px-4 py-3">
            <div class="font-semibold">{{ $item->name }}</div>
            <div class="text-xs text-gray-500 font-mono">{{ $item->code }}</div>
        </td>
        <td class="px-4 py-3 text-right font-mono">{{ number_format((float) $item->base_charge, 2) }}</td>
        <td class="px-4 py-3 text-right font-mono">{{ number_format((float) $item->per_kg_charge, 2) }}</td>
        <td class="px-4 py-3 text-right font-mono">{{ number_format((float) $item->cod_percent, 2) }}</td>
        <td class="px-4 py-3 text-right font-mono">{{ $item->point_per_currency !== null && (float) $item->point_per_currency > 0 ? number_format((float) $item->point_per_currency, 3) : 'Store default' }}</td>
        <td class="px-4 py-3">{{ $item->estimated_days }} day(s)</td>
        <td class="px-4 py-3">
            <span class="px-2 py-1 text-xs border-2 {{ $item->is_active ? 'border-green-200 text-green-700 bg-green-50' : 'border-gray-200 text-gray-500 bg-gray-50' }}">
                {{ $item->is_active ? 'Active' : 'Inactive' }}
            </span>
        </td>
        <td class="px-4 py-3 text-right">
            <div class="flex justify-end gap-2">
                <button class="p-2 hover:bg-gray-100 rounded border border-gray-200"
                    data-edit
                    data-id="{{ $item->id }}"
                    data-name="{{ e($item->name) }}"
                    data-code="{{ e($item->code) }}"
                    data-base_charge="{{ $item->base_charge }}"
                    data-per_kg_charge="{{ $item->per_kg_charge }}"
                    data-cod_percent="{{ $item->cod_percent }}"
                    data-point_per_currency="{{ $item->point_per_currency }}"
                    data-estimated_days="{{ $item->estimated_days }}"
                    data-active="{{ $item->is_active ? 1 : 0 }}">✎</button>
                <button class="p-2 text-red-600 hover:bg-red-50 rounded border border-red-200"
                    data-delete
                    data-id="{{ $item->id }}"
                    data-name="{{ e($item->name) }}">🗑</button>
            </div>
        </td>
    </tr>
@empty
    <tr><td colspan="9" class="px-4 py-6 text-center text-gray-500">No services found.</td></tr>
@endforelse
