@extends('store-panel::layouts.app')

@php
    // Controller-first edit state with defensive fallbacks. These values live
    // outside @section/@push scopes so compiled Blade views cannot lose them.
    $isB2b = (bool) ($isB2b ?? \App\StorePanel\Helpers\storeConfigHelper::isB2b());
    $statusValue = (string) ($statusValue ?? ($product->status_text ?? ((bool) $product->status ? 'active' : 'inactive')));
    $statusValue = in_array($statusValue, ['active', 'inactive'], true)
        ? $statusValue
        : ((bool) $product->status ? 'active' : 'inactive');

    $manufacturedAtValue = (string) ($manufacturedAtValue ?? '');
    $expiryDateValue = (string) ($expiryDateValue ?? '');
    $affiliateExpiresAtValue = (string) ($affiliateExpiresAtValue ?? '');
    $availableTimeStartsValue = (string) ($availableTimeStartsValue ?? '00:00');
    $availableTimeEndsValue = (string) ($availableTimeEndsValue ?? '23:59');
    $currentImageUrl = $currentImageUrl ?? null;

    // Collection inputs are also normalized here so a stale route/controller
    // cache cannot turn a missing edit dependency into another Blade notice.
    $categories = $categories ?? collect();
    $units = $units ?? collect();
    $attributes = $attributes ?? collect();
    $addOns = $addOns ?? collect();
    $medicinForms = $medicinForms ?? collect();
    $generics = $generics ?? collect();

    $existingCategoryIdsRaw = is_array($existingCategoryIdsRaw ?? null) ? $existingCategoryIdsRaw : [];
    $selectedCategoryIds = is_array($selectedCategoryIds ?? null)
        ? array_values(array_unique(array_map('strval', $selectedCategoryIds)))
        : [];
    $existingAddOns = is_array($existingAddOns ?? null)
        ? array_values(array_unique(array_map('strval', $existingAddOns)))
        : [];
    $existingAttributes = is_array($existingAttributes ?? null)
        ? array_values(array_unique(array_map('strval', $existingAttributes)))
        : [];
    $existingChoiceOptions = is_array($existingChoiceOptions ?? null) ? $existingChoiceOptions : [];
    $existingVariations = is_array($existingVariations ?? null) ? $existingVariations : [];
    $existingFoodVariations = is_array($existingFoodVariations ?? null) ? $existingFoodVariations : [];
    $choiceMap = is_array($choiceMap ?? null) ? $choiceMap : [];
@endphp

@push('style')
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.css" rel="stylesheet">

    <style>
        .ts-wrapper.multi .ts-control {
            min-height: 42px;
            border: 1px solid #e5e7eb;
            border-radius: 0;
            padding: 6px 8px;
            box-shadow: none;
            background: #ffffff;
        }

        .ts-wrapper.focus .ts-control {
            border-color: #111827;
            box-shadow: none;
        }

        .ts-control .item {
            background: #14532d !important;
            color: #ffffff !important;
            border-radius: 4px;
            padding: 4px 8px !important;
            font-size: 13px;
            font-weight: 600;
        }

        .ts-control input {
            font-size: 14px;
        }

        .ts-dropdown {
            border: 1px solid #e5e7eb;
            border-radius: 0;
            box-shadow: 0 10px 25px rgba(15, 23, 42, .08);
        }

        .ts-dropdown .active {
            background: #f3f4f6;
            color: #111827;
        }
    </style>
@endpush

@section('content')

    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-2"></div>

        <div class="mx-auto space-y-6">
            <div class="flex items-center gap-4">
                <a href="{{ route('store-panel.products.index') }}"
                    class="inline-flex items-center justify-center h-10 w-10 border-2 border-gray-200 hover:bg-gray-50 transition-colors">
                    ←
                </a>

                <div>
                    <h1 class="text-3xl font-bold tracking-tight">Edit Product</h1>
                    <p class="text-gray-500">Update product for the logged-in vendor store.</p>
                </div>
            </div>

            <form id="productForm" enctype="multipart/form-data">
                @csrf

                <div class="grid gap-6 lg:grid-cols-2">

                    {{-- LEFT --}}
                    <div class="space-y-6">

                        {{-- Product Details --}}
                        <div class="border-2 border-gray-200 bg-white">
                            <div class="p-6 border-b border-gray-200">
                                <div class="flex items-start justify-between gap-4">
                                    <div>
                                        <h3 class="text-lg font-bold">Product Details</h3>
                                        <div class="text-xs text-gray-500 mt-1">
                                            Basic info, identity and description.
                                        </div>
                                    </div>

                                    <div class="text-right">
                                        <div class="text-xs text-gray-500">SKU</div>
                                        <div class="text-sm font-mono font-bold">{{ $product->sku }}</div>
                                    </div>
                                </div>
                            </div>

                            <div class="p-6 space-y-4">
                                <div class="space-y-2">
                                    <label class="text-sm font-medium">Product Name</label>
                                    <input name="name" id="nameInput" type="text"
                                        value="{{ old('name', $product->name) }}"
                                        placeholder="e.g. Rice Miniket"
                                        class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                    <p class="text-sm text-red-600 hidden" data-err="name"></p>
                                    <p class="text-xs text-gray-500">Slug is regenerated automatically from the product name.</p>
                                </div>

                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Categories</label>

                                        <select id="categoryMulti" multiple placeholder="Search and select categories...">
                                            @foreach ($categories as $c)
                                                <option value="{{ $c->id }}" @selected(in_array((string) $c->id, (array) ($selectedCategoryIds ?? []), true))>
                                                    {{ $c->name }}
                                                </option>
                                            @endforeach
                                        </select>

                                        <input type="hidden" name="category_id" id="category_id"
                                            value="{{ old('category_id', $product->category_id) }}">
                                        <input type="hidden" name="category_ids" id="category_ids_json"
                                            value='@json($existingCategoryIdsRaw ?? [])'>

                                        <p class="text-xs text-gray-500">
                                            Search and select one or more categories. Last selected category will be main category.
                                        </p>
                                        <p class="text-xs text-green-700 hidden" id="mainCategoryText"></p>

                                        <p class="text-sm text-red-600 hidden" data-err="category_id"></p>
                                        <p class="text-sm text-red-600 hidden" data-err="category_ids"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Product Unit</label>
                                        <select name="product_unit_id"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900 bg-white">
                                            <option value="">Default / None</option>
                                            @foreach ($units as $u)
                                                <option value="{{ $u->id }}" @selected((int) old('product_unit_id', $product->product_unit_id) === (int) $u->id)>
                                                    {{ $u->name }}{{ $u->short_name ? ' (' . $u->short_name . ')' : '' }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <p class="text-sm text-red-600 hidden" data-err="product_unit_id"></p>
                                    </div>
                                </div>

                                <div class="space-y-2">
                                    <label class="text-sm font-medium">Brand <span class="text-gray-400">(optional)</span></label>
                                    <select name="brand_id" class="w-full h-10 border-2 border-gray-200 px-3 bg-white focus:outline-none focus:border-gray-900">
                                        <option value="">No brand</option>
                                        @foreach (($brands ?? collect()) as $brand)
                                            <option value="{{ $brand->id }}" @selected((int) old('brand_id', $selectedBrandId ?? 0) === (int) $brand->id)>{{ $brand->name }}</option>
                                        @endforeach
                                    </select>
                                    <p class="text-sm text-red-600 hidden" data-err="brand_id"></p>
                                </div>

                                <div class="grid gap-4 sm:grid-cols-3">
                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Product Code</label>
                                        <input name="product_code" type="text"
                                            value="{{ old('product_code', $product->product_code) }}"
                                            placeholder="ITM-000001"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="product_code"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">SKU</label>
                                        <input name="sku" type="text"
                                            value="{{ old('sku', $product->sku) }}"
                                            placeholder="PRD-000001"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="sku"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Barcode</label>
                                        <input name="barcode" id="barcodeInput" type="text"
                                            value="{{ old('barcode', $product->barcode) }}"
                                            placeholder="Scan / type barcode"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="barcode"></p>
                                    </div>
                                </div>

                                <div class="space-y-2">
                                    <label class="text-sm font-medium">Description</label>
                                    <textarea name="description" placeholder="Product description..."
                                        class="w-full min-h-[100px] border-2 border-gray-200 p-3 focus:outline-none focus:border-gray-900 resize-none">{{ old('description', $product->description) }}</textarea>
                                    <p class="text-sm text-red-600 hidden" data-err="description"></p>
                                </div>
                            </div>
                        </div>

                        {{-- Real Add-ons / Attributes / Variations --}}
                        <div class="border-2 border-gray-200 bg-white">
                            <div class="p-6 border-b border-gray-200">
                                <h3 class="text-lg font-bold">Add-ons, Attributes & Variations</h3>
                                <p class="text-sm text-gray-500 mt-1">
                                    Auto generates AleefMart item format: add_ons, attributes, choice_options and variations.
                                </p>
                            </div>

                            <div class="p-6 space-y-6">

                                {{-- Add-ons --}}
                                <div class="space-y-3">
                                    <label class="text-sm font-bold">Add-ons</label>

                                    <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                                        @forelse ($addOns as $addon)
                                            <label class="flex items-center gap-2 border-2 border-gray-200 p-3 text-sm">
                                                <input type="checkbox"
                                                    class="addonCheck"
                                                    value="{{ $addon->id }}"
                                                    data-name="{{ e($addon->name) }}"
                                                    data-price="{{ $addon->price }}"
                                                    @checked(in_array((string) $addon->id, ($existingAddOns ?? []), true))>

                                                <span>
                                                    {{ $addon->name }}
                                                    <span class="text-xs text-gray-500">
                                                        ({{ number_format((float) $addon->price, 2) }})
                                                    </span>
                                                </span>
                                            </label>
                                        @empty
                                            <div class="text-sm text-gray-500">No add-ons found.</div>
                                        @endforelse
                                    </div>

                                    <input type="hidden" name="add_ons" id="add_ons_json" value='@json($existingAddOns ?? [])'>
                                    <p class="text-sm text-red-600 hidden" data-err="add_ons"></p>
                                </div>

                                {{-- Attributes --}}
                                <div class="space-y-3">
                                    <label class="text-sm font-bold">Attributes / Variation Options</label>

                                    <div class="space-y-3">
                                        @forelse ($attributes as $attr)
                                            @php
                                                $attrId = (string) $attr->id;
                                                $isChecked = in_array($attrId, ($existingAttributes ?? []), true);
                                                $attrOptions = ($choiceMap ?? [])[$attrId] ?? [];
                                            @endphp

                                            <div class="border-2 border-gray-200 p-3">
                                                <label class="flex items-center gap-2 text-sm font-semibold">
                                                    <input type="checkbox"
                                                        class="attrCheck"
                                                        value="{{ $attr->id }}"
                                                        data-title="{{ strtoupper($attr->name) }}"
                                                        @checked($isChecked)>
                                                    {{ $attr->name }}
                                                </label>

                                                <input type="text"
                                                    class="attrOptions mt-2 w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900"
                                                    data-attr-id="{{ $attr->id }}"
                                                    data-title="{{ strtoupper($attr->name) }}"
                                                    value="{{ implode(', ', $attrOptions) }}"
                                                    placeholder="Values comma separated, e.g. Red, White or S, M, L"
                                                    @disabled(! $isChecked)>
                                            </div>
                                        @empty
                                            <div class="text-sm text-gray-500">No attributes found.</div>
                                        @endforelse
                                    </div>

                                    <input type="hidden" name="attributes" id="attributes_json" value='@json($existingAttributes ?? [])'>
                                    <input type="hidden" name="choice_options" id="choice_options_json" value='@json($existingChoiceOptions ?? [])'>
                                    <input type="hidden" name="variations" id="variations_json" value='@json($existingVariations ?? [])'>
                                    <input type="hidden" name="food_variations" id="food_variations_json" value='@json($existingFoodVariations ?? [])'>

                                    <p class="text-sm text-red-600 hidden" data-err="attributes"></p>
                                    <p class="text-sm text-red-600 hidden" data-err="choice_options"></p>
                                    <p class="text-sm text-red-600 hidden" data-err="variations"></p>
                                    <p class="text-sm text-red-600 hidden" data-err="food_variations"></p>
                                </div>

                                {{-- Generated variation table --}}
                                <div class="space-y-3">
                                    <div class="flex items-center justify-between gap-3">
                                        <label class="text-sm font-bold">Generated Variations</label>

                                        <button type="button" id="btnGenerateVariations"
                                            class="h-9 px-4 bg-green-900 text-white text-sm font-semibold hover:bg-gray-800">
                                            Generate
                                        </button>
                                    </div>

                                    <div class="border-2 border-gray-200 overflow-x-auto">
                                        <table class="w-full text-xs">
                                            <thead class="bg-gray-100">
                                                <tr>
                                                    <th class="p-3 text-left min-w-[150px]">Variation</th>
                                                    <th class="p-3 text-right min-w-[110px]">Cost</th>
                                                    @if (($isB2b ?? false))
                                                        <th class="p-3 text-right min-w-[110px]">B2B</th>
                                                    @else
                                                        <th class="p-3 text-right min-w-[110px]">Retail</th>
                                                    @endif
                                                    <th class="p-3 text-right min-w-[110px]">Stock</th>
                                                </tr>
                                            </thead>

                                            <tbody id="variationTbody">
                                                @forelse (($existingVariations ?? []) as $variation)
                                                    @php
                                                        $variationType = (string) ($variation['type'] ?? '');
                                                        $variationCost = $variation['cost_price']
                                                            ?? $variation['buy_price']
                                                            ?? $product->cost_price
                                                            ?? $product->buy_price
                                                            ?? 0;
                                                        $variationRetail = $variation['retail_price']
                                                            ?? $variation['price']
                                                            ?? $product->retail_price
                                                            ?? $product->price
                                                            ?? 0;
                                                        $variationB2b = $variation['b2b_price']
                                                            ?? $product->b2b_price
                                                            ?? 0;
                                                        $variationStock = $variation['stock'] ?? 0;
                                                    @endphp
                                                    <tr data-type="{{ e($variationType) }}">
                                                        <td class="p-3 font-mono font-semibold">{{ $variationType }}</td>
                                                        <td class="p-3 text-right">
                                                            <input type="number" step="any" min="0" value="{{ $variationCost }}"
                                                                data-var-cost class="w-24 h-9 border-2 border-gray-200 px-2 text-right">
                                                        </td>
                                                        @if (($isB2b ?? false))
                                                            <td class="p-3 text-right">
                                                                <input type="number" step="any" min="0" value="{{ $variationB2b }}"
                                                                    data-var-b2b class="w-24 h-9 border-2 border-gray-200 px-2 text-right">
                                                                <input type="hidden" value="{{ $variationB2b }}" data-var-price>
                                                            </td>
                                                        @else
                                                            <td class="p-3 text-right">
                                                                <input type="number" step="any" min="0" value="{{ $variationRetail }}"
                                                                    data-var-price class="w-24 h-9 border-2 border-gray-200 px-2 text-right">
                                                                <input type="hidden" value="0" data-var-b2b>
                                                            </td>
                                                        @endif
                                                        <td class="p-3 text-right">
                                                            <input type="number" step="any" min="0" value="{{ $variationStock }}"
                                                                data-var-stock class="w-24 h-9 border-2 border-gray-200 px-2 text-right">
                                                        </td>
                                                    </tr>
                                                @empty
                                                    <tr>
                                                        <td colspan="4" class="p-5 text-center text-gray-500">
                                                            Select attributes and click Generate.
                                                        </td>
                                                    </tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>

                                    <div class="text-xs text-gray-500">
                                        Variation supports cost, retail, B2B and stock.
                                    </div>
                                </div>
                            </div>
                        </div>

{{-- Pricing --}}
                        <div class="border-2 border-gray-200 bg-white">
                            <div class="p-6 border-b border-gray-200">
                                <h3 class="text-lg font-bold">Pricing, Tax & Discount</h3>
                                <p class="text-sm text-gray-500 mt-1">Supports cost, retail, B2B, tax and discount.</p>
                            </div>

                            <div class="p-6 space-y-5">
                                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Cost / Buy Price</label>
                                        <input name="buy_price" id="buyPriceInput" type="number" step="any"
                                            value="{{ old('buy_price', $product->buy_price) }}"
                                            placeholder="0.00"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <input name="cost_price" id="costPriceInput" type="hidden" value="{{ old('cost_price', $product->cost_price ?? $product->buy_price) }}">
                                        <p class="text-sm text-red-600 hidden" data-err="buy_price"></p>
                                        <p class="text-sm text-red-600 hidden" data-err="cost_price"></p>
                                    </div>

                                    @if (!($isB2b ?? false))
                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Retail / Sell Price</label>
                                        <input name="sell_price" id="sellPriceInput" type="number" step="any"
                                            value="{{ old('sell_price', $product->retail_price ?? $product->sell_price) }}"
                                            placeholder="0.00"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <input name="retail_price" id="retailPriceInput" type="hidden" value="{{ old('retail_price', $product->retail_price ?? $product->sell_price) }}">
                                        <p class="text-sm text-red-600 hidden" data-err="sell_price"></p>
                                        <p class="text-sm text-red-600 hidden" data-err="retail_price"></p>
                                    </div>
                                    @else
                                        <input name="sell_price" id="sellPriceInput" type="hidden" value="{{ old('sell_price', $product->b2b_price ?? 0) }}">
                                        <input name="retail_price" id="retailPriceInput" type="hidden" value="{{ old('retail_price', $product->b2b_price ?? 0) }}">
                                    @endif

@if (($isB2b ?? false))
<div class="space-y-2">
                                        <label class="text-sm font-medium">B2B Selling Price</label>
                                        <input name="b2b_price" id="b2bPriceInput" type="number" step="any" value="{{ old('b2b_price', $product->b2b_price ?? 0) }}" placeholder="0.00"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="b2b_price"></p>
                                    </div>
@else
    <input name="b2b_price" id="b2bPriceInput" type="hidden" value="0">
@endif
</div>

                                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
<div class="space-y-2">
                                        <label class="text-sm font-medium">Affiliate Commission</label>
                                        <input name="affiliate_commission" id="affiliateCommissionInput" type="number" step="any" value="{{ old('affiliate_commission', $product->affiliate_commission ?? 0) }}" placeholder="0.00"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="affiliate_commission"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Affiliate Type</label>
                                        <select name="affiliate_commission_type" id="affiliateTypeInput"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900 bg-white">
                                            <option value="percent" @selected(old('affiliate_commission_type', $product->affiliate_commission_type ?? 'percent') === 'percent')>Percent</option>
                                            <option value="fixed" @selected(old('affiliate_commission_type', $product->affiliate_commission_type ?? 'percent') === 'fixed')>Fixed</option>
                                        </select>
                                        <p class="text-sm text-red-600 hidden" data-err="affiliate_commission_type"></p>
                                    </div>
</div>
<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Tax</label>
                                        <input name="tax" id="taxInput" type="number" step="any" min="0"
                                            value="{{ old('tax', $product->tax ?? 0) }}"
                                            placeholder="0.00"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="tax"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Tax Type</label>
                                        <select name="tax_type"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900 bg-white">
                                            <option value="percent" @selected(old('tax_type', $product->tax_type ?? 'percent') === 'percent')>Percent</option>
                                            <option value="amount" @selected(old('tax_type', $product->tax_type ?? 'percent') === 'amount')>Amount</option>
                                        </select>
                                        <p class="text-sm text-red-600 hidden" data-err="tax_type"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Taxable?</label>
                                        <select name="is_taxable"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900 bg-white">
                                            <option value="1" @selected((string) old('is_taxable', $product->is_taxable ?? 1) === '1')>Yes</option>
                                            <option value="0" @selected((string) old('is_taxable', $product->is_taxable ?? 1) === '0')>No</option>
                                        </select>
                                        <p class="text-sm text-red-600 hidden" data-err="is_taxable"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Discount</label>
                                        <input name="discount" type="number" step="any"
                                            value="{{ old('discount', $product->discount ?? 0) }}"
                                            placeholder="0.00"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="discount"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Discount Type</label>
                                        <select name="discount_type"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900 bg-white">
                                            <option value="percent" @selected(old('discount_type', $product->discount_type ?? 'percent') === 'percent')>Percent</option>
                                            <option value="amount" @selected(old('discount_type', $product->discount_type ?? 'percent') === 'amount')>Amount</option>
                                        </select>
                                        <p class="text-sm text-red-600 hidden" data-err="discount_type"></p>
                                    </div>
                                </div>
                            </div>
                        </div>

{{-- Stock --}}
                        <div class="border-2 border-gray-200 bg-white">
                            <div class="p-6 border-b border-gray-200">
                                <h3 class="text-lg font-bold">Stock</h3>
                            </div>

                            <div class="p-6 space-y-4">
                                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Initial Stock</label>
                                        <input name="stock" type="number" step="any"
                                            value="{{ old('stock', $product->stock) }}"
                                            placeholder="0"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="stock"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Min Stock</label>
                                        <input name="min_stock" type="number" step="any"
                                            value="{{ old('min_stock', $product->min_stock) }}"
                                            placeholder="0"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="min_stock"></p>
                                    </div>
<div class="space-y-2">
                                        <label class="text-sm font-medium">Track Stock</label>
                                        <select name="track_stock"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900 bg-white">
                                            <option value="1" @selected((string) old('track_stock', $product->track_stock ?? 1) === '1')>Yes</option>
                                            <option value="0" @selected((string) old('track_stock', $product->track_stock ?? 1) === '0')>No</option>
                                        </select>
                                        <p class="text-sm text-red-600 hidden" data-err="track_stock"></p>
                                    </div>

                                    @if (\App\StorePanel\Helpers\storeConfigHelper::moduleType() === 'restaurant')
                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Use Directly as Restaurant Menu</label>
                                        <select name="restaurant_direct_menu" class="w-full h-10 border-2 border-gray-200 px-3 bg-white">
                                            <option value="0" @selected(!(bool) old('restaurant_direct_menu', $product->restaurant_direct_menu ?? 0))>No — ingredient / stock product</option>
                                            <option value="1" @selected((bool) old('restaurant_direct_menu', $product->restaurant_direct_menu ?? 0))>Yes — direct menu item (drink / packed item)</option>
                                        </select>
                                        <p class="text-xs text-gray-500">Direct menu items appear in Restaurant POS and keep normal product stock tracking.</p>
                                    </div>
                                    @endif

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Max Cart Qty</label>
                                        <input name="maximum_cart_quantity" type="number"
                                            value="{{ old('maximum_cart_quantity', $product->maximum_cart_quantity) }}"
                                            placeholder="Optional"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="maximum_cart_quantity"></p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        @if (\App\StorePanel\Helpers\storeConfigHelper::supports('medicine_fields'))
                        {{-- Pharmacy / Batch --}}
                        <div class="border-2 border-gray-200 bg-white">
                            <div class="p-6 border-b border-gray-200">
                                <h3 class="text-lg font-bold">Medicine, Batch & Expiry</h3>
                            </div>

                            <div class="p-6 space-y-4">
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Medicine Form</label>
                                        <select name="medicin_form_id"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900 bg-white">
                                            <option value="">Select form</option>
                                            @foreach ($medicinForms as $form)
                                                <option value="{{ $form->id }}" @selected((int) old('medicin_form_id', $product->medicin_form_id) === (int) $form->id)>
                                                    {{ $form->name }}{{ $form->short_name ? ' (' . $form->short_name . ')' : '' }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <p class="text-sm text-red-600 hidden" data-err="medicin_form_id"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Generic</label>
                                        <select name="generic_id"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900 bg-white">
                                            <option value="">Select generic</option>
                                            @foreach ($generics as $generic)
                                                <option value="{{ $generic->id }}" @selected((int) old('generic_id', $product->generic_id) === (int) $generic->id)>
                                                    {{ $generic->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <p class="text-sm text-red-600 hidden" data-err="generic_id"></p>
                                    </div>
                                </div>

                                <div class="grid gap-4 sm:grid-cols-3">
                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Batch No</label>
                                        <input name="batch_no" type="text"
                                            value="{{ old('batch_no', $product->batch_no) }}"
                                            placeholder="Optional"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="batch_no"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">MFG Date</label>
                                        <input name="manufactured_at" type="date"
                                            value="{{ old('manufactured_at', $manufacturedAtValue) }}"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="manufactured_at"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Expiry Date</label>
                                        <input name="expiry_date" type="date"
                                            value="{{ old('expiry_date', $expiryDateValue) }}"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="expiry_date"></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        @endif
                    </div>

                    {{-- RIGHT --}}
                    <div class="space-y-6">

                        {{-- Status --}}
                        <div class="border-2 border-gray-200 bg-white">
                            <div class="p-6 border-b border-gray-200">
                                <h3 class="text-lg font-bold">Status & Flags</h3>
                            </div>

                            <div class="p-6 space-y-4">
                                <div class="space-y-2">
                                    <label class="text-sm font-medium">Status</label>
                                    <select name="status"
                                        class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900 bg-white">
                                        <option value="active" @selected(($statusValue ?? 'active') === 'active')>Active</option>
                                        <option value="inactive" @selected(($statusValue ?? 'active') === 'inactive')>Inactive</option>
                                    </select>
                                    <p class="text-sm text-red-600 hidden" data-err="status"></p>
                                </div>

                                <div class="grid gap-3 sm:grid-cols-2">
                                    <label class="flex items-center gap-2 text-sm">
                                        <input type="checkbox" name="is_approved" value="1" @checked((bool) old('is_approved', $product->is_approved ?? 1))>
                                        Approved
                                    </label>

                                    <label class="flex items-center gap-2 text-sm">
                                        <input type="checkbox" name="recommended" value="1" @checked((bool) old('recommended', $product->recommended ?? 0))>
                                        Recommended
                                    </label>

                                    <label class="flex items-center gap-2 text-sm">
                                        <input type="checkbox" name="organic" value="1" @checked((bool) old('organic', $product->organic ?? 0))>
                                        Organic
                                    </label>

                                    <label class="flex items-center gap-2 text-sm">
                                        <input type="checkbox" name="is_halal" value="1" @checked((bool) old('is_halal', $product->is_halal ?? 0))>
                                        Halal
                                    </label>

                                    <label class="flex items-center gap-2 text-sm">
                                        <input type="checkbox" name="veg" value="1" @checked((bool) old('veg', $product->veg ?? 0))>
                                        Veg
                                    </label>
                                </div>
                            </div>
                        </div>

                        {{-- Availability --}}
                        <div class="border-2 border-gray-200 bg-white">
                            <div class="p-6 border-b border-gray-200">
                                <h3 class="text-lg font-bold">Availability</h3>
                            </div>

                            <div class="p-6 space-y-4">
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Start Time</label>
                                        <input name="available_time_starts" type="time"
                                            value="{{ old('available_time_starts', $availableTimeStartsValue) }}"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="available_time_starts"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">End Time</label>
                                        <input name="available_time_ends" type="time"
                                            value="{{ old('available_time_ends', $availableTimeEndsValue) }}"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="available_time_ends"></p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Affiliate --}}
                        <div class="border-2 border-gray-200 bg-white">
                            <div class="p-6 border-b border-gray-200">
                                <h3 class="text-lg font-bold">Coin & Affiliate</h3>
                            </div>

                            <div class="p-6 space-y-4">
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Coin</label>
                                        <input name="coin" type="number"
                                            value="{{ old('coin', $product->coin ?? 0) }}"
                                            placeholder="0"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="coin"></p>
                                    </div>
</div>

                                <label class="flex items-center gap-2 text-sm">
                                    <input type="checkbox" name="is_affiliate" value="1" @checked((bool) old('is_affiliate', $product->is_affiliate ?? 0))>
                                    Enable Affiliate
                                </label>

                                <div class="space-y-2">
                                    <label class="text-sm font-medium">Commission Rate</label>
                                    <input name="affiliate_commission_rate" type="number" step="any"
                                        value="{{ old('affiliate_commission_rate', $product->affiliate_commission_rate ?? 0) }}"
                                        placeholder="0.00"
                                        class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                    <p class="text-sm text-red-600 hidden" data-err="affiliate_commission_rate"></p>
                                </div>

                                <div class="space-y-2">
                                    <label class="text-sm font-medium">Affiliate Type</label>
                                    <select name="affiliate_type"
                                        class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900 bg-white">
                                        <option value="discount" @selected(old('affiliate_type', $product->affiliate_type ?? 'discount') === 'discount')>Discount</option>
                                        <option value="flat" @selected(old('affiliate_type', $product->affiliate_type ?? 'discount') === 'flat')>Flat</option>
                                    </select>
                                    <p class="text-sm text-red-600 hidden" data-err="affiliate_type"></p>
                                </div>

                                <div class="space-y-2">
                                    <label class="text-sm font-medium">Affiliate Expiry</label>
                                    <input name="affiliate_expires_at" type="date"
                                        value="{{ old('affiliate_expires_at', $affiliateExpiresAtValue) }}"
                                        class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                    <p class="text-sm text-red-600 hidden" data-err="affiliate_expires_at"></p>
                                </div>
                            </div>
                        </div>

                        {{-- Image --}}
                        <div class="border-2 border-gray-200 bg-white">
                            <div class="p-6 border-b border-gray-200">
                                <h3 class="text-lg font-bold">Product Image</h3>
                            </div>

                            <div class="p-6 space-y-6">
                                <div class="space-y-2">
                                    <div class="border-2 border-gray-200 bg-gray-50 p-3">
                                        @if ($currentImageUrl)
                                            <img id="currentImg" src="{{ $currentImageUrl }}"
                                                class="w-full border border-gray-200 bg-white" alt="">

                                            <label class="flex items-center gap-2 text-sm text-gray-700 mt-3">
                                                <input type="checkbox" name="remove_image" value="1" id="removeImageChk">
                                                Remove current image
                                            </label>
                                        @else
                                            <div class="text-sm text-gray-500">No image uploaded.</div>
                                        @endif
                                    </div>

                                    <label
                                        class="mt-3 border-2 border-dashed border-gray-300 p-6 flex flex-col items-center justify-center text-center hover:bg-gray-50 transition-colors cursor-pointer">
                                        <input type="file" name="image" accept="image/*" class="hidden" id="imageInput">
                                        <div class="text-gray-400 mb-2">⬆</div>
                                        <span class="text-sm text-gray-500" id="imageText">Click to upload new image</span>
                                        <span class="text-xs text-gray-400 mt-1" id="imageHint">JPG, PNG, WEBP max 4MB</span>
                                    </label>

                                    <img id="previewImg" class="hidden w-full border border-gray-200 bg-white" alt="">
                                    <p class="text-sm text-red-600 hidden" data-err="image"></p>

                                    <div id="uploadWrap" class="hidden pt-3">
                                        <div class="flex items-center justify-between text-xs text-gray-600 mb-1">
                                            <span>Uploading...</span>
                                            <span class="font-mono" id="uploadPercent">0%</span>
                                        </div>
                                        <div class="h-2 border-2 border-gray-200 bg-white">
                                            <div id="uploadBar" class="h-full bg-green-900" style="width:0%"></div>
                                        </div>
                                    </div>
                                </div>

                                <button id="btnSave" type="submit"
                                    class="w-full h-12 bg-green-900 text-white font-bold hover:bg-gray-800 transition-colors inline-flex items-center justify-center gap-2">
                                    <span id="btnText">Update Product</span>

                                    <svg id="btnSpin" class="hidden animate-spin h-5 w-5 text-white"
                                        xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10"
                                            stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor"
                                            d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                    </svg>
                                </button>

                                <div class="text-xs text-gray-500">
                                    Tip: put cursor on <b>Barcode</b> and scan to fill fast.
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </form>
        </div>
    </div>
@endsection

@push('script')
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
    <script>
        (function() {
            $.ajaxSetup({
                headers: {
                    "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content")
                }
            });

            setTimeout(() => $("#barcodeInput").trigger("focus"), 200);

            function esc(s) {
                return (s || "").toString()
                    .replaceAll("&", "&amp;")
                    .replaceAll("<", "&lt;")
                    .replaceAll(">", "&gt;")
                    .replaceAll('"', "&quot;")
                    .replaceAll("'", "&#039;");
            }

            function toast(msg, type = "success") {
                const $c = $("#toastContainer");
                const base = "px-4 py-3 border-2 text-sm bg-white shadow";
                const color = type === "error" ? "border-red-200 text-red-700" : "border-green-200 text-green-700";

                const $t = $(`
                    <div class="${base} ${color} flex items-center justify-between gap-3">
                        <div>${esc(msg)}</div>
                        <button class="text-gray-500 hover:text-gray-900">✕</button>
                    </div>
                `);

                $t.find("button").on("click", () => $t.remove());
                $c.append($t);

                setTimeout(() => $t.fadeOut(200, () => $t.remove()), 2600);
            }

            function clearErrors() {
                $("[data-err]").addClass("hidden").text("");
            }

            function showErrors(errors) {
                clearErrors();

                let firstField = null;

                Object.keys(errors || {}).forEach(k => {
                    const baseKey = String(k).split(".")[0];
                    const $error = $(`[data-err="${k}"]`).length
                        ? $(`[data-err="${k}"]`)
                        : $(`[data-err="${baseKey}"]`);

                    $error.removeClass("hidden").text(errors[k][0]);

                    if (!firstField) {
                        firstField = document.querySelector(`[name="${baseKey}"]`);
                    }
                });

                if (firstField) {
                    firstField.focus({ preventScroll: true });
                    firstField.scrollIntoView({ behavior: "smooth", block: "center" });
                }
            }

            function setSubmitting(on) {
                $("#btnSave").prop("disabled", on).toggleClass("opacity-60", on);
                $("#btnSpin").toggleClass("hidden", !on);
                $("#btnText").text(on ? "Submitting..." : "Update Product");
            }

            function setProgress(pct) {
                const p = Math.max(0, Math.min(100, pct || 0));
                $("#uploadWrap").removeClass("hidden");
                $("#uploadPercent").text(`${p}%`);
                $("#uploadBar").css("width", `${p}%`);
            }

            function resetProgress() {
                $("#uploadWrap").addClass("hidden");
                $("#uploadPercent").text("0%");
                $("#uploadBar").css("width", "0%");
            }

            function selectedValues(selector) {
                return Array.from(document.querySelectorAll(selector))
                    .map(el => el.value)
                    .filter(v => v !== "");
            }

            function cleanOptions(text) {
                return (text || "")
                    .split(",")
                    .map(v => v.trim())
                    .filter(v => v.length > 0);
            }

            function cartesian(arrays) {
                return arrays.reduce((acc, curr) => {
                    const out = [];

                    acc.forEach(a => {
                        curr.forEach(c => {
                            out.push(a.concat([c]));
                        });
                    });

                    return out;
                }, [[]]);
            }

            let categorySelect = null;
            let mainCategoryId = String($("#category_id").val() || "");

            function getCategoryName(id) {
                const wanted = String(id ?? "");
                const option = Array.from(document.querySelectorAll("#categoryMulti option"))
                    .find(item => String(item.value) === wanted);

                return option ? option.textContent.trim() : wanted;
            }

            function syncCategories() {
                const selected = (
                    categorySelect
                        ? categorySelect.items
                        : selectedValues("#categoryMulti option:checked")
                ).map(String);

                if (selected.length === 0) {
                    mainCategoryId = "";
                    $("#category_id").val("");
                    $("#category_ids_json").val("");
                    $("#mainCategoryText").addClass("hidden").text("");
                    return;
                }

                if (!mainCategoryId || !selected.includes(mainCategoryId)) {
                    mainCategoryId = selected[selected.length - 1];
                }

                const ordered = [
                    mainCategoryId,
                    ...selected.filter(id => id !== mainCategoryId),
                ];

                const categoryJson = ordered.map((id, index) => ({
                    id: String(id),
                    position: index + 1
                }));

                $("#category_id").val(mainCategoryId);
                $("#category_ids_json").val(JSON.stringify(categoryJson));
                $("#mainCategoryText")
                    .removeClass("hidden")
                    .text("Main category: " + getCategoryName(mainCategoryId));
            }

            if (document.getElementById("categoryMulti") && typeof TomSelect !== "undefined") {
                const initialMainCategoryId = mainCategoryId;

                categorySelect = new TomSelect("#categoryMulti", {
                    plugins: ["remove_button"],
                    maxItems: null,
                    persist: false,
                    create: false,
                    hideSelected: true,
                    closeAfterSelect: false,
                    placeholder: "Search and select categories...",
                    onItemAdd: function(value) {
                        mainCategoryId = String(value);
                        syncCategories();
                    },
                    onItemRemove: function() {
                        syncCategories();
                    },
                    onChange: function() {
                        syncCategories();
                    }
                });

                if (initialMainCategoryId && categorySelect.items.map(String).includes(initialMainCategoryId)) {
                    mainCategoryId = initialMainCategoryId;
                }
            }

            function syncAddons() {
                const ids = selectedValues(".addonCheck:checked").map(String);
                $("#add_ons_json").val(JSON.stringify(ids));
            }

            function readAttributeData() {
                const attrs = [];
                const choiceOptions = [];
                const optionGroups = [];

                $(".attrCheck:checked").each(function() {
                    const id = String($(this).val());
                    const title = ($(this).data("title") || "").toString().toUpperCase();

                    const optionsInput = $(`.attrOptions[data-attr-id="${id}"]`);
                    const options = cleanOptions(optionsInput.val());

                    if (options.length > 0) {
                        attrs.push(id);

                        choiceOptions.push({
                            name: "choice_" + id,
                            title: title,
                            options: options
                        });

                        optionGroups.push(options);
                    }
                });

                return {
                    attrs,
                    choiceOptions,
                    optionGroups
                };
            }

            function existingVariationMap() {
                const map = {};

                $("#variationTbody tr[data-type]").each(function() {
                    const type = $(this).attr("data-type") || $(this).data("type");

                    map[type] = {
                        cost: $(this).find("[data-var-cost]").val(),
                        price: $(this).find("[data-var-price]").val(),
                        b2b: $(this).find("[data-var-b2b]").val(),
                        stock: $(this).find("[data-var-stock]").val()
                    };
                });

                return map;
            }

            function syncBasePriceHiddenInputs() {
                $("#costPriceInput").val($("#buyPriceInput").val() || 0);
                @if (($isB2b ?? false))
                $("#sellPriceInput, #retailPriceInput").val($("#b2bPriceInput").val() || 0);
                @else
                $("#retailPriceInput").val($("#sellPriceInput").val() || 0);
                @endif
            }

            function generateVariationRows() {
                const data = readAttributeData();
                const old = existingVariationMap();

                $("#attributes_json").val(JSON.stringify(data.attrs));
                $("#choice_options_json").val(JSON.stringify(data.choiceOptions));

                if (data.optionGroups.length === 0) {
                    $("#variations_json").val("[]");

                    $("#variationTbody").html(`
                        <tr>
                            <td colspan="4" class="p-5 text-center text-gray-500">
                                No variations selected.
                            </td>
                        </tr>
                    `);

                    return;
                }

                const baseCost = parseFloat($("#buyPriceInput").val() || 0);
                const basePrice = parseFloat($("#sellPriceInput").val() || 0);
                const baseB2b = parseFloat($("#b2bPriceInput").val() || 0);
                const baseStock = parseFloat($('[name="stock"]').val() || 0);

                const combos = cartesian(data.optionGroups);
                let rows = "";

                combos.forEach(combo => {
                    const type = combo.join("-");
                    const row = old[type] || {};

                    rows += `
                        <tr data-type="${esc(type)}">
                            <td class="p-3 font-mono font-semibold">${esc(type)}</td>
                            <td class="p-3 text-right"><input type="number" step="any" min="0" value="${row.cost ?? baseCost}" data-var-cost class="w-24 h-9 border-2 border-gray-200 px-2 text-right"></td>
                            @if (($isB2b ?? false))
                            <td class="p-3 text-right">
                                <input type="number" step="any" min="0" value="${row.b2b ?? baseB2b}" data-var-b2b class="w-24 h-9 border-2 border-gray-200 px-2 text-right">
                                <input type="hidden" value="${row.b2b ?? baseB2b}" data-var-price>
                            </td>
                            @else
                            <td class="p-3 text-right">
                                <input type="number" step="any" min="0" value="${row.price ?? basePrice}" data-var-price class="w-24 h-9 border-2 border-gray-200 px-2 text-right">
                                <input type="hidden" value="0" data-var-b2b>
                            </td>
                            @endif
                            <td class="p-3 text-right"><input type="number" step="any" min="0" value="${row.stock ?? baseStock}" data-var-stock class="w-24 h-9 border-2 border-gray-200 px-2 text-right"></td>
                        </tr>
                    `;
                });

                $("#variationTbody").html(rows);
                syncVariationsJson();
            }

            function syncVariationsJson() {
                const variations = [];

                $("#variationTbody tr[data-type]").each(function() {
                    const b2b = parseFloat($(this).find("[data-var-b2b]").val() || 0);
                    const retail = @json((bool) ($isB2b ?? false)) ? b2b : parseFloat($(this).find("[data-var-price]").val() || 0);

                    variations.push({
                        type: String($(this).attr("data-type") || $(this).data("type")),
                        cost_price: parseFloat($(this).find("[data-var-cost]").val() || 0),
                        buy_price: parseFloat($(this).find("[data-var-cost]").val() || 0),
                        price: retail,
                        retail_price: retail,
                        b2b_price: b2b,
                        stock: parseFloat($(this).find("[data-var-stock]").val() || 0)
                    });
                });

                $("#variations_json").val(JSON.stringify(variations));
            }

            

            

            function syncAllItemJson() {
                syncCategories();
                syncAddons();
                syncBasePriceHiddenInputs();

                if ($("#variationTbody tr[data-type]").length === 0) {
                    generateVariationRows();
                } else {
                    const data = readAttributeData();

                    $("#attributes_json").val(JSON.stringify(data.attrs));
                    $("#choice_options_json").val(JSON.stringify(data.choiceOptions));
                    syncVariationsJson();
                }

                if (!$("#food_variations_json").val()) {
                    $("#food_variations_json").val("[]");
                }
            }
            $(document).on("change", "#categoryMulti", function() {
                if (!categorySelect) {
                    syncCategories();
                }
            });
            $(document).on("change", ".addonCheck", syncAddons);

            $(document).on("change", ".attrCheck", function() {
                const id = $(this).val();
                const input = $(`.attrOptions[data-attr-id="${id}"]`);

                input.prop("disabled", !this.checked);

                if (!this.checked) {
                    input.val("");
                }

                generateVariationRows();
            });

            $(document).on("input", ".attrOptions", function() {
                generateVariationRows();
            });

            $(document).on("input change", "[data-var-cost], [data-var-price], [data-var-b2b], [data-var-stock]", function() {
                syncVariationsJson();
            });
$("#btnGenerateVariations").on("click", function() {
                generateVariationRows();
            });

            $("#buyPriceInput, #sellPriceInput, #b2bPriceInput, [name='stock']").on("input change", function() {
                syncBasePriceHiddenInputs();
                if ($("#variationTbody tr[data-type]").length > 0) {
                    generateVariationRows();
                }
            });

            syncBasePriceHiddenInputs();

            $("#imageInput").on("change", function() {
                const f = this.files?.[0];

                if (!f) {
                    $("#previewImg").addClass("hidden").attr("src", "");
                    $("#imageText").text("Click to upload new image");
                    $("#imageHint").text("JPG, PNG, WEBP max 4MB");
                    $("#currentImg").toggleClass("hidden", $("#removeImageChk").is(":checked"));
                    return;
                }

                const allowedTypes = ["image/jpeg", "image/png", "image/webp"];
                const maxBytes = 4 * 1024 * 1024;

                if (!allowedTypes.includes(f.type) || f.size > maxBytes) {
                    this.value = "";
                    toast("Image must be JPG, PNG or WEBP and no larger than 4MB.", "error");
                    return;
                }

                $("#removeImageChk").prop("checked", false);
                $("#currentImg").addClass("hidden");
                $("#imageText").text(f.name);

                const mb = (f.size / (1024 * 1024)).toFixed(2);
                $("#imageHint").text(`Selected: ${mb} MB`);

                const url = URL.createObjectURL(f);
                $("#previewImg").attr("src", url).removeClass("hidden");
            });

            $("#removeImageChk").on("change", function() {
                if (this.checked) {
                    $("#imageInput").val("");
                    $("#previewImg").addClass("hidden").attr("src", "");
                    $("#imageText").text("Click to upload new image");
                    $("#imageHint").text("JPG, PNG, WEBP max 4MB");
                    $("#currentImg").addClass("hidden");
                } else {
                    $("#currentImg").removeClass("hidden");
                }
            });

            let isSubmitting = false;

            $("#productForm").on("submit", function(e) {
                e.preventDefault();

                if (isSubmitting) return;

                clearErrors();
                resetProgress();

                syncAllItemJson();

                if (!$("#category_id").val()) {
                    showErrors({
                        category_id: ["Please select at least one category."]
                    });
                    toast("Please select at least one category", "error");
                    return;
                }

                const fd = new FormData(this);
                fd.set("_method", "PUT");

                isSubmitting = true;
                setSubmitting(true);

                $.ajax({
                        url: "{{ route('store-panel.products.update', $product->id) }}",
                        method: "POST",
                        data: fd,
                        processData: false,
                        contentType: false,
                        xhr: function() {
                            const xhr = new window.XMLHttpRequest();

                            xhr.upload.addEventListener("progress", function(evt) {
                                if (!evt.lengthComputable) return;

                                const percent = Math.round((evt.loaded / evt.total) * 100);
                                setProgress(percent);
                            }, false);

                            return xhr;
                        }
                    })
                    .done(res => {
                        if (!res?.ok) {
                            toast(res?.message || "Something went wrong", "error");
                            return;
                        }

                        setProgress(100);
                        toast(res.message || "Product updated");
                        window.location.href = res.redirect || "{{ route('store-panel.products.index') }}";
                    })
                    .fail(xhr => {
                        if (xhr.status === 422) {
                            showErrors(xhr.responseJSON.errors);
                            toast("Please fix the errors", "error");
                        } else {
                            toast(xhr.responseJSON?.message || "Request failed", "error");
                        }
                    })
                    .always(() => {
                        isSubmitting = false;
                        setSubmitting(false);
                        setTimeout(() => resetProgress(), 700);
                    });
            });

            syncCategories();
            syncAddons();
            syncBasePriceHiddenInputs();

            if ($("#variationTbody tr[data-type]").length > 0) {
                syncVariationsJson();
            } else {
                generateVariationRows();
            }
        })();
    </script>
@endpush
