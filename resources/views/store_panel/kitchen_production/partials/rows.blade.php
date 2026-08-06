@forelse($items as $r)
    <tr class="hover:bg-gray-50">
        <td class="px-4 py-3">
            {{ $r->production_date?->format('Y-m-d') ?? '-' }}
        </td>

        <td class="px-4 py-3 text-gray-700">
            {{ $r->notes ?? '-' }}
        </td>

        <td class="px-4 py-3">
            @if ($r->status === 'completed')
                <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-green-100 text-green-800">
                    Completed
                </span>
            @else
                <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-blue-100 text-blue-800">
                    In Progress
                </span>
            @endif
        </td>

        <td class="px-4 py-3 text-right font-mono font-bold">
            {{ number_format((float) ($r->amount ?? 0), 2) }}
        </td>

        <td class="px-4 py-3 text-right">
            <div class="flex justify-end gap-2">
                <button class="p-2 hover:bg-gray-100 rounded" data-edit data-id="{{ $r->id }}"
                    data-date="{{ $r->production_date?->format('Y-m-d') }}" data-amount="{{ $r->amount }}"
                    data-status="{{ $r->status }}" data-notes="{{ e($r->notes) }}" title="Edit">✎</button>

                <button class="p-2 text-red-600 hover:bg-red-50 rounded" data-delete data-id="{{ $r->id }}"
                    title="Delete">🗑</button>
            </div>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="5" class="px-4 py-6 text-center text-gray-500">No production logs found.</td>
    </tr>
@endforelse
