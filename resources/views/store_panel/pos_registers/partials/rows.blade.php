@forelse ($registers as $register)
    @php
        $editPayload = [
            'id' => $register->id,
            'name' => $register->name,
            'location' => $register->location,
            'status' => $register->status,
        ];
    @endphp

    <tr class="hover:bg-gray-50">
        <td class="px-4 py-3 text-gray-600 font-mono">
            {{ ($registers->currentPage() - 1) * $registers->perPage() + $loop->iteration }}
        </td>

        <td class="px-4 py-3">
            <div class="font-black text-gray-900">{{ $register->name }}</div>
            <div class="text-xs text-gray-500 font-mono">#{{ $register->id }}</div>
        </td>

        <td class="px-4 py-3 text-gray-700">
            {{ $register->location ?: '-' }}
        </td>

        <td class="px-4 py-3">
            @if ($register->status === 'active')
                <span class="inline-flex items-center px-2.5 py-1 text-xs font-black bg-green-100 text-green-800 border border-green-200">
                    Active
                </span>
            @else
                <span class="inline-flex items-center px-2.5 py-1 text-xs font-black bg-gray-100 text-gray-700 border border-gray-200">
                    Inactive
                </span>
            @endif
        </td>

        <td class="px-4 py-3 text-gray-600">
            {{ optional($register->created_at)->format('Y-m-d h:i A') ?: '-' }}
        </td>

        <td class="px-4 py-3 text-right">
            <div class="inline-flex items-center gap-1">
                <button type="button"
                    data-edit='@json($editPayload)'
                    class="h-8 px-3 border border-gray-200 bg-white hover:bg-gray-50 text-xs font-bold">
                    Edit
                </button>

                <button type="button"
                    data-toggle="{{ $register->id }}"
                    class="h-8 px-3 border border-gray-200 bg-white hover:bg-gray-50 text-xs font-bold">
                    {{ $register->status === 'active' ? 'Inactive' : 'Active' }}
                </button>

                <button type="button"
                    data-delete="{{ $register->id }}"
                    class="h-8 px-3 border border-red-200 text-red-700 bg-white hover:bg-red-50 text-xs font-bold">
                    Delete
                </button>
            </div>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="6" class="px-4 py-8 text-center text-gray-500">
            No POS registers found.
        </td>
    </tr>
@endforelse
