@forelse($items as $key => $a)
    <tr class="hover:bg-gray-50">
        <td class="px-4 py-3">{{ $items->firstItem() + $key }}</td>

        <td class="px-4 py-3 font-mono font-medium">
            <a class="underline" href="{{ route('store-panel.stock_adjustments.show', $a) }}">{{ $a->adjustment_no }}</a>
        </td>

        <td class="px-4 py-3">{{ $a->adjustment_date?->format('Y-m-d') }}</td>

        <td class="px-4 py-3">
            <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-gray-100 text-gray-800">
                {{ $a->type }}
            </span>
        </td>

        <td class="px-4 py-3">{{ $a->user?->name ?? '-' }}</td>

        <td class="px-4 py-3 text-right font-mono">{{ number_format($a->total_in_qty, 3) }}</td>
        <td class="px-4 py-3 text-right font-mono">{{ number_format($a->total_out_qty, 3) }}</td>
        <td class="px-4 py-3 text-right font-mono font-bold">{{ number_format($a->total_amount, 2) }}</td>

        <td class="px-4 py-3 text-right">
            <div class="flex justify-end gap-2">
                <a href="{{ route('store-panel.stock_adjustments.edit', $a) }}" class="p-2 hover:bg-gray-100 rounded"
                    title="Edit">✎</a>
                <a href="{{ route('store-panel.stock_adjustments.show', $a) }}" class="p-2 hover:bg-gray-100 rounded"
                    title="View">👁</a>
                <button class="p-2 text-red-600 hover:bg-red-50 rounded" data-delete data-id="{{ $a->id }}"
                    data-no="{{ e($a->adjustment_no) }}">🗑</button>
            </div>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="9" class="px-4 py-6 text-center text-gray-500">No adjustments found.</td>
    </tr>
@endforelse
