@php
    $money = fn ($n) => number_format((float) ($n ?? 0), 2);
    $number = fn ($n, $decimals = 3) => number_format((float) ($n ?? 0), $decimals);
@endphp

@forelse($items as $c)
    @php
        $fullName = trim(($c->f_name ?? '') . ' ' . ($c->l_name ?? ''));
        $displayName = $fullName !== '' ? $fullName : ($c->name ?? 'Customer');

        $opening = (float) ($c->opening_balance ?? 0);
        $cash = (float) ($c->cash_total ?? 0);
        $credit = (float) ($c->credit_total ?? 0);
        $paid = (float) ($c->total_paid ?? 0);
        $return = (float) ($c->return_total ?? 0);
        $due = max(0, $opening + $credit - $paid - $return);

        $wallet = (float) ($c->wallet_balance ?? 0);
        $loyalty = (float) ($c->loyalty_point ?? 0);

        $isActive = in_array($c->status, [1, '1', true, 'active'], true);
    @endphp

    <tr class="hover:bg-gray-50">
        <td class="px-4 py-3 font-mono font-bold">{{ $items->firstItem() + $loop->index }}</td>
        <td class="px-4 py-3">
            <div class="flex items-center gap-3">
                <div class="h-10 w-10 shrink-0 border-2 border-gray-200 bg-gray-50 overflow-hidden flex items-center justify-center">
                    @if ($c->image)
                        <img src="{{ asset($c->image) }}" class="h-full w-full object-cover" alt="">
                    @else
                        <span class="text-xs font-bold text-gray-500">
                            {{ strtoupper(substr($displayName ?: 'C', 0, 1)) }}
                        </span>
                    @endif
                </div>

                <div>
                    <div class="font-semibold text-gray-900">{{ $displayName }}</div>
                    <div class="text-xs text-gray-500 font-mono">
                        {{ $c->code ?: '—' }}
                        @if ($c->ref_code)
                            • REF: {{ $c->ref_code }}
                        @endif
                    </div>
                    <div class="text-xs text-gray-500">
                        Type: {{ ucfirst($c->type ?? 'both') }}
                    </div>
                </div>
            </div>
        </td>

        <td class="px-4 py-3">
            <div class="text-gray-900">{{ $c->phone ?: '-' }}</div>
            <div class="text-xs text-gray-500 break-all">{{ $c->email ?: '' }}</div>
            <div class="text-xs text-gray-500">
                {{ $c->area ?: '-' }}{{ $c->city ? ' • ' . $c->city : '' }}
            </div>
        </td>

        <td class="px-4 py-3">
            <div class="text-xs text-gray-500">User ID</div>
            <div class="font-mono font-semibold text-gray-900">#{{ $c->id }}</div>

            <div class="text-xs text-gray-500 mt-1">
                Zone: <span class="font-mono">{{ $c->zone_id ?: '-' }}</span>
            </div>

            <div class="text-xs text-gray-500">
                Orders: <span class="font-mono">{{ $c->order_count ?? 0 }}</span>
            </div>
        </td>

        <td class="px-4 py-3 text-right">
            <div class="font-mono font-semibold {{ $wallet > 0 ? 'text-green-700' : 'text-gray-900' }}">
                {{ $money($wallet) }}
            </div>
            <div class="text-xs text-gray-500">
                Available: {{ $money($opening + $wallet) }}
            </div>
        </td>

        <td class="px-4 py-3 text-right">
            <div class="font-mono font-semibold text-gray-900">
                {{ $number($loyalty, 3) }}
            </div>

            @if ($c->pro_account_coin)
                <div class="text-xs text-gray-500">
                    Pro: {{ $c->pro_account_coin }}
                </div>
            @endif
        </td>

        <td class="px-4 py-3 text-right font-mono">{{ $money($opening) }}</td>
        <td class="px-4 py-3 text-right font-mono">{{ $money($cash) }}</td>
        <td class="px-4 py-3 text-right font-mono">{{ $money($credit) }}</td>

        <td class="px-4 py-3 text-right">
            <div class="font-mono text-green-700 font-semibold">{{ $money($paid) }}</div>
            <div class="text-xs text-gray-500">Return: {{ $money($return) }}</div>
        </td>

        <td class="px-4 py-3 text-right font-mono">
            <span class="{{ $due > 0 ? 'text-red-600 font-bold' : 'text-green-600 font-bold' }}">
                {{ $money($due) }}
            </span>
        </td>

        <td class="px-4 py-3">
            <div class="flex flex-col gap-1">
                @if ($isActive)
                    <span class="inline-flex w-fit items-center px-2.5 py-0.5 text-xs font-semibold bg-green-100 text-green-800 border border-green-200">
                        Active
                    </span>
                @else
                    <span class="inline-flex w-fit items-center px-2.5 py-0.5 text-xs font-semibold bg-gray-100 text-gray-700 border border-gray-200">
                        Inactive
                    </span>
                @endif

                @if ($c->is_phone_verified)
                    <span class="inline-flex w-fit items-center px-2.5 py-0.5 text-xs font-semibold bg-green-50 text-green-700 border border-green-100">
                        Phone Verified
                    </span>
                @endif

                @if ($c->is_from_pos)
                    <span class="inline-flex w-fit items-center px-2.5 py-0.5 text-xs font-semibold bg-purple-50 text-purple-700 border border-purple-100">
                        POS
                    </span>
                @endif
            </div>
        </td>

        <td class="px-4 py-3 text-right">
            <div class="inline-flex gap-2 justify-end">
                <a href="{{ route('store-panel.customers.show', $c) }}"
                    class="px-3 h-9 inline-flex items-center border-2 border-gray-200 hover:bg-gray-50"
                    title="View Ledger">
                    👁
                </a>

                <a href="{{ route('store-panel.customers.edit', $c) }}"
                    class="px-3 h-9 inline-flex items-center border-2 border-gray-200 hover:bg-gray-50">
                    Edit
                </a>

                <button type="button" data-delete data-id="{{ $c->id }}" data-name="{{ e($displayName) }}"
                    class="px-3 h-9 inline-flex items-center border-2 border-red-200 text-red-700 hover:bg-red-50">
                    Delete
                </button>
            </div>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="13" class="px-4 py-8 text-center text-gray-500">
            No customers found.
        </td>
    </tr>
@endforelse
