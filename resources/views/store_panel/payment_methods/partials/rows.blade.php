@forelse($items as $m)
<tr class="border-b border-gray-200 hover:bg-gray-50">
    <td class="py-3 px-4 font-medium">{{ $m->name }}</td>

    <td class="py-3 px-4">
        <span class="text-xs font-mono px-2 py-1 border border-gray-200 bg-gray-50">
            {{ $m->code ?? '-' }}
        </span>
    </td>

    <td class="py-3 px-4">
        <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-gray-100 text-gray-800">
            {{ strtoupper($m->type ?? 'other') }}
        </span>
    </td>

    <td class="py-3 px-4">
        @if ($m->is_active)
            <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-green-600 text-white">Active</span>
        @else
            <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-gray-200 text-gray-600">Inactive</span>
        @endif
    </td>

    <td class="py-3 px-4 text-right">
        <div class="inline-flex gap-2">
            <button class="p-2 hover:bg-gray-100 rounded"
                data-edit
                data-row='@json([
                    "id"=>$m->id,
                    "name"=>$m->name,
                    "code"=>$m->code,
                    "type"=>$m->type,
                    "status"=>($m->is_active ? "active" : "inactive"),
                ])'>✎</button>

            <button class="p-2 text-red-600 hover:bg-red-50 rounded"
                data-delete data-id="{{ $m->id }}"
                data-name="{{ e($m->name) }}">🗑</button>
        </div>
    </td>
</tr>
@empty
<tr>
    <td colspan="5" class="py-8 px-4 text-center text-gray-500">No payment methods found.</td>
</tr>
@endforelse
