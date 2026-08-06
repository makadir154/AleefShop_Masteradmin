@if(isset($pageOpening))
    <tr class="bg-gray-50">
        <td class="px-4 py-3 font-mono text-xs">—</td>
        <td class="px-4 py-3 font-semibold">Opening Balance</td>
        <td class="px-4 py-3">—</td>
        <td class="px-4 py-3 text-right font-mono">0.00</td>
        <td class="px-4 py-3 text-right font-mono">0.00</td>
        <td class="px-4 py-3 text-right font-mono font-bold">{{ number_format((float) $pageOpening, 2) }}</td>
    </tr>
@endif

@forelse($items as $row)
    <tr class="hover:bg-gray-50">
        <td class="px-4 py-3 font-mono text-xs">
            {{ \Carbon\Carbon::parse($row->date)->format('Y-m-d') }}
        </td>
        <td class="px-4 py-3">{{ $row->particulars }}</td>
        <td class="px-4 py-3 font-mono">{{ $row->ref_no ?: '-' }}</td>
        <td class="px-4 py-3 text-right font-mono">{{ number_format((float) $row->debit, 2) }}</td>
        <td class="px-4 py-3 text-right font-mono">{{ number_format((float) $row->credit, 2) }}</td>
        <td class="px-4 py-3 text-right font-mono font-bold">{{ number_format((float) $row->running_balance, 2) }}</td>
    </tr>
@empty
    <tr>
        <td colspan="6" class="px-4 py-8 text-center text-gray-500">No ledger data found.</td>
    </tr>
@endforelse
