@php
    $money = fn($n) => number_format((float)$n, 2);
@endphp

{{-- ✅ show opening row only in first page --}}
@if($isFirstPage)
<tr class="bg-gray-50">
    <td class="py-3 px-4 font-mono">{{ $fromDate->format('Y-m-d') }}</td>
    <td class="py-3 px-4 font-bold">Opening</td>
    <td class="py-3 px-4">—</td>
    <td class="py-3 px-4 text-gray-500">Balance brought forward</td>
    <td class="py-3 px-4 text-right font-mono">0.00</td>
    <td class="py-3 px-4 text-right font-mono">0.00</td>
    <td class="py-3 px-4 text-right font-mono font-bold">{{ $money($openingBalance) }}</td>
</tr>
@endif

@forelse($rows as $t)
<tr class="border-b border-gray-200 hover:bg-gray-50">
    <td class="py-3 px-4 font-mono">{{ \Carbon\Carbon::parse($t->tx_date)->format('Y-m-d') }}</td>
    <td class="py-3 px-4 font-semibold">{{ str_replace('_',' ', ucfirst($t->type ?? 'other')) }}</td>
    <td class="py-3 px-4 font-mono text-xs">{{ $t->reference_no ?? '-' }}</td>
    <td class="py-3 px-4 text-gray-700">{{ $t->remark ?? '-' }}</td>

    <td class="py-3 px-4 text-right font-mono {{ $t->debit > 0 ? 'text-red-600 font-bold' : '' }}">
        {{ $t->debit > 0 ? $money($t->debit) : '0.00' }}
    </td>
    <td class="py-3 px-4 text-right font-mono {{ $t->credit > 0 ? 'text-green-600 font-bold' : '' }}">
        {{ $t->credit > 0 ? $money($t->credit) : '0.00' }}
    </td>

    <td class="py-3 px-4 text-right font-mono font-bold">
        {{ $money($t->running_balance) }}
    </td>
</tr>
@empty
<tr>
    <td colspan="7" class="py-10 px-4 text-center text-gray-500">No transactions found</td>
</tr>
@endforelse
