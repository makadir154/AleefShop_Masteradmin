@forelse($items as $i => $r)
    <tr class="hover:bg-gray-50">
        <td class="px-4 py-3 font-mono font-bold">{{ $items->firstItem() + $loop->index }}</td>
        <td class="px-4 py-3 font-mono">{{ $r->salary_month }}</td>
        <td class="px-4 py-3">{{ \Illuminate\Support\Carbon::parse($r->advance_date)->format('Y-m-d') }}</td>
        <td class="px-4 py-3">
            <div class="font-medium">{{ $r->staff?->first_name }} {{ $r->staff?->last_name }}</div>
            <div class="text-xs text-gray-500 font-mono">{{ $r->staff?->employee_code }}</div>
        </td>
        <td class="px-4 py-3">{{ $r->account?->name }}</td>
        <td class="px-4 py-3 text-right font-mono font-bold">{{ number_format((float) $r->amount, 2) }}</td>
        <td class="px-4 py-3 text-right">
            <div class="flex justify-end gap-2">
                <a href="{{ route('store-panel.staff_advances.edit', $r) }}" class="p-2 hover:bg-gray-100 rounded">✎</a>
                <button class="p-2 text-red-600 hover:bg-red-50 rounded" data-delete data-id="{{ $r->id }}"
                    data-text="{{ e(($r->staff?->employee_code ?? '') . ' ' . $r->salary_month) }}">🗑</button>
            </div>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="7" class="px-4 py-6 text-center text-gray-500">No advances found.</td>
    </tr>
@endforelse
