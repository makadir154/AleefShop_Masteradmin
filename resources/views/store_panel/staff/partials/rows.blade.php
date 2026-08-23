@forelse($items as $s)
    @php
        $firstName = $s->f_name ?? ($s->first_name ?? '');
        $lastName = $s->l_name ?? ($s->last_name ?? '');
        $fullName = trim($firstName . ' ' . $lastName) ?: '—';

        $staffStatus = $s->staff_status ?? ($s->status ?? 'inactive');

        if (is_numeric($staffStatus)) {
            $staffStatus = (int) $staffStatus === 1 ? 'active' : 'inactive';
        }

        $basic = (float) ($s->basic_salary ?? ($s->monthly_salary ?? 0));
        $total = (float) ($s->total_salary ?? 0);
        $adv = (float) ($s->total_advance ?? 0);
        $ded = (float) ($s->total_deduction ?? 0);
        $net = (float) ($s->net_salary ?? $total - $ded);
        $due = (float) ($s->due_salary ?? max(0, $total - $ded - $adv));

        $cls =
            $staffStatus === 'active'
                ? 'bg-green-600 text-white'
                : ($staffStatus === 'on_leave'
                    ? 'bg-gray-200 text-gray-700'
                    : 'bg-red-100 text-red-700');

        $photo = $s->photo_path ?? ($s->image ?? null);
    @endphp

    <tr class="border-b border-gray-200 hover:bg-gray-50">
        <td class="py-3 px-4 font-mono font-bold">{{ $items->firstItem() + $loop->index }}</td>
        <td class="py-3 px-4">
            <div class="flex items-center gap-3">
                <div
                    class="h-9 w-9 rounded-full border border-gray-200 bg-gray-50 overflow-hidden flex items-center justify-center">
                    @if ($photo)
                        <img src="{{ asset($photo) }}" class="h-full w-full object-cover" alt="photo">
                    @else
                        <span class="text-xs font-bold text-gray-500">
                            {{ strtoupper(substr($firstName ?: 'S', 0, 1)) }}
                        </span>
                    @endif
                </div>

                <div>
                    <div class="font-medium text-gray-900">{{ $fullName }}</div>
                    <div class="text-xs text-gray-500 font-mono">{{ $s->employee_code ?? '—' }}</div>
                </div>
            </div>
        </td>

        <td class="py-3 px-4">
            {{ $s->designation?->name ?? '—' }}
        </td>

        <td class="py-3 px-4">
            <div class="text-sm">{{ $s->phone ?: '—' }}</div>
            <div class="text-xs text-gray-500">{{ $s->email ?: '—' }}</div>
        </td>

        <td class="py-3 px-4">
            <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium rounded {{ $cls }}">
                {{ strtoupper(str_replace('_', ' ', $staffStatus)) }}
            </span>
        </td>

        <td class="py-3 px-4 text-right font-mono">
            {{ number_format($basic, 2) }}
        </td>

        <td class="py-3 px-4 text-right font-mono font-bold">
            {{ number_format($total, 2) }}
        </td>

        <td class="py-3 px-4 text-right font-mono">
            {{ number_format($adv, 2) }}
        </td>

        <td class="py-3 px-4 text-right font-mono">
            {{ number_format($ded, 2) }}
        </td>

        <td class="py-3 px-4 text-right font-mono font-bold {{ $net >= 0 ? 'text-green-700' : 'text-red-700' }}">
            {{ number_format($net, 2) }}
        </td>

        <td class="py-3 px-4 text-right font-mono {{ $due > 0 ? 'text-red-700 font-bold' : 'text-gray-700' }}">
            {{ number_format($due, 2) }}
        </td>

        <td class="py-3 px-4 text-right">
            <div class="inline-flex items-center justify-end gap-2">
                <a href="{{ route('store-panel.staff.edit', $s) }}"
                    class="inline-flex items-center justify-center h-8 px-3 text-xs font-bold border border-gray-200 hover:bg-gray-50">
                    Edit
                </a>

                <button type="button" data-delete data-id="{{ $s->id }}" data-name="{{ $fullName }}"
                    class="inline-flex items-center justify-center h-8 px-3 text-xs font-bold border border-red-200 text-red-700 hover:bg-red-50">
                    Delete
                </button>
            </div>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="12" class="py-10 px-4 text-center text-gray-500">
            No staff found
        </td>
    </tr>
@endforelse
