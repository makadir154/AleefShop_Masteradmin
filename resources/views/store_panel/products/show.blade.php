@extends('store-panel::layouts.app')

@section('content')
    @php
        $money = function ($value, $currency = null) {
            $amount = number_format((float) ($value ?? 0), 2);
            return $currency ? strtoupper($currency) . ' ' . $amount : $amount;
        };

        $qty = function ($value) {
            return number_format((float) ($value ?? 0), 3);
        };

        $dateValue = function ($value) {
            if (!$value) {
                return '-';
            }

            try {
                return \Carbon\Carbon::parse($value)->format('Y-m-d');
            } catch (\Throwable $e) {
                return '-';
            }
        };

        $timeValue = function ($value) {
            if (!$value) {
                return '-';
            }

            return substr((string) $value, 0, 5);
        };

        $decodeJson = function ($value, $default = []) {
            if ($value === null || $value === '' || $value === []) {
                return $default;
            }

            if (is_array($value)) {
                return $value;
            }

            if (is_object($value)) {
                return json_decode(json_encode($value), true) ?: $default;
            }

            if (is_string($value)) {
                $decoded = json_decode($value, true);

                return json_last_error() === JSON_ERROR_NONE && is_array($decoded)
                    ? $decoded
                    : $default;
            }

            return $default;
        };

        $statusValue = (string) ($product->status ?? 'inactive');

        if ($statusValue === '1') {
            $statusValue = 'active';
        } elseif ($statusValue === '0') {
            $statusValue = 'inactive';
        }

        $statusBadge = function ($status) {
            return match ($status) {
                'active' => 'bg-green-600 text-white',
                'inactive' => 'bg-gray-200 text-gray-700',
                'draft' => 'bg-yellow-500 text-white',
                default => 'bg-gray-100 text-gray-700',
            };
        };

        $unitName = optional($product->unit)->unit
            ?? optional($product->unit)->short_name
            ?? optional($product->unit)->name
            ?? optional($product->productUnit)->unit
            ?? optional($product->productUnit)->short_name
            ?? optional($product->productUnit)->name
            ?? '-';

        $currency = $product->currency_code ?: null;

        /*
        |--------------------------------------------------------------------------
        | Price support
        |--------------------------------------------------------------------------
        | Your controller stores sell price in items.price.
        | Some old pages may still use sell_price, so both are supported.
        */
        $sellPrice = \App\StorePanel\Helpers\storeConfigHelper::isB2b()
            ? ($product->b2b_price ?? $product->price ?? 0)
            : ($product->price ?? $product->sell_price ?? 0);
        $effectivePrice = $product->effective_price ?? $sellPrice;

        /*
        |--------------------------------------------------------------------------
        | Image support
        |--------------------------------------------------------------------------
        | items.image = single filename
        | items.images = JSON array: [{"img":"filename.png","storage":"public"}]
        */
        $imagesArray = $decodeJson($product->images, []);
        $imageName = $product->image ?? null;

        if (!$imageName && isset($imagesArray[0]['img'])) {
            $imageName = $imagesArray[0]['img'];
        }

        $imageUrlFromName = function ($imageName) {
            if (!$imageName) {
                return null;
            }

            $imageName = ltrim((string) $imageName, '/');

            if (str_starts_with($imageName, 'http://') || str_starts_with($imageName, 'https://')) {
                return $imageName;
            }

            if (str_contains($imageName, '/')) {
                return asset($imageName);
            }

            return asset('products/' . $imageName);
        };

        $currentImageUrl = $imageUrlFromName($imageName);
        $currentVideoUrl = $imageUrlFromName($product->video ?? null);

        /*
        |--------------------------------------------------------------------------
        | Decode item JSON fields
        |--------------------------------------------------------------------------
        */
        $categoryIdsArray = $decodeJson($product->category_ids, []);
        $variationArray = $decodeJson($product->variations, []);
        $addOnArray = $decodeJson($product->add_ons, []);
        $attributeArray = $decodeJson($product->attributes, []);
        $choiceOptionArray = $decodeJson($product->choice_options, []);
        $foodVariationArray = $decodeJson($product->food_variations, []);

        /*
        |--------------------------------------------------------------------------
        | Resolve names for JSON IDs
        |--------------------------------------------------------------------------
        */
        $categoryIds = collect($categoryIdsArray)
            ->map(fn ($row) => is_array($row) ? ($row['id'] ?? null) : $row)
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $categoryNames = $categoryNames ?? collect();

        $addOnIds = collect($addOnArray)
            ->map(fn ($row) => is_array($row) ? ($row['id'] ?? null) : $row)
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $addOnModels = $addOnModels ?? collect();

        $attributeIds = collect($attributeArray)
            ->map(fn ($row) => is_array($row) ? ($row['id'] ?? null) : $row)
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $attributeNames = $attributeNames ?? collect();

        $yesNo = function ($value) {
            return (int) $value === 1 || $value === true ? 'Yes' : 'No';
        };

        $flagClass = function ($value) {
            return ((int) $value === 1 || $value === true)
                ? 'bg-green-100 text-green-800 border-green-200'
                : 'bg-gray-100 text-gray-600 border-gray-200';
        };
    @endphp

    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <div class="mx-auto space-y-6">

            {{-- Header --}}
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h1 class="text-3xl font-bold tracking-tight">Product Details</h1>
                    <p class="text-gray-500">
                        View product information, pricing, stock, options and movement history.
                    </p>
                </div>

                <div class="flex gap-2">
                    <a href="{{ route('store-panel.products.index') }}"
                        class="inline-flex items-center justify-center h-10 px-4 font-medium border-2 border-gray-200 hover:bg-gray-50">
                        ← Back
                    </a>

                    <a href="{{ route('store-panel.products.edit', $product->id) }}"
                        class="inline-flex items-center justify-center h-10 px-4 font-medium text-white bg-green-900 hover:bg-gray-800">
                        ✎ Edit
                    </a>
                </div>
            </div>

            {{-- Product Main Card --}}
            <div class="border-2 border-gray-200 bg-white">
                <div class="p-6 border-b border-gray-200 flex flex-col lg:flex-row gap-6">

                    {{-- Image --}}
                    <div class="w-full lg:w-[280px] shrink-0">
                        @if ($currentImageUrl)
                            <img src="{{ $currentImageUrl }}"
                                class="w-full h-[240px] object-cover border-2 border-gray-200 bg-white"
                                alt="{{ $product->name }}">
                        @else
                            <div
                                class="w-full h-[240px] border-2 border-gray-200 bg-gray-50 flex items-center justify-center text-gray-500">
                                No Image
                            </div>
                        @endif

                        @if ($currentVideoUrl)
                            <div class="mt-3">
                                <div class="text-xs font-semibold text-gray-700 mb-1">Product Video</div>
                                <video controls preload="metadata" class="w-full max-h-56 bg-black border border-gray-200">
                                    <source src="{{ $currentVideoUrl }}">
                                </video>
                            </div>
                        @endif
                        <div class="mt-3 border-2 border-gray-200 p-3 text-xs text-gray-600 space-y-1">
                            <div>
                                <span class="font-semibold text-gray-800">Image:</span>
                                {{ $imageName ?: '-' }}
                            </div>
                        </div>
                    </div>

                    {{-- Info --}}
                    <div class="flex-1">
                        <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4">
                            <div>
                                <div class="text-2xl font-bold text-gray-900">{{ $product->name }}</div>

                                <div class="text-sm text-gray-500 font-mono mt-1">
                                    SKU: {{ $product->sku ?? '-' }}
                                    • Code: {{ $product->product_code ?? '-' }}
                                    • Barcode: {{ $product->barcode ?? '-' }}
                                </div>

                                <div class="text-sm text-gray-500 mt-1">
                                    Slug: <span class="font-mono">{{ $product->slug ?: '-' }}</span>
                                </div>
                            </div>

                            <div class="flex flex-wrap gap-2">
                                <span class="inline-flex items-center px-3 h-9 text-sm font-semibold {{ $statusBadge($statusValue) }}">
                                    {{ ucfirst($statusValue) }}
                                </span>

                                @if ($product->is_approved)
                                    <span class="inline-flex items-center px-3 h-9 text-sm font-semibold bg-blue-100 text-blue-800 border border-blue-200">
                                        Approved
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-3 h-9 text-sm font-semibold bg-yellow-100 text-yellow-800 border border-yellow-200">
                                        Pending Approval
                                    </span>
                                @endif
                            </div>
                        </div>

                        {{-- Basic Cards --}}
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-6">
                            <div class="border-2 border-gray-200 p-4">
                                <div class="text-xs text-gray-500">Main Category</div>
                                <div class="font-semibold text-gray-900">
                                    {{ optional($product->category)->name ?? ($categoryNames[$product->category_id] ?? '-') }}
                                </div>
                            </div>

                            <div class="border-2 border-gray-200 p-4">
                                <div class="text-xs text-gray-500">Unit</div>
                                <div class="font-semibold text-gray-900">{{ $unitName }}</div>
                            </div>

                            <div class="border-2 border-gray-200 p-4">
                                <div class="text-xs text-gray-500">Currency</div>
                                <div class="font-semibold text-gray-900">
                                    {{ $product->currency_code ?: '-' }}
                                </div>
                            </div>

                            <div class="border-2 border-gray-200 p-4">
                                <div class="text-xs text-gray-500">Cost / Buy Price</div>
                                <div class="font-semibold text-gray-900 font-mono">
                                    {{ $money($product->cost_price ?? $product->buy_price, $currency) }}
                                </div>
                            </div>

                            <div class="border-2 border-gray-200 p-4">
                                <div class="text-xs text-gray-500">{{ \App\StorePanel\Helpers\storeConfigHelper::isB2b() ? 'B2B Price' : 'Retail Price' }}</div>
                                <div class="font-semibold text-gray-900 font-mono">
                                    {{ $money($sellPrice, $currency) }}
                                </div>
                            </div>

                            <div class="border-2 border-gray-200 p-4">
                                <div class="text-xs text-gray-500">Point</div>
                                <div class="font-semibold text-gray-900 font-mono">{{ number_format((float) ((float) ($product->point ?? 0) > 0 ? $product->point : ($product->coin ?? 0)), 3) }}</div>
                            </div>

                            <div class="border-2 border-gray-200 p-4">
                                <div class="text-xs text-gray-500">Discount</div>
                                <div class="font-semibold text-gray-900 font-mono">
                                    {{ number_format((float) ($product->discount ?? 0), 2) }}
                                    <span class="text-xs text-gray-500">({{ $product->discount_type ?? 'percent' }})</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>


            {{-- Summary Cards --}}
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="border-2 border-gray-200 bg-white p-5">
                    <div class="text-xs text-gray-500">Opening Stock</div>
                    <div class="text-2xl font-bold font-mono">{{ $qty($openingStock ?? $product->stock) }}</div>
                </div>

                <div class="border-2 border-gray-200 bg-white p-5">
                    <div class="text-xs text-gray-500">Total In</div>
                    <div class="text-2xl font-bold font-mono text-green-700">{{ $qty($totalIn) }}</div>
                </div>

                <div class="border-2 border-gray-200 bg-white p-5">
                    <div class="text-xs text-gray-500">Total Out</div>
                    <div class="text-2xl font-bold font-mono text-red-700">{{ $qty($totalOut) }}</div>
                </div>

                <div class="border-2 border-gray-200 bg-white p-5">
                    <div class="text-xs text-gray-500">Current Stock</div>
                    <div class="text-2xl font-bold font-mono text-gray-900">{{ $qty($currentStock) }}</div>

                    @if ((float) $currentStock <= (float) ($product->min_stock ?? 0) && $product->track_stock)
                        <div class="mt-2 text-xs font-semibold text-red-700">Low stock</div>
                    @endif
                </div>
            </div>

            {{-- Product Options --}}
            <div class="border-2 border-gray-200 bg-white">
                <div class="p-5 border-b border-gray-200">
                    <h3 class="text-lg font-bold">Product Options</h3>
                    <p class="text-sm text-gray-500 mt-1">
                        Categories, variations, add-ons and attributes are shown as normal readable lists.
                    </p>
                </div>

                <div class="p-5 space-y-6">

                    {{-- Categories --}}
                    <div>
                        <div class="font-bold text-gray-900 mb-3">Categories</div>

                        @if (count(($categoryIdsArray) ?? []))
                            <div class="flex flex-wrap gap-2">
                                @foreach ($categoryIdsArray as $row)
                                    @php
                                        $catId = is_array($row) ? ($row['id'] ?? null) : $row;
                                        $position = is_array($row) ? ($row['position'] ?? $loop->iteration) : $loop->iteration;
                                        $catName = $categoryNames[(int) $catId] ?? '-';
                                        $isMain = (string) $catId === (string) $product->category_id || (int) $position === 1;
                                    @endphp

                                    <span class="inline-flex items-center gap-2 px-3 py-2 text-sm border
                                        {{ $isMain ? 'bg-green-100 text-green-800 border-green-200' : 'bg-gray-100 text-gray-700 border-gray-200' }}">
                                        <span class="font-semibold">{{ $catName }}</span>
                                        <span class="text-xs opacity-75">Position {{ $position }}</span>

                                        @if ($isMain)
                                            <span class="text-[10px] uppercase font-bold">Main</span>
                                        @endif
                                    </span>
                                @endforeach
                            </div>
                        @elseif ($product->category_id)
                            <div class="flex flex-wrap gap-2">
                                <span class="inline-flex items-center gap-2 px-3 py-2 text-sm border bg-green-100 text-green-800 border-green-200">
                                    <span class="font-semibold">{{ optional($product->category)->name ?? '-' }}</span>
                                    <span class="text-[10px] uppercase font-bold">Main</span>
                                </span>
                            </div>
                        @else
                            <div class="border border-gray-200 p-4 text-sm text-gray-500">
                                No categories selected.
                            </div>
                        @endif
                    </div>

                    {{-- Variations --}}
                    <div>
                        <div class="font-bold text-gray-900 mb-3">Variations</div>

                        @if (count(($variationArray) ?? []))
                            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                                @foreach ($variationArray as $variation)
                                    <div class="border border-gray-200 p-4">
                                        @if (!empty($variation['image']))
                                            <img src="{{ $imageUrlFromName($variation['image']) }}"
                                                class="w-full h-32 object-cover border border-gray-200 mb-3"
                                                alt="{{ $variation['type'] ?? 'Variation' }}">
                                        @endif
                                        <div class="font-bold text-gray-900 font-mono">
                                            {{ $variation['type'] ?? $variation['name'] ?? '-' }}
                                        </div>

                                        <div class="mt-3 grid grid-cols-2 gap-3 text-sm">
                                            <div>
                                                <div class="text-xs text-gray-500">Price</div>
                                                <div class="font-semibold font-mono">
                                                    {{ $money($variation['price'] ?? 0, $currency) }}
                                                </div>
                                            </div>

                                            <div>
                                                <div class="text-xs text-gray-500">Stock</div>
                                                <div class="font-semibold font-mono">
                                                    {{ $qty($variation['stock'] ?? 0) }}
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="border border-gray-200 p-4 text-sm text-gray-500">
                                No variations selected.
                            </div>
                        @endif
                    </div>

                    {{-- Add-ons --}}
                    <div>
                        <div class="font-bold text-gray-900 mb-3">Add-ons</div>

                        @if ($addOnIds->count())
                            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                                @foreach ($addOnIds as $addonId)
                                    @php
                                        $addon = $addOnModels[$addonId] ?? null;
                                    @endphp

                                    <div class="border border-gray-200 p-4">
                                        <div class="font-semibold text-gray-900">
                                            {{ $addon?->name ?? ('Add-on #' . $addonId) }}
                                        </div>

                                        <div class="mt-1 text-sm text-gray-500">
                                            ID: <span class="font-mono">{{ $addonId }}</span>
                                        </div>

                                        <div class="mt-2 font-mono font-semibold">
                                            {{ $addon ? $money($addon->price, $currency) : '-' }}
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="border border-gray-200 p-4 text-sm text-gray-500">
                                No add-ons selected.
                            </div>
                        @endif
                    </div>

                    {{-- Attributes and Choice Options --}}
                    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
                        <div>
                            <div class="font-bold text-gray-900 mb-3">Attributes</div>

                            <div class="border border-gray-200 p-4 min-h-[80px]">
                                @forelse ($attributeIds as $attributeId)
                                    <span class="inline-flex items-center px-3 py-1 mr-2 mb-2 text-sm bg-gray-100 text-gray-800 border border-gray-200">
                                        {{ $attributeNames[$attributeId] ?? ('Attribute #' . $attributeId) }}
                                    </span>
                                @empty
                                    <div class="text-sm text-gray-500">No attributes selected.</div>
                                @endforelse
                            </div>
                        </div>

                        <div>
                            <div class="font-bold text-gray-900 mb-3">Choice Options</div>

                            <div class="border border-gray-200 p-4 min-h-[80px] space-y-3">
                                @forelse ($choiceOptionArray as $option)
                                    @php
                                        $title = $option['title'] ?? $option['name'] ?? 'Option';
                                        $options = $option['options'] ?? [];
                                    @endphp

                                    <div>
                                        <div class="text-sm font-semibold text-gray-900 mb-1">{{ $title }}</div>

                                        <div class="flex flex-wrap gap-2">
                                            @forelse ($options as $value)
                                                <span class="inline-flex px-2.5 py-1 text-xs bg-green-50 text-green-800 border border-green-200">
                                                    {{ $value }}
                                                </span>
                                            @empty
                                                <span class="text-xs text-gray-500">No values</span>
                                            @endforelse
                                        </div>
                                    </div>
                                @empty
                                    <div class="text-sm text-gray-500">No choice options selected.</div>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    {{-- Food Variations --}}
                    <div>
                        <div class="font-bold text-gray-900 mb-3">Food Variations</div>

                        @if (count(($foodVariationArray) ?? []))
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                @foreach ($foodVariationArray as $fv)
                                    @php
                                        $fvValues = $fv['values'] ?? $fv['options'] ?? [];
                                    @endphp

                                    <div class="border border-gray-200 p-4">
                                        <div class="font-semibold text-gray-900">
                                            {{ $fv['name'] ?? $fv['title'] ?? '-' }}
                                        </div>

                                        <div class="mt-1 text-sm text-gray-500">
                                            Type: {{ $fv['type'] ?? '-' }}
                                            • Required: {{ !empty($fv['required']) ? 'Yes' : 'No' }}
                                        </div>

                                        <div class="mt-3 flex flex-wrap gap-2">
                                            @forelse ($fvValues as $value)
                                                <span class="inline-flex px-2 py-0.5 text-xs bg-gray-100 text-gray-800 border border-gray-200">
                                                    {{ is_array($value) ? ($value['label'] ?? $value['option_name'] ?? $value['name'] ?? '-') : $value }}
                                                </span>
                                            @empty
                                                <span class="text-xs text-gray-500">No values</span>
                                            @endforelse
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="border border-gray-200 p-4 text-sm text-gray-500">
                                No food variations selected.
                            </div>
                        @endif
                    </div>

                    {{-- Images --}}
                    <div>
                        <div class="font-bold text-gray-900 mb-3">Images</div>

                        @if ($imagesArray)
                            <div class="grid grid-cols-2 md:grid-cols-4 xl:grid-cols-6 gap-4">
                                @foreach ($imagesArray as $imgRow)
                                    @php
                                        $imgName = is_array($imgRow) ? ($imgRow['img'] ?? null) : $imgRow;
                                        $imgUrl = $imageUrlFromName($imgName);
                                    @endphp

                                    <div class="border border-gray-200 p-2">
                                        @if ($imgUrl)
                                            <img src="{{ $imgUrl }}" class="w-full h-24 object-cover border border-gray-100" alt="">
                                        @else
                                            <div class="w-full h-24 bg-gray-50 flex items-center justify-center text-xs text-gray-500">
                                                No image
                                            </div>
                                        @endif

                                        <div class="mt-2 text-[11px] text-gray-500 break-all">
                                            {{ $imgName ?: '-' }}
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="border border-gray-200 p-4 text-sm text-gray-500">
                                No extra images selected.
                            </div>
                        @endif
                    </div>
                </div>
            </div>


            {{-- Detailed Information --}}
            <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">

                {{-- Pricing / Tax --}}
                <div class="border-2 border-gray-200 bg-white">
                    <div class="p-5 border-b border-gray-200">
                        <h3 class="text-lg font-bold">Pricing, Tax & Discount</h3>
                    </div>

                    <div class="p-5 grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="border border-gray-200 p-3">
                            <div class="text-xs text-gray-500">Currency</div>
                            <div class="font-semibold">{{ $product->currency_code ?: '-' }}</div>
                        </div>

                        <div class="border border-gray-200 p-3">
                            <div class="text-xs text-gray-500">Tax</div>
                            <div class="font-semibold font-mono">
                                {{ number_format((float) ($product->tax ?? 0), 2) }}
                                <span class="text-xs text-gray-500">({{ $product->tax_type ?? 'percent' }})</span>
                            </div>
                        </div>

                        <div class="border border-gray-200 p-3">
                            <div class="text-xs text-gray-500">Taxable</div>
                            <div class="font-semibold">{{ $yesNo($product->is_taxable) }}</div>
                        </div>

                        <div class="border border-gray-200 p-3">
                            <div class="text-xs text-gray-500">Effective Price</div>
                            <div class="font-semibold font-mono">
                                {{ $money($effectivePrice, $currency) }}
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Stock / Unit --}}
                <div class="border-2 border-gray-200 bg-white">
                    <div class="p-5 border-b border-gray-200">
                        <h3 class="text-lg font-bold">Stock & Unit</h3>
                    </div>

                    <div class="p-5 grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="border border-gray-200 p-3">
                            <div class="text-xs text-gray-500">Stock Tracking</div>
                            <div class="font-semibold">{{ $product->track_stock ? 'Enabled' : 'Disabled' }}</div>
                        </div>

                        <div class="border border-gray-200 p-3">
                            <div class="text-xs text-gray-500">Min Stock</div>
                            <div class="font-semibold font-mono">{{ $qty($product->min_stock) }}</div>
                        </div>

                        <div class="border border-gray-200 p-3">
                            <div class="text-xs text-gray-500">Maximum Cart Quantity</div>
                            <div class="font-semibold font-mono">{{ $product->maximum_cart_quantity ?: '-' }}</div>
                        </div>

                        <div class="border border-gray-200 p-3">
                            <div class="text-xs text-gray-500">Unit ID</div>
                            <div class="font-semibold font-mono">{{ $product->unit_id ?: '-' }}</div>
                        </div>
                    </div>
                </div>

                {{-- Flags --}}
                <div class="border-2 border-gray-200 bg-white">
                    <div class="p-5 border-b border-gray-200">
                        <h3 class="text-lg font-bold">Flags</h3>
                    </div>

                    <div class="p-5 flex flex-wrap gap-2">
                        <span class="px-3 py-1 border text-sm {{ $flagClass($product->recommended) }}">
                            Recommended: {{ $yesNo($product->recommended) }}
                        </span>

                        <span class="px-3 py-1 border text-sm {{ $flagClass($product->organic) }}">
                            Organic: {{ $yesNo($product->organic) }}
                        </span>

                        <span class="px-3 py-1 border text-sm {{ $flagClass($product->is_halal) }}">
                            Halal: {{ $yesNo($product->is_halal) }}
                        </span>

                        <span class="px-3 py-1 border text-sm {{ $flagClass($product->veg) }}">
                            Veg: {{ $yesNo($product->veg) }}
                        </span>
                    </div>
                </div>

                @if (\App\StorePanel\Helpers\storeConfigHelper::supports('medicine_fields'))
                {{-- Medicine / Batch: pharmacy stores only --}}
                <div class="border-2 border-gray-200 bg-white">
                    <div class="p-5 border-b border-gray-200">
                        <h3 class="text-lg font-bold">Medicine, Batch & Expiry</h3>
                    </div>

                    <div class="p-5 grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="border border-gray-200 p-3">
                            <div class="text-xs text-gray-500">Medicine Form</div>
                            <div class="font-semibold">
                                {{ optional($product->medicinForm)->name ?? '-' }}
                            </div>
                        </div>

                        <div class="border border-gray-200 p-3">
                            <div class="text-xs text-gray-500">Generic</div>
                            <div class="font-semibold">
                                {{ optional($product->generic)->name ?? '-' }}
                            </div>
                        </div>

                        <div class="border border-gray-200 p-3">
                            <div class="text-xs text-gray-500">Batch No</div>
                            <div class="font-semibold font-mono">{{ $product->batch_no ?: '-' }}</div>
                        </div>

                        <div class="border border-gray-200 p-3">
                            <div class="text-xs text-gray-500">MFG Date</div>
                            <div class="font-semibold font-mono">{{ $dateValue($product->manufactured_at) }}</div>
                        </div>

                        <div class="border border-gray-200 p-3">
                            <div class="text-xs text-gray-500">Expiry Date</div>
                            <div class="font-semibold font-mono">{{ $dateValue($product->expiry_date) }}</div>
                        </div>
                    </div>
                </div>
                @endif

                {{-- Availability / Rating --}}
                <div class="border-2 border-gray-200 bg-white">
                    <div class="p-5 border-b border-gray-200">
                        <h3 class="text-lg font-bold">Availability & Rating</h3>
                    </div>

                    <div class="p-5 grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="border border-gray-200 p-3">
                            <div class="text-xs text-gray-500">Available Start</div>
                            <div class="font-semibold font-mono">{{ $timeValue($product->available_time_starts) }}</div>
                        </div>

                        <div class="border border-gray-200 p-3">
                            <div class="text-xs text-gray-500">Available End</div>
                            <div class="font-semibold font-mono">{{ $timeValue($product->available_time_ends) }}</div>
                        </div>

                        <div class="border border-gray-200 p-3">
                            <div class="text-xs text-gray-500">Order Count</div>
                            <div class="font-semibold font-mono">{{ $product->order_count ?? 0 }}</div>
                        </div>

                        <div class="border border-gray-200 p-3">
                            <div class="text-xs text-gray-500">Average Rating</div>
                            <div class="font-semibold font-mono">
                                {{ number_format((float) ($product->avg_rating ?? 0), 2) }}
                                / {{ $product->rating_count ?? 0 }} ratings
                            </div>
                        </div>
                    </div>
                </div>

                            </div>

            {{-- Description --}}
            <div class="border-2 border-gray-200 bg-white">
                <div class="p-5 border-b border-gray-200">
                    <h3 class="text-lg font-bold">Description</h3>
                </div>

                <div class="p-5 text-gray-800 whitespace-pre-line">
                    {{ $product->description ?: '—' }}
                </div>
            </div>


            {{-- Stock Movement History --}}
            <div class="border-2 border-gray-200 bg-white">
                <div class="p-6 border-b border-gray-200 flex items-center justify-between">
                    <div>
                        <div class="text-xl font-bold text-gray-900">Stock History</div>
                        <div class="text-sm text-gray-500">
                            All in/out movements for this product. Opening source is excluded from total in/out summary.
                        </div>
                    </div>
                </div>

                <div class="p-6">
                    <div class="border-2 border-gray-200 overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-gray-100 text-gray-900">
                                <tr>
                                    <th class="px-4 py-3 font-bold">Date</th>
                                    <th class="px-4 py-3 font-bold">Type</th>
                                    <th class="px-4 py-3 font-bold text-right">Qty</th>
                                    <th class="px-4 py-3 font-bold">Source</th>
                                    <th class="px-4 py-3 font-bold">Note</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-gray-200">
                                @forelse($history as $m)
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-4 py-3 font-mono text-xs text-gray-700">
                                            {{ \Carbon\Carbon::parse($m->date)->format('Y-m-d') }}
                                        </td>

                                        <td class="px-4 py-3">
                                            @if($m->type === 'in')
                                                <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-semibold bg-green-100 text-green-800 border border-green-200">
                                                    IN
                                                </span>
                                            @else
                                                <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-semibold bg-red-100 text-red-800 border border-red-200">
                                                    OUT
                                                </span>
                                            @endif
                                        </td>

                                        <td class="px-4 py-3 font-mono font-semibold text-right">
                                            {{ $qty($m->quantity) }}
                                        </td>

                                        <td class="px-4 py-3">
                                            <div class="text-gray-900">
                                                {{ $m->source ? strtoupper($m->source) : '-' }}

                                                @if($m->source_id)
                                                    <span class="text-xs text-gray-500 font-mono">
                                                        #{{ $m->source_id }}
                                                    </span>
                                                @endif
                                            </div>
                                        </td>

                                        <td class="px-4 py-3 text-gray-700">
                                            {{ $m->note ?: '—' }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-4 py-6 text-center text-gray-500">
                                            No stock movements found.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">
                        {{ $history->links() }}
                    </div>
                </div>
            </div>

        </div>
    </div>
@endsection
