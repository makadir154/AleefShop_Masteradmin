@forelse($items as $p)
    <tr class="hover:bg-gray-50">
        <td class="px-4 py-3 font-mono font-bold">{{ $items->firstItem() + $loop->index }}</td>
        <td class="px-4 py-3 font-mono">
            {{ $p->payment_date?->format('Y-m-d') ?? $p->payment_date }}
        </td>

        <td class="px-4 py-3">
            <div class="font-semibold">{{ $p->supplier?->name ?? '-' }}</div>
            <div class="text-xs text-gray-500 font-mono">{{ $p->supplier?->code }}</div>
        </td>

        <td class="px-4 py-3 font-mono text-sm">
            {{ $p->payment_no }}
            @if ($p->reference)
                <div class="text-xs text-gray-500">Ref: {{ $p->reference }}</div>
            @endif
        </td>
        <td>{{ $p->account?->name ?? '-' }}</td>
        <td class="px-4 py-3 text-right font-mono font-bold">
            {{ number_format((float) $p->amount, 2) }}
        </td>

        <td class="px-4 py-3 text-right">
            <div class="flex justify-end gap-2">
                <button class="p-2 hover:bg-gray-100 rounded" data-edit data-id="{{ $p->id }}"
                    data-supplier_id="{{ $p->supplier_id }}" data-date="{{ $p->payment_date?->format('Y-m-d') }}"
                    data-amount="{{ $p->amount }}" data-method="{{ $p->method }}"
                    data-reference="{{ e($p->reference) }}" data-notes="{{ e($p->notes) }}" title="Edit">✎</button>

                <button class="p-2 text-red-600 hover:bg-red-50 rounded" data-delete data-id="{{ $p->id }}"
                    data-no="{{ e($p->payment_no) }}" title="Delete">🗑</button>
            </div>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="7" class="px-4 py-6 text-center text-gray-500">No payments found.</td>
    </tr>
@endforelse
