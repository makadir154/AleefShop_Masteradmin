@php
    // Running starts from opening for this page
    $running = (float) ($pageOpening ?? 0);

    // for nice type labels
    $typeLabel = function ($t) {
        return match ($t) {
            'purchase' => 'Purchase',
            'purchase_return' => 'Purchase Return',
            'payment' => 'Payment',
            default => ucfirst((string) $t),
        };
    };
@endphp

{{-- Opening row (only show on page 1) --}}
@if (($items->currentPage() ?? 1) == 1)
    <tr class="bg-gray-50">
        <td class="px-4 py-3 font-mono">
            {{ \Carbon\Carbon::parse(request('from_date', now()->startOfMonth()->toDateString()))->format('Y-m-d') }}
        </td>
        <td class="px-4 py-3 font-bold">Opening</td>
        <td class="px-4 py-3 text-gray-500">—</td>
        <td class="px-4 py-3 text-gray-500">Opening balance before period</td>
        <td class="px-4 py-3 text-right font-mono">0.00</td>
        <td class="px-4 py-3 text-right font-mono">0.00</td>
        <td class="px-4 py-3 text-right font-mono font-bold">{{ number_format($running, 2) }}</td>
    </tr>
@endif

@forelse($items as $r)
    @php
        $debit = (float) ($r->debit ?? 0);
        $credit = (float) ($r->credit ?? 0);

        // Balance rule: Opening + Credit - Debit
        $running = $running + $credit - $debit;

        $balClass = $running > 0 ? 'text-red-700' : 'text-green-700';
    @endphp

    <tr class="hover:bg-gray-50">
        <td class="px-4 py-3 font-mono">{{ \Carbon\Carbon::parse($r->tx_date)->format('Y-m-d') }}</td>

        <td class="px-4 py-3">
            <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-bold border border-gray-200 bg-white">
                {{ $typeLabel($r->tx_type) }}
            </span>
        </td>

        <td class="px-4 py-3 font-mono text-xs">{{ $r->ref_no ?? '—' }}</td>

        <td class="px-4 py-3 text-gray-700">
            {{ $r->note ?: '—' }}
        </td>

        <td class="px-4 py-3 text-right font-mono text-green-700">
            {{ number_format($debit, 2) }}
        </td>

        <td class="px-4 py-3 text-right font-mono text-blue-700">
            {{ number_format($credit, 2) }}
        </td>

        <td class="px-4 py-3 text-right font-mono font-bold {{ $balClass }}">
            {{ number_format($running, 2) }}
        </td>
    </tr>
@empty
    <tr>
        <td colspan="7" class="px-4 py-8 text-center text-gray-500">No transactions found.</td>
    </tr>
@endforelse
