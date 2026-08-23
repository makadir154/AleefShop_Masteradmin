@forelse($items as $a)
    @php
        // ✅ normalize boolean + safe numbers
        $isActive = (bool) ($a->is_active ?? $a->status === 'active');
        $opening = (float) ($a->opening_balance ?? 0);
        $balance = (float) ($a->balance ?? $opening);

        $row = [
            'id' => $a->id,
            'payment_method_id' => $a->payment_method_id,
            'name' => $a->name,
            'account_no' => $a->account_no,
            'provider' => $a->provider,
            'opening_balance' => $opening,
            'note' => $a->note,
            'is_active' => $isActive ? 1 : 0, // ✅ use boolean not status string
        ];
    @endphp

    <tr class="border-b border-gray-200 hover:bg-gray-50">
        <td class="py-3 px-4">{{ $loop->iteration }}</td>
        <td class="py-3 px-4 font-medium">
            <div class="text-gray-900">{{ $a->name }}</div>
            @if ($a->note)
                <div class="text-xs text-gray-500">{{ $a->note }}</div>
            @endif
        </td>

        <td class="py-3 px-4">
            <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-gray-100 text-gray-800">
                {{ $a->method_name ?? '-' }}
            </span>
        </td>

        <td class="py-3 px-4 font-mono text-xs">{{ $a->account_no ?? '-' }}</td>
        <td class="py-3 px-4">{{ $a->provider ?? '-' }}</td>

        <td class="py-3 px-4 text-right font-mono">
            {{ number_format($opening, 2) }}
        </td>

        {{-- ✅ New: Live Balance --}}
        <td class="py-3 px-4 text-right font-mono">
            {{ number_format($balance, 2) }}
        </td>

        <td class="py-3 px-4">
            @if ($isActive)
                <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-green-600 text-white">
                    Active
                </span>
            @else
                <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-gray-200 text-gray-600">
                    Inactive
                </span>
            @endif
        </td>

        <td class="py-3 px-4 text-right">
            <div class="inline-flex gap-2">
                <a class="p-2 hover:bg-gray-100 rounded" href="{{ route('store-panel.accounting.reports.index', ['report' => 'general-ledger', 'account_id' => $a->id]) }}"
                    title="View Ledger">📒 View Ledger</a>
                <button type="button" class="p-2 hover:bg-gray-100 rounded" data-edit
                    data-row='@json($row)'>
                    ✎
                </button>

                <button type="button" class="p-2 text-red-600 hover:bg-red-50 rounded" data-delete
                    data-id="{{ $a->id }}" data-name="{{ e($a->name) }}">
                    🗑
                </button>
            </div>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="8" class="py-8 px-4 text-center text-gray-500">
            No accounts found.
        </td>
    </tr>
@endforelse
