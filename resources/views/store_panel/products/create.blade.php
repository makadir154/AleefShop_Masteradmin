@extends('store-panel::layouts.app')

@php($isB2b = (bool) ($isB2b ?? \App\StorePanel\Helpers\storeConfigHelper::isB2b()))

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
                    <h1 class="text-3xl font-bold tracking-tight">Add Product</h1>
                    <p class="text-gray-500">Create product for the logged-in vendor store.</p>
                </div>
            </div>

            <form id="productForm" enctype="multipart/form-data">
                <div class="grid gap-6 lg:grid-cols-2">

                    {{-- LEFT --}}
                    <div class="space-y-6">

                        {{-- Product Details --}}
                        <div class="border-2 border-gray-200 bg-white">
                            <div class="p-6 border-b border-gray-200">
                                <h3 class="text-lg font-bold">Product Details</h3>
                            </div>

                            <div class="p-6 space-y-4">
                                <div class="space-y-2">
                                    <label class="text-sm font-medium">Product Name</label>
                                    <input name="name" id="nameInput" type="text"
                                        placeholder="e.g. Rice Miniket"
                                        class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                    <p class="text-sm text-red-600 hidden" data-err="name"></p>
                                </div>

                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Categories</label>

                                        <select id="categoryMulti" multiple placeholder="Search and select categories...">
                                            @foreach ($categories as $c)
                                                <option value="{{ $c->id }}">{{ $c->name }}</option>
                                            @endforeach
                                        </select>

                                        <input type="hidden" name="category_id" id="category_id">
                                        <input type="hidden" name="category_ids" id="category_ids_json" value="">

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
                                            <option value="" selected>Default / None</option>

                                            @foreach ($units as $u)
                                                <option value="{{ $u->id }}">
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
                                            <option value="{{ $brand->id }}">{{ $brand->name }}</option>
                                        @endforeach
                                    </select>
                                    <p class="text-sm text-red-600 hidden" data-err="brand_id"></p>
                                </div>

                                <div class="grid gap-4 sm:grid-cols-3">
                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Product Code</label>
                                        <input name="product_code" type="text"
                                            placeholder="Auto e.g. ITM-000001"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="product_code"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">SKU</label>
                                        <input name="sku" type="text"
                                            placeholder="Auto e.g. PRD-000001"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="sku"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Barcode</label>
                                        <input name="barcode" id="barcodeInput" type="text"
                                            placeholder="Scan / type barcode"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="barcode"></p>
                                    </div>
                                </div>

                                <div class="space-y-2">
                                    <label class="text-sm font-medium">Description</label>
                                    <textarea name="description" placeholder="Product description..."
                                        class="w-full min-h-[100px] border-2 border-gray-200 p-3 focus:outline-none focus:border-gray-900 resize-none"></textarea>
                                    <p class="text-sm text-red-600 hidden" data-err="description"></p>
                                </div>
                            </div>
                        </div>

                        {{-- Add-ons / Attributes / Variations --}}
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
                                                    data-price="{{ $addon->price }}">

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

                                    <input type="hidden" name="add_ons" id="add_ons_json" value="[]">
                                    <p class="text-sm text-red-600 hidden" data-err="add_ons"></p>
                                </div>

                                {{-- Attributes --}}
                                <div class="space-y-3">
                                    <label class="text-sm font-bold">Attributes / Variation Options</label>

                                    <div class="space-y-3">
                                        @forelse ($attributes as $attr)
                                            <div class="border-2 border-gray-200 p-3">
                                                <label class="flex items-center gap-2 text-sm font-semibold">
                                                    <input type="checkbox"
                                                        class="attrCheck"
                                                        value="{{ $attr->id }}"
                                                        data-title="{{ strtoupper($attr->name) }}">
                                                    {{ $attr->name }}
                                                </label>

                                                <input type="text"
                                                    class="attrOptions mt-2 w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900"
                                                    data-attr-id="{{ $attr->id }}"
                                                    data-title="{{ strtoupper($attr->name) }}"
                                                    placeholder="Values comma separated, e.g. Red, White or S, M, L"
                                                    disabled>
                                            </div>
                                        @empty
                                            <div class="text-sm text-gray-500">No attributes found.</div>
                                        @endforelse
                                    </div>

                                    <input type="hidden" name="attributes" id="attributes_json" value="[]">
                                    <input type="hidden" name="choice_options" id="choice_options_json" value="[]">
                                    <input type="hidden" name="variations" id="variations_json" value="[]">
                                    <input type="hidden" name="food_variations" id="food_variations_json" value="[]">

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
                                                <tr>
                                                    <td colspan="4" class="p-5 text-center text-gray-500">
                                                        Select attributes and click Generate.
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="border-2 border-gray-200 bg-white">
                            <div class="p-6 border-b border-gray-200">
                                <h3 class="text-lg font-bold">Pricing, Tax & Discount</h3>
                                <p class="text-sm text-gray-500 mt-1">Supports cost, retail, B2B, tax and discount.</p>
                            </div>

                            <div class="p-6 space-y-5">
                                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Cost / Buy Price</label>
                                        <input name="buy_price" id="buyPriceInput" type="number" step="any" placeholder="0.00"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <input name="cost_price" id="costPriceInput" type="hidden">
                                        <p class="text-sm text-red-600 hidden" data-err="buy_price"></p>
                                        <p class="text-sm text-red-600 hidden" data-err="cost_price"></p>
                                    </div>

                                    @if (!($isB2b ?? false))
                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Retail / Sell Price</label>
                                        <input name="sell_price" id="sellPriceInput" type="number" step="any" placeholder="0.00"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <input name="retail_price" id="retailPriceInput" type="hidden">
                                        <p class="text-sm text-red-600 hidden" data-err="sell_price"></p>
                                        <p class="text-sm text-red-600 hidden" data-err="retail_price"></p>
                                    </div>
                                    @else
                                        <input name="sell_price" id="sellPriceInput" type="hidden" value="0">
                                        <input name="retail_price" id="retailPriceInput" type="hidden" value="0">
                                    @endif

                               {{--      <div class="space-y-2">
                                        <label class="text-sm font-medium">Currency</label>
                                        <input name="currency_code" type="text" maxlength="3"
                                            placeholder="Auto from store if blank"
                                            class="w-full h-10 border-2 border-gray-200 px-3 uppercase focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="currency_code"></p>
                                    </div> --}}
@if (($isB2b ?? false))
<div class="space-y-2">
                                        <label class="text-sm font-medium">B2B Selling Price</label>
                                        <input name="b2b_price" id="b2bPriceInput" type="number" step="any" placeholder="0.00"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="b2b_price"></p>
                                    </div>
@else
    <input name="b2b_price" id="b2bPriceInput" type="hidden" value="0">
@endif
</div>

{{--                                 <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
<div class="space-y-2">
                                        <label class="text-sm font-medium">Affiliate Commission</label>
                                        <input name="affiliate_commission" id="affiliateCommissionInput" type="number" step="any" placeholder="0.00"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="affiliate_commission"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Affiliate Type</label>
                                        <select name="affiliate_commission_type" id="affiliateTypeInput"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900 bg-white">
                                            <option value="percent" selected>Percent</option>
                                            <option value="fixed">Fixed</option>
                                        </select>
                                        <p class="text-sm text-red-600 hidden" data-err="affiliate_commission_type"></p>
                                    </div>
</div> --}}
<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Tax</label>
                                      {{--   <select name="tax" id="taxInput"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900 bg-white">
                                            <option value="0" selected>0%</option>
                                            <option value="5">5%</option>
                                            <option value="10">10%</option>
                                            <option value="15">15%</option>
                                        </select> --}}
                                        <input name="tax" id="taxInput" type="number" step="any" placeholder="0.00" class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="tax"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Tax Type</label>
                                        <select name="tax_type"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900 bg-white">
                                            <option value="percent" selected>Percent</option>
                                            <option value="amount">Amount</option>
                                        </select>
                                        <p class="text-sm text-red-600 hidden" data-err="tax_type"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Taxable?</label>
                                        <select name="is_taxable"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900 bg-white">
                                            <option value="1" selected>Yes</option>
                                            <option value="0">No</option>
                                        </select>
                                        <p class="text-sm text-red-600 hidden" data-err="is_taxable"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Discount Type</label>
                                        <select name="discount_type"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900 bg-white">
                                            <option value="percent" selected>Percent</option>
                                            <option value="amount">Amount</option>
                                        </select>
                                        <p class="text-sm text-red-600 hidden" data-err="discount_type"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Discount Amount</label>
                                        <input name="discount" type="number" step="any" placeholder="0.00"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="discount"></p>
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
                                        <input name="stock" type="number" step="any" placeholder="0"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="stock"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Min Stock</label>
                                        <input name="min_stock" type="number" step="any" placeholder="0"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="min_stock"></p>
                                    </div>
<div class="space-y-2">
                                        <label class="text-sm font-medium">Track Stock</label>
                                        <select name="track_stock"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900 bg-white">
                                            <option value="1" selected>Yes</option>
                                            <option value="0">No</option>
                                        </select>
                                        <p class="text-sm text-red-600 hidden" data-err="track_stock"></p>
                                    </div>

                                    @if (\App\StorePanel\Helpers\storeConfigHelper::moduleType() === 'restaurant')
                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Use Directly as Restaurant Menu</label>
                                        <select name="restaurant_direct_menu" class="w-full h-10 border-2 border-gray-200 px-3 bg-white">
                                            <option value="0" selected>No — ingredient / stock product</option>
                                            <option value="1">Yes — direct menu item (drink / packed item)</option>
                                        </select>
                                        <p class="text-xs text-gray-500">Direct menu items appear in Restaurant POS and keep normal product stock tracking.</p>
                                    </div>
                                    @endif

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Max Cart Qty</label>
                                        <input name="maximum_cart_quantity" type="number" placeholder="Optional"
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
                                                <option value="{{ $form->id }}">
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
                                                <option value="{{ $generic->id }}">{{ $generic->name }}</option>
                                            @endforeach
                                        </select>
                                        <p class="text-sm text-red-600 hidden" data-err="generic_id"></p>
                                    </div>
                                </div>

                                <div class="grid gap-4 sm:grid-cols-3">
                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Batch No</label>
                                        <input name="batch_no" type="text" placeholder="Optional"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="batch_no"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">MFG Date</label>
                                        <input name="manufactured_at" type="date"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="manufactured_at"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Expiry Date</label>
                                        <input name="expiry_date" type="date"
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
                                        <option value="active" selected>Active</option>
                                        <option value="inactive">Inactive</option>
                                    </select>
                                    <p class="text-sm text-red-600 hidden" data-err="status"></p>
                                </div>

                                <div class="grid gap-3 sm:grid-cols-2">
                                    <label class="flex items-center gap-2 text-sm">
                                        <input type="checkbox" name="is_approved" value="1" checked>
                                        Approved
                                    </label>

                                    <label class="flex items-center gap-2 text-sm">
                                        <input type="checkbox" name="recommended" value="1">
                                        Recommended
                                    </label>

                                    <label class="flex items-center gap-2 text-sm">
                                        <input type="checkbox" name="organic" value="1">
                                        Organic
                                    </label>

                                    <label class="flex items-center gap-2 text-sm">
                                        <input type="checkbox" name="is_halal" value="1">
                                        Halal
                                    </label>

                                    <label class="flex items-center gap-2 text-sm">
                                        <input type="checkbox" name="veg" value="1">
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
                                        <input name="available_time_starts" type="time" value="00:00"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="available_time_starts"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">End Time</label>
                                        <input name="available_time_ends" type="time" value="23:59"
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
                                        <input name="coin" type="number" placeholder="0"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="coin"></p>
                                    </div>
</div>

                                <label class="flex items-center gap-2 text-sm">
                                    <input type="checkbox" name="is_affiliate" value="1">
                                    Enable Affiliate
                                </label>

                                <div class="space-y-2">
                                    <label class="text-sm font-medium">Commission Rate</label>
                                    <input name="affiliate_commission_rate" type="number" step="any" placeholder="0.00"
                                        class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                    <p class="text-sm text-red-600 hidden" data-err="affiliate_commission_rate"></p>
                                </div>

                                <div class="space-y-2">
                                    <label class="text-sm font-medium">Affiliate Type</label>
                                    <select name="affiliate_type"
                                        class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900 bg-white">
                                        <option value="discount" selected>Percent</option>
                                        <option value="flat">Flat</option>
                                    </select>
                                    <p class="text-sm text-red-600 hidden" data-err="affiliate_type"></p>
                                </div>

                                <div class="space-y-2">
                                    <label class="text-sm font-medium">Affiliate Expiry</label>
                                    <input name="affiliate_expires_at" type="date"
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
                                    <label
                                        class="border-2 border-dashed border-gray-300 p-6 flex flex-col items-center justify-center text-center hover:bg-gray-50 transition-colors cursor-pointer">
                                        <input type="file" name="image" accept="image/*" class="hidden" id="imageInput">
                                        <div class="text-gray-400 mb-2">⬆</div>
                                        <span class="text-sm text-gray-500" id="imageText">Click to upload image</span>
                                        <span class="text-xs text-gray-400 mt-1" id="imageHint">JPG, PNG, WEBP max 4MB</span>
                                    </label>

                                    <img id="previewImg" class="hidden w-full border border-gray-200" alt="">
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
                                    <span id="btnText">Save Product</span>

                                    <svg id="btnSpin" class="hidden animate-spin h-5 w-5 text-white"
                                        xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10"
                                            stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor"
                                            d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                    </svg>
                                </button>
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

                Object.keys(errors || {}).forEach(k => {
                    $(`[data-err="${k}"]`).removeClass("hidden").text(errors[k][0]);
                });
            }

            function setSubmitting(on) {
                $("#btnSave").prop("disabled", on).toggleClass("opacity-60", on);
                $("#btnSpin").toggleClass("hidden", !on);
                $("#btnText").text(on ? "Submitting..." : "Save Product");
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
            let mainCategoryId = "";

            function getCategoryName(id) {
                const option = document.querySelector(`#categoryMulti option[value="${id}"]`);
                return option ? option.textContent.trim() : "";
            }

            function syncCategories() {
                const selected = categorySelect ? categorySelect.items : [];

                if (!selected.length) {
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
                    position: index + 1,
                }));

                $("#category_id").val(mainCategoryId);
                $("#category_ids_json").val(JSON.stringify(categoryJson));

                $("#mainCategoryText")
                    .removeClass("hidden")
                    .text("Main category: " + getCategoryName(mainCategoryId));
            }

            if (document.getElementById("categoryMulti")) {
                categorySelect = new TomSelect("#categoryMulti", {
                    plugins: ["remove_button"],
                    maxItems: null,
                    persist: false,
                    create: false,
                    hideSelected: true,
                    closeAfterSelect: false,
                    placeholder: "Search and select categories...",
                    onItemAdd: function(value) {
                        mainCategoryId = value;
                        syncCategories();
                    },
                    onItemRemove: function() {
                        syncCategories();
                    },
                    onChange: function() {
                        syncCategories();
                    }
                });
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
$(document).on("change", "#categoryMulti", syncCategories);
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
                    $("#previewImg").addClass("hidden");
                    $("#imageText").text("Click to upload image");
                    $("#imageHint").text("JPG, PNG, WEBP max 4MB");
                    return;
                }

                $("#imageText").text(f.name);

                const url = URL.createObjectURL(f);
                $("#previewImg").attr("src", url).removeClass("hidden");

                const mb = (f.size / (1024 * 1024)).toFixed(2);
                $("#imageHint").text(`Selected: ${mb} MB`);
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

                isSubmitting = true;
                setSubmitting(true);

                $.ajax({
                        url: "{{ route('store-panel.products.store') }}",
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
                        toast(res.message || "Product saved");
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
        })();
    </script>
@endpush
