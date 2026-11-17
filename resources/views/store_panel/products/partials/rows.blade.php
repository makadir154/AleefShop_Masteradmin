@forelse($items as $p)
    @php
        $opening = (float) ($p->opening_stock ?? ($p->stock ?? 0));
        $inQty = (float) ($p->purchased_qty ?? 0);
        $outQty = (float) ($p->sold_qty ?? 0);

        $stockNow = (float) ($p->calc_stock ?? $opening + $inQty - $outQty);
        $unitText = $p->unit_short ?? '-';

        $min = (float) ($p->min_stock ?? 0);
        $isLow = $min > 0 && $stockNow <= $min;

        /*
        |--------------------------------------------------------------------------
        | Items table image support
        |--------------------------------------------------------------------------
        | items.image = single filename
        | items.images = JSON array: [{"img":"filename.png","storage":"public"}]
        */
        $imageName = $p->image ?? null;

        if (!$imageName && !empty($p->images)) {
            $images = is_array($p->images) ? $p->images : json_decode($p->images, true);

            if (is_array($images) && isset($images[0]['img'])) {
                $imageName = $images[0]['img'];
            }
        }

        $imageUrl = null;

        if ($imageName) {
            $imageName = ltrim($imageName, '/');

            if (str_starts_with($imageName, 'http://') || str_starts_with($imageName, 'https://')) {
                $imageUrl = $imageName;
            } elseif (str_contains($imageName, '/')) {
                $imageUrl = asset($imageName);
            } else {
                $imageUrl = asset('products/' . $imageName);
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Items table price/status support
        |--------------------------------------------------------------------------
        */
        $buyPrice = (float) ($p->cost_price ?? $p->buy_price ?? 0);
        $sellPrice = \App\StorePanel\Helpers\storeConfigHelper::isB2b()
            ? (float) ($p->b2b_price ?? $p->price ?? 0)
            : (float) ($p->retail_price ?? $p->price ?? 0);

        $statusValue = (string) ($p->status ?? '0');
        $isActive = in_array($statusValue, ['1', 'active'], true);
        $isInactive = in_array($statusValue, ['0', 'inactive'], true);
    @endphp

    <tr class="hover:bg-gray-50">
        <td class="px-3 py-3 w-[55px] min-w-[55px]">
            {{ $items->firstItem() + $loop->index }}
        </td>

        <td class="px-4 py-3 font-medium">
            <div class="flex items-center gap-3">
                @if ($imageUrl)
                    <img src="{{ $imageUrl }}" class="h-10 w-10 object-cover border border-gray-200 rounded"
                        alt="{{ $p->name ?? 'Product' }}" onerror="this.remove()">
                @endif

                <div>
                    <div class="text-sm font-semibold text-gray-800">
                        {{ $p->name ?? '-' }}
                    </div>

                    <div class="text-xs text-gray-500 font-mono">
                        SKU: {{ $p->sku ?: '-' }}
                    </div>

                    @if (!empty($p->slug))
                        <div class="text-[11px] text-gray-400">
                            {{ $p->slug }}
                        </div>
                    @endif
                </div>
            </div>
        </td>

        <td class="px-4 py-3 font-mono text-xs text-gray-700">
            {{ $p->product_code ?: '-' }}
        </td>

        <td class="px-4 py-3 font-mono text-xs text-gray-700">
            {{ $p->barcode ?: '-' }}
        </td>

        <td class="px-4 py-3">
            <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-gray-100 text-gray-800 rounded">
                {{ $p->category_name ?? '-' }}
            </span>
        </td>

        <td class="px-4 py-3">
            <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-gray-100 text-gray-800 rounded">
                {{ $unitText }}
            </span>
        </td>

        <td class="px-4 py-3 font-mono text-right">
            {{ number_format($buyPrice, 2) }}
        </td>

        <td class="px-4 py-3 font-mono text-right">
            <div class="font-semibold text-gray-900">
                {{ number_format($sellPrice, 2) }}
                @if (!empty($p->currency_code))
                    <span class="text-xs text-gray-500">{{ $p->currency_code }}</span>
                @endif
            </div>
        </td>

        <td class="px-4 py-3 font-mono text-right">
            @php
                $productPointValue = (float) ($p->point ?? 0);
                if ($productPointValue <= 0) {
                    $productPointValue = (float) ($p->coin ?? 0); // legacy reward values are treated as points
                }
            @endphp
            <span class="font-semibold text-gray-800">{{ rtrim(rtrim(number_format($productPointValue, 3), '0'), '.') ?: '0' }}</span>
        </td>

        <td class="px-4 py-3 text-right">
            <div
                class="font-bold @if ($stockNow <= 0) text-red-600 @elseif($isLow) text-orange-600 @else text-gray-800 @endif">
                {{ number_format($stockNow, 3) }}
            </div>

            <div class="text-xs text-gray-500 mt-0.5">
                Open: {{ number_format($opening, 3) }}
                • In: {{ number_format($inQty, 3) }}
                • Out: {{ number_format($outQty, 3) }}

                @if ($min > 0)
                    • Min: {{ number_format($min, 3) }}
                @endif
            </div>

            @if ((int) ($p->track_stock ?? 1) === 0)
                <div class="text-[11px] text-blue-600 mt-0.5">
                    Stock tracking off
                </div>
            @endif
        </td>

        <td class="px-4 py-3">
            @if ($isActive)
                <span
                    class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-green-600 text-white rounded">
                    Active
                </span>
            @elseif ($isInactive)
                <span
                    class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-gray-200 text-gray-600 rounded">
                    Inactive
                </span>
            @else
                <span
                    class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-yellow-500 text-white rounded">
                    Draft
                </span>
            @endif

            @if ((int) ($p->is_approved ?? 1) === 0)
                <div class="mt-1">
                    <span
                        class="inline-flex items-center px-2 py-0.5 text-[11px] font-medium bg-red-100 text-red-700 rounded">
                        Not approved
                    </span>
                </div>
            @endif
        </td>

        <td class="px-4 py-3 text-right">
            <div class="flex justify-end gap-2">
                <a href="{{ route('store-panel.products.show', $p->id) }}" class="p-2 hover:bg-gray-100 rounded" title="View">
                    👁
                </a>

                <a href="{{ route('store-panel.products.edit', $p->id) }}" class="p-2 hover:bg-gray-100 rounded" title="Edit">
                    ✎
                </a>

                <button type="button" class="p-2 text-red-600 hover:bg-red-50 rounded" data-delete
                    data-id="{{ $p->id }}" data-name="{{ e($p->name ?? 'Product') }}" title="Delete">
                    🗑
                </button>
            </div>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="13" class="px-4 py-6 text-center text-gray-500">
            No products found.
        </td>
    </tr>
@endforelse
