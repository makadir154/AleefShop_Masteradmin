@forelse($items as $key=>$r)
    <tr class="hover:bg-gray-50">
        <td class="px-4 py-3 text-center font-mono w-[56px] min-w-[56px]">{{ $items->firstItem() + $key }}</td>
        <td class="px-4 py-3">{{ $r->expense_date?->format('Y-m-d') }}</td>

        {{-- ✅ NEW Account column --}}
        <td class="px-4 py-3">
            <span class="inline-flex items-center px-2.5 py-0.5 border border-gray-200 text-xs font-medium text-gray-800">
                {{ $r->account?->name ?? '-' }}
            </span>
        </td>

        <td class="px-4 py-3">
            <span class="inline-flex items-center px-2.5 py-0.5 border border-gray-200 text-xs font-medium text-gray-800">
                {{ $r->ledgerAccount?->name ?? 'General Expense' }}
            </span>
        </td>

        <td class="px-4 py-3">{{ $r->description }}</td>
        <td class="px-4 py-3">{{ $r->paid_to ?? '-' }}</td>

        <td class="px-4 py-3 text-right font-mono font-bold">
            {{ number_format((float) $r->amount, 2) }}
        </td>

        <td class="px-4 py-3 text-right">
            <div class="flex justify-end gap-2">
                <a href="{{ route('store-panel.expenses.edit', $r) }}" class="p-2 hover:bg-gray-100 rounded" title="Edit">✎</a>

                @if ($r->receipt_path)
                    <a href="{{ asset($r->receipt_path) }}" target="_blank"
                       class="p-2 hover:bg-gray-100 rounded" title="View receipt">👁</a>
                @endif

                <button class="p-2 text-red-600 hover:bg-red-50 rounded"
                        data-delete data-id="{{ $r->id }}"
                        data-text="{{ e($r->description) }}" title="Delete">🗑</button>
            </div>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="8" class="px-4 py-6 text-center text-gray-500">No expenses found.</td>
    </tr>
@endforelse
