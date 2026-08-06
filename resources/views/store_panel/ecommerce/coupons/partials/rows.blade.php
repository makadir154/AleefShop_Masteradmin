@forelse($items as $item)
<tr class="hover:bg-gray-50">
    <td class="p-3"><div class="font-bold">{{ $item->code }}</div><div class="text-xs text-gray-500">{{ $item->name }}</div></td>
    <td class="p-3 text-center">{{ $item->type }}</td>
    <td class="p-3 text-right font-mono font-bold">{{ number_format($item->value,2) }}</td>
    <td class="p-3 text-xs">{{ $item->starts_at?->format('Y-m-d') ?? '-' }} to {{ $item->expires_at?->format('Y-m-d') ?? '-' }}<div>Used: {{ $item->used_count }}/{{ $item->usage_limit ?? '∞' }}</div></td>
    <td class="p-3 text-right">
        <button class="p-2 border rounded" data-edit data-id="{{ $item->id }}" data-code="{{ e($item->code) }}" data-name="{{ e($item->name) }}" data-type="{{ $item->type }}" data-value="{{ $item->value }}" data-minimum_order_amount="{{ $item->minimum_order_amount }}" data-maximum_discount="{{ $item->maximum_discount }}" data-usage_limit="{{ $item->usage_limit }}" data-starts_at="{{ $item->starts_at?->format('Y-m-d') }}" data-expires_at="{{ $item->expires_at?->format('Y-m-d') }}" data-is_active="{{ $item->is_active ? 1 : 0 }}">✎</button>
        <button class="p-2 border border-red-200 text-red-600 rounded" data-delete data-id="{{ $item->id }}">🗑</button>
    </td>
</tr>
@empty<tr><td colspan="5" class="p-6 text-center text-gray-500">No coupon found.</td></tr>@endforelse
