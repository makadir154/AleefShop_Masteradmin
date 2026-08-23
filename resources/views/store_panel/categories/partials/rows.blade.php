@forelse($items as $cat)
    @php
        $imageUrl = $cat->image && $cat->image !== 'def.png' ? asset($cat->image) : null;
        $isParent = (int) $cat->parent_id === 0;
    @endphp

    <tr class="hover:bg-gray-50">
        {{-- Category --}}
        <td class="px-4">
            {{ $items->firstItem() + $loop->index }}
        </td>
        <td class="px-4 py-3">
            <div class="flex items-center gap-3">
                <div
                    class="h-12 w-12 border-2 border-gray-200 bg-gray-50 overflow-hidden flex items-center justify-center">
                    @if ($imageUrl)
                        <img src="{{ $imageUrl }}" class="h-full w-full object-cover" alt="">
                    @else
                        <span class="text-xs text-gray-500">No Img</span>
                    @endif
                </div>

                <div>
                    <div class="font-semibold text-gray-900">{{ $cat->name }}</div>

                    <div class="text-xs text-gray-500 font-mono">
                       Slug: {{ $cat->slug ?: '-' }}
                    </div>

                    @if ($isParent)
                        <span
                            class="inline-flex mt-1 px-2 py-0.5 text-xs font-semibold bg-blue-100 text-blue-800 border border-blue-200">
                            Parent Category
                        </span>
                    @else
                        <span
                            class="inline-flex mt-1 px-2 py-0.5 text-xs font-semibold bg-purple-100 text-purple-800 border border-purple-200">
                            Sub Category
                        </span>
                    @endif
                </div>
            </div>
        </td>

        {{-- Parent --}}
        <td class="px-4 py-3">
            @if ($isParent)
                <span class="text-gray-500">No Parent</span>
            @else
                <div class="font-semibold text-gray-900">
                    {{ optional($cat->parent)->name ?? '-' }}
                </div>
                <div class="text-xs text-gray-500 font-mono">
                    Parent ID: {{ $cat->parent_id }}
                </div>
            @endif
        </td>
        {{-- Position --}}
        <td class="px-4 py-3 font-mono">
            {{ $cat->position }}
        </td>

        {{-- Priority --}}
        <td class="px-4 py-3 font-mono">
            {{ $cat->priority }}
        </td>

        {{-- Featured --}}
        <td class="px-4 py-3">
            @if ($cat->featured)
                <span
                    class="inline-flex px-2.5 py-0.5 text-xs font-semibold bg-green-100 text-green-800 border border-green-200">
                    Featured
                </span>
            @else
                <span
                    class="inline-flex px-2.5 py-0.5 text-xs font-semibold bg-gray-100 text-gray-600 border border-gray-200">
                    No
                </span>
            @endif
        </td>

        {{-- Status --}}
        <td class="px-4 py-3">
            @if ($cat->status)
                <span class="inline-flex px-2.5 py-0.5 text-xs font-semibold bg-green-600 text-white">
                    Active
                </span>
            @else
                <span class="inline-flex px-2.5 py-0.5 text-xs font-semibold bg-gray-700 text-white">
                    Inactive
                </span>
            @endif
        </td>

        {{-- Actions --}}
        <td class="px-4 py-3 text-right">
            <div class="flex justify-end gap-2">
                <button type="button"
                    class="px-3 h-9 inline-flex items-center border-2 border-gray-200 hover:bg-gray-50" data-edit
                    data-id="{{ $cat->id }}" data-name="{{ e($cat->name) }}" data-slug="{{ e($cat->slug) }}"
                    data-parent-id="{{ $cat->parent_id }}" data-module-id="{{ $cat->module_id }}"
                    data-position="{{ $cat->position }}" data-priority="{{ $cat->priority }}"
                    data-status="{{ $cat->status ? 1 : 0 }}" data-featured="{{ $cat->featured ? 1 : 0 }}"
                    data-image-url="{{ $imageUrl }}">
                    ✎ Edit
                </button>

                <button type="button"
                    class="px-3 h-9 inline-flex items-center border-2 border-red-200 text-red-700 hover:bg-red-50"
                    data-delete data-id="{{ $cat->id }}" data-name="{{ e($cat->name) }}">
                    🗑 Delete
                </button>
            </div>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="8" class="px-4 py-8 text-center text-gray-500">
            No categories found.
        </td>
    </tr>
@endforelse
