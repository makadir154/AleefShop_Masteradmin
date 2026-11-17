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

        .variation-builder .attr-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 12px;
        }

        @media (min-width: 768px) {
            .variation-builder .attr-grid {
                grid-template-columns: 1fr 1fr;
            }
        }

        @media (min-width: 1100px) {
            .variation-builder .attr-grid {
                grid-template-columns: repeat(4, minmax(0, 1fr));
            }
        }

        .variation-builder .attr-card {
            border: 1px solid #d7e1e3;
            background: #fff;
            padding: 12px;
        }

        .variation-builder .attr-card label {
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 0 0 8px !important;
            color: #111827 !important;
            font-size: 13px !important;
            font-weight: 700 !important;
            line-height: 1.4 !important;
        }

        .variation-builder .attrOptions {
            width: 100% !important;
            height: 38px !important;
            min-height: 38px !important;
            max-height: none !important;
            padding: 8px 10px !important;
            font-size: 13px !important;
            line-height: 20px !important;
            color: #111827 !important;
        }

        .variation-builder .attrOptions::placeholder {
            color: #6b7280;
            opacity: 1;
        }

        .variation-table-wrap {
            width: 100%;
            max-width: 100%;
            overflow-x: auto;
            border: 1px solid #d7e1e3;
            background: #fff;
        }

        #productForm .variation-table {
            width: 100%;
            min-width: 680px;
            table-layout: fixed;
            border-collapse: collapse;
            font-size: 13px !important;
        }

        #productForm .variation-table col.col-name { width: 240px; }
        #productForm .variation-table col.col-num { width: 120px; }
        #productForm .variation-table col.col-image { width: 185px; }
        #productForm .variation-table col.col-act { width: 90px; }

        #productForm .variation-table th,
        #productForm .variation-table td {
            padding: 6px 8px !important;
            vertical-align: middle !important;
            text-align: left !important;
            white-space: nowrap !important;
            word-break: normal !important;
            overflow-wrap: normal !important;
            line-height: 1.3 !important;
        }

        #productForm .variation-table thead th {
            background: #eef6f5 !important;
            color: #163f3d !important;
            font-size: 12px !important;
            font-weight: 700 !important;
        }

        #productForm .variation-table .is-num,
        #productForm .variation-table th.col-num {
            text-align: right !important;
        }

        #productForm .variation-table .var-name {
            color: #111827;
            font-weight: 700;
            white-space: nowrap !important;
            word-break: normal !important;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        #productForm .variation-table .var-input {
            width: 100% !important;
            height: 34px !important;
            min-height: 34px !important;
            max-height: 34px !important;
            padding: 4px 8px !important;
            font-size: 13px !important;
            line-height: 20px !important;
            text-align: right !important;
            color: #111827 !important;
            background: #fff !important;
        }

        #productForm .variation-table .var-action {
            text-align: center !important;
        }

        #productForm .variation-table button.var-remove {
            width: auto !important;
            height: 30px !important;
            min-height: 30px !important;
            max-height: 30px !important;
            padding: 0 10px !important;
            border: 1px solid #fecaca !important;
            background: #fff !important;
            color: #b91c1c !important;
            font-size: 12px !important;
            font-weight: 700 !important;
            line-height: 28px !important;
        }

        #productForm .variation-table .variation-empty td {
            text-align: center !important;
            color: #6b7280;
            padding: 8px 10px !important;
        }

        .product-page,
        .app-main > .flex-1.product-page { padding: 10px 12px !important; }
        .product-page > .mx-auto { display: flex; flex-direction: column; gap: 10px; }
        .product-page h1 { font-size: 20px; line-height: 1.2; }
        .product-head {
            position: sticky;
            top: -10px;
            z-index: 30;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin: -10px -12px 0;
            padding: 8px 12px;
            background: #f5f7f8;
            border-bottom: 1px solid #e2e8ea;
        }
        .product-head #btnSave { min-width: 130px; padding: 0 16px !important; }
        #productForm .product-layout {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(280px, 320px);
            gap: 10px;
            align-items: start;
        }
        #productForm .product-layout > .product-span {
            grid-column: 1 / -1;
            min-width: 0;
        }
        #productForm .product-layout > div {
            display: flex;
            flex-direction: column;
            gap: 10px;
            min-width: 0;
        }
        #productForm .product-layout > div > * { margin-top: 0 !important; }
        #productForm .border-2 > .p-6,
        #productForm .p-6 { padding: 8px 10px !important; }
        #productForm .space-y-2 > :not([hidden]) ~ :not([hidden]),
        #productForm .space-y-3 > :not([hidden]) ~ :not([hidden]),
        #productForm .space-y-4 > :not([hidden]) ~ :not([hidden]),
        #productForm .space-y-5 > :not([hidden]) ~ :not([hidden]),
        #productForm .space-y-6 > :not([hidden]) ~ :not([hidden]) { margin-top: 6px !important; }
        #productForm .gap-4, #productForm .gap-3, #productForm .gap-6 { gap: 8px !important; }
        #productForm h3 { font-size: 14px; line-height: 1.2; }
        #productForm label { font-size: 12px; }
        #productForm .h-10 { height: 32px; }
        #productForm textarea { min-height: 68px; }
        #productForm label.border-dashed { padding: 10px !important; }
        #productForm .affiliate-fields.is-off label { opacity: .55; }
        #productForm .affiliate-fields :disabled { background: #f3f4f6 !important; cursor: not-allowed; }
        @media (max-width: 1024px) {
            #productForm .product-layout { grid-template-columns: 1fr; }
        }
    </style>
@endpush

@section('content')
    <div class="flex-1 overflow-auto product-page">
        <div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-2"></div>

        <div class="mx-auto">
            <div class="product-head">
                <div class="flex items-center gap-2">
                    <a href="{{ route('store-panel.products.index') }}"
                        class="inline-flex items-center justify-center h-8 w-8 border border-gray-200 hover:bg-gray-50 transition-colors">
                        ←
                    </a>

                    <h1 class="font-bold tracking-tight">Add Product</h1>
                </div>

                <button id="btnSave" type="submit" form="productForm"
                    class="inline-flex items-center justify-center gap-2 bg-green-900 text-white font-bold">
                    <span id="btnText">Save Product</span>

                    <svg id="btnSpin" class="hidden animate-spin h-4 w-4 text-white"
                        xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10"
                            stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor"
                            d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                    </svg>
                </button>
            </div>

            <form id="productForm" enctype="multipart/form-data">
                <div class="product-layout">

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
                                <h3 class="text-lg font-bold">Point & Affiliate</h3>
                            </div>

                            <div class="p-6 space-y-4">
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Point</label>
                                        <input name="point" type="number" step="0.001" min="0" placeholder="0"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="point"></p>
                                    </div>
                                </div>

                                <label class="flex items-center gap-2 text-sm">
                                    <input type="checkbox" name="is_affiliate" value="1" id="isAffiliateChk">
                                    Enable Affiliate
                                </label>

                                <div id="affiliateFields" class="affiliate-fields is-off space-y-3">
                                    <div class="grid gap-3 grid-cols-2">
                                        <div class="space-y-2">
                                            <label class="text-sm font-medium">Commission Rate</label>
                                            <input name="affiliate_commission_rate" type="number" step="any" min="0" placeholder="0.00" disabled
                                                class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                            <p class="text-sm text-red-600 hidden" data-err="affiliate_commission_rate"></p>
                                        </div>

                                        <div class="space-y-2">
                                            <label class="text-sm font-medium">Affiliate Type</label>
                                            <select name="affiliate_type" data-no-search disabled
                                                class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900 bg-white">
                                                <option value="discount" selected>Percent</option>
                                                <option value="flat">Flat</option>
                                            </select>
                                            <p class="text-sm text-red-600 hidden" data-err="affiliate_type"></p>
                                        </div>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Affiliate Expiry</label>
                                        <input name="affiliate_expires_at" type="date" disabled
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="affiliate_expires_at"></p>
                                    </div>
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

                                    <div class="mt-3 space-y-2 border-t border-gray-200 pt-3">
                                        <label for="videoInput" class="block text-sm font-semibold text-gray-800">Product Video</label>
                                        <input type="file" id="videoInput" name="video" accept=".mp4,.webm,.mov,video/mp4,video/webm,video/quicktime"
                                            class="block w-full text-sm border border-gray-300 p-2">
                                        <span class="text-xs text-gray-500" id="videoHint">MP4, WEBM or MOV · maximum 50 MB</span>
                                        <video id="videoPreview" controls preload="metadata" class="hidden w-full max-h-64 border border-gray-200 bg-black"></video>
                                        <p class="text-sm text-red-600 hidden" data-err="video"></p>
                                    </div>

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
                            </div>
                        </div>
                    </div>

                
                        {{-- Add-ons / Attributes / Variations --}}
                        <div class="variation-builder product-span border-2 border-gray-200 bg-white">
                            <div class="p-6 border-b border-gray-200 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <h3 class="text-lg font-bold">Add-ons, Attributes & Variations</h3>
                                    <p class="text-sm text-gray-500 mt-1">
                                        Check an attribute, type comma-separated values, and the variation list updates immediately.
                                    </p>
                                </div>
                                <button type="button" id="btnGenerateVariations"
                                    class="h-9 px-4 bg-green-900 text-white text-sm font-semibold hover:bg-gray-800 shrink-0">
                                    Generate
                                </button>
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
                                    <div>
                                        <label class="text-sm font-bold">Attributes / Variation Options</label>
                                        <p class="text-xs text-gray-500 mt-1">Example: Red, White or S, M, L</p>
                                    </div>

                                    <div class="attr-grid">
                                        @forelse ($attributes as $attr)
                                            <div class="attr-card">
                                                <label>
                                                    <input type="checkbox"
                                                        class="attrCheck"
                                                        value="{{ $attr->id }}"
                                                        data-title="{{ $attr->name }}">
                                                    <span>{{ $attr->name }}</span>
                                                </label>

                                                <input type="text"
                                                    class="attrOptions w-full border-2 border-gray-200 focus:outline-none focus:border-gray-900"
                                                    data-attr-id="{{ $attr->id }}"
                                                    data-title="{{ $attr->name }}"
                                                    placeholder="Comma-separated values"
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
                                    <p class="text-sm text-red-600 hidden" data-err="variation_images"></p>
                                    <p class="text-sm text-red-600 hidden" data-err="food_variations"></p>
                                </div>

                                {{-- Generated variation table --}}
                                <div class="space-y-3">
                                    <label class="text-sm font-bold">Generated Variations</label>

                                    <div class="variation-table-wrap">
                                        <table class="variation-table" data-no-auto-sl="1" data-no-sl="1">
                                            <colgroup>
                                                <col class="col-name">
                                                <col class="col-num">
                                                <col class="col-num">
                                                <col class="col-num">
                                                <col class="col-image">
                                                <col class="col-act">
                                            </colgroup>
                                            <thead>
                                                <tr>
                                                    <th class="col-name">Variation</th>
                                                    <th class="col-num">Cost</th>
                                                    @if (($isB2b ?? false))
                                                        <th class="col-num">B2B</th>
                                                    @else
                                                        <th class="col-num">Retail</th>
                                                    @endif
                                                    <th class="col-num">Stock</th>
                                                    <th class="col-image">Image (optional)</th>
                                                    <th class="col-act">Action</th>
                                                </tr>
                                            </thead>

                                            <tbody id="variationTbody">
                                                <tr class="variation-empty">
                                                    <td colspan="5">
                                                        Select attributes and enter values.
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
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

            const removedVariations = new Set();
            const variationFiles = new Map();
            const variationColspan = 6;
            const originalVariationImages = {};
            $("#variationTbody tr[data-type]").each(function() {
                originalVariationImages[String($(this).attr("data-type") || "")] =
                    String($(this).find("[data-var-image]").val() || "");
            });

            function variationImageUrl(image) {
                if (!image) return "";
                if (/^https?:\/\//i.test(image)) return image;
                const path = String(image).replace(/^\/+/, "");
                return path.includes("/")
                    ? @json(asset('/')) + path
                    : @json(asset('products')) + "/" + encodeURIComponent(path);
            }

            function variationImageCell(image, type) {
                const selectedFile = variationFiles.get(type);
                const url = selectedFile ? URL.createObjectURL(selectedFile) : variationImageUrl(image);
                return `<td class="var-image">
                    <input type="hidden" data-var-image value="${esc(String(image || ""))}">
                    <div class="flex items-center gap-2">
                        <img data-var-preview src="${esc(url)}" alt="Variation" class="${url ? "" : "hidden"} h-10 w-10 border object-cover">
                        
                        <label class="cursor-pointer border border-gray-300 px-2 py-1 text-xs whitespace-nowrap">
                            Upload<input type="file" accept="image/jpeg,image/png,image/webp" class="var-image-input hidden">
                        </label>
                    </div>
                </td>`;
            }


            function variationEmptyRow(message) {
                return `<tr class="variation-empty"><td colspan="${variationColspan}">${esc(message)}</td></tr>`;
            }

            function readAttributeData() {
                const attrs = [];
                const choiceOptions = [];
                const optionGroups = [];

                $(".attrCheck:checked").each(function() {
                    const id = String($(this).val());
                    const title = ($(this).attr("data-title") || "").toString().trim().toUpperCase();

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

            function collectVariationRows() {
                const rows = [];

                $("#variationTbody tr[data-type]").each(function() {
                    rows.push({
                        type: String($(this).attr("data-type") || ""),
                        cost: $(this).find("[data-var-cost]").val(),
                        price: $(this).find("[data-var-price]").val(),
                        b2b: $(this).find("[data-var-b2b]").val(),
                        stock: $(this).find("[data-var-stock]").val(),
                        image: String($(this).find("[data-var-image]").val() || "")
                    });
                });

                return rows;
            }

            function variationValue(saved, key, fallback) {
                if (!saved || saved[key] === undefined || saved[key] === null || saved[key] === "") {
                    return fallback;
                }

                return saved[key];
            }

            function syncBasePriceHiddenInputs() {
                $("#costPriceInput").val($("#buyPriceInput").val() || 0);
                @if (($isB2b ?? false))
                $("#sellPriceInput, #retailPriceInput").val($("#b2bPriceInput").val() || 0);
                @else
                $("#retailPriceInput").val($("#sellPriceInput").val() || 0);
                @endif
            }

            function generateVariationRows(options) {
                if (options && options.restoreRemoved) {
                    removedVariations.clear();
                }

                const data = readAttributeData();
                const previous = collectVariationRows();
                const previousByType = {};

                previous.forEach(function(row) {
                    previousByType[row.type] = row;
                });

                $("#attributes_json").val(JSON.stringify(data.attrs));
                $("#choice_options_json").val(JSON.stringify(data.choiceOptions));

                if (data.optionGroups.length === 0) {
                    removedVariations.clear();
                    $("#variations_json").val("[]");
                    $("#variationTbody").html(variationEmptyRow("Select attributes and enter values."));
                    return;
                }

                const baseCost = parseFloat($("#buyPriceInput").val() || 0);
                const basePrice = parseFloat($("#sellPriceInput").val() || 0);
                const baseB2b = parseFloat($("#b2bPriceInput").val() || 0);
                const baseStock = parseFloat($('[name="stock"]').val() || 0);
                const comboTypes = cartesian(data.optionGroups).map(function(combo) {
                    return combo.join("-");
                });

                Array.from(removedVariations).forEach(function(type) {
                    if (!comboTypes.includes(type)) {
                        removedVariations.delete(type);
                    }
                });

                const visibleTypes = comboTypes.filter(function(type) {
                    return !removedVariations.has(type);
                });

                if (!visibleTypes.length) {
                    $("#variations_json").val("[]");
                    $("#variationTbody").html(variationEmptyRow("All variations removed. Click Generate to restore them."));
                    return;
                }

                const sameShape = removedVariations.size === 0 && previous.length === comboTypes.length;
                let rows = "";

                visibleTypes.forEach(function(type, index) {
                    const saved = previousByType[type] || (sameShape ? previous[index] : null);
                    const cost = variationValue(saved, "cost", baseCost);
                    const price = variationValue(saved, "price", basePrice);
                    const b2b = variationValue(saved, "b2b", baseB2b);
                    const stock = variationValue(saved, "stock", baseStock);
                    const image = saved ? saved.image : (originalVariationImages[type] || "");

                    rows += `
                        <tr data-type="${esc(type)}">
                            <td class="var-name">${esc(type)}</td>
                            <td class="is-num"><input type="number" step="any" min="0" value="${esc(String(cost))}" data-var-cost class="var-input"></td>
                            @if (($isB2b ?? false))
                            <td class="is-num">
                                <input type="number" step="any" min="0" value="${esc(String(b2b))}" data-var-b2b class="var-input">
                                <input type="hidden" value="${esc(String(b2b))}" data-var-price>
                            </td>
                            @else
                            <td class="is-num">
                                <input type="number" step="any" min="0" value="${esc(String(price))}" data-var-price class="var-input">
                                <input type="hidden" value="0" data-var-b2b>
                            </td>
                            @endif
                            <td class="is-num"><input type="number" step="any" min="0" value="${esc(String(stock))}" data-var-stock class="var-input"></td>
                            ${variationImageCell(image, type)}
                            <td class="var-action"><button type="button" class="var-remove">Remove</button></td>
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
                        type: String($(this).attr("data-type") || ""),
                        cost_price: parseFloat($(this).find("[data-var-cost]").val() || 0),
                        buy_price: parseFloat($(this).find("[data-var-cost]").val() || 0),
                        price: retail,
                        retail_price: retail,
                        b2b_price: b2b,
                        stock: parseFloat($(this).find("[data-var-stock]").val() || 0),
                        image: String($(this).find("[data-var-image]").val() || "")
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

            $(document).on("click", ".var-remove", function() {
                const type = String($(this).closest("tr").attr("data-type") || "");

                if (type) {
                    removedVariations.add(type);
                    variationFiles.delete(type);
                }

                generateVariationRows();
            });

            $(document).on("change", ".var-image-input", function() {
                const file = this.files && this.files[0];
                const row = $(this).closest("tr[data-type]");
                const type = String(row.attr("data-type") || "");
                if (!file || !type) return;
                if (!["image/jpeg", "image/png", "image/webp"].includes(file.type) || file.size > 4 * 1024 * 1024) {
                    this.value = "";
                    toast("Variation image must be JPG, PNG or WEBP and at most 4 MB.", "error");
                    return;
                }
                variationFiles.set(type, file);
                row.find("[data-var-preview]").attr("src", URL.createObjectURL(file)).removeClass("hidden");
                row.find("[data-var-no-image]").addClass("hidden");
                syncVariationsJson();
            });

            $(document).on("input change", "[data-var-cost], [data-var-price], [data-var-b2b], [data-var-stock]", function() {
                syncVariationsJson();
            });

            $("#btnGenerateVariations").on("click", function() {
                generateVariationRows({ restoreRemoved: true });
            });

            $("#buyPriceInput, #sellPriceInput, #b2bPriceInput, [name='stock']").on("input change", function() {
                syncBasePriceHiddenInputs();
            });

            syncBasePriceHiddenInputs();

            function syncAffiliateFields() {
                const on = $("#isAffiliateChk").is(":checked");
                $("#affiliateFields").toggleClass("is-off", !on);
                $("#affiliateFields :input").prop("disabled", !on);
            }

            $("#isAffiliateChk").on("change", syncAffiliateFields);
            syncAffiliateFields();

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

            // Some browsers report MOV as application/octet-stream (or leave MIME empty).
            // Check the file extension as well as known video MIME types.
            let videoPreviewUrl = null;
            const clearVideoPreview = () => {
                if (videoPreviewUrl) URL.revokeObjectURL(videoPreviewUrl);
                videoPreviewUrl = null;
                $("#videoPreview").addClass("hidden").removeAttr("src");
            };
            $("#videoInput").on("change", function() {
                const file = this.files && this.files[0];
                clearVideoPreview();
                if (!file) return;

                const ext = (file.name.split(".").pop() || "").toLowerCase();
                const supportedExtensions = ["mp4", "webm", "mov"];
                if (!supportedExtensions.includes(ext) || file.size > 50 * 1024 * 1024 || file.size === 0) {
                    this.value = "";
                    $("#videoHint").text("MP4, WEBM or MOV · maximum 50 MB");
                    toast("Select a non-empty MP4, WEBM or MOV video up to 50 MB.", "error");
                    return;
                }
                $("#videoHint").text(file.name + " · " + (file.size / (1024 * 1024)).toFixed(1) + " MB");
                videoPreviewUrl = URL.createObjectURL(file);
                $("#videoPreview").attr("src", videoPreviewUrl).removeClass("hidden");
                $("#removeVideoChk").prop("checked", false);
                $("#currentVideo").addClass("hidden");
            });
            $("#removeVideoChk").on("change", function() {
                if (this.checked) {
                    $("#videoInput").val("");
                    clearVideoPreview();
                    $("#videoHint").text("MP4, WEBM or MOV · maximum 50 MB");
                    $("#currentVideo").addClass("hidden");
                } else {
                    $("#currentVideo").removeClass("hidden");
                }
            });

            let isSubmitting = false;

            $("#productForm").on("submit", async function(e) {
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
                $("#variationTbody tr[data-type]").each(function(index) {
                    const file = variationFiles.get(String($(this).attr("data-type") || ""));
                    if (file) fd.append(`variation_images[${index}]`, file);
                });

                isSubmitting = true;
                setSubmitting(true);

                // Transfer video separately in small pieces. A normal multipart POST
                // may exceed upload_max_filesize even for a 6 MB mobile video.
                const videoFile = $("#videoInput")[0]?.files?.[0];
                if (videoFile) {
                    try {
                        const size = 512 * 1024;
                        const total = Math.ceil(videoFile.size / size);
                        const ext = (videoFile.name.split(".").pop() || "").toLowerCase();
                        let token = "";
                        for (let index = 0; index < total; index++) {
                            const chunkFd = new FormData();
                            chunkFd.append("_token", fd.get("_token"));
                            chunkFd.append("chunk", videoFile.slice(index * size, Math.min((index + 1) * size, videoFile.size)), "chunk.bin");
                            chunkFd.append("index", index);
                            chunkFd.append("total", total);
                            chunkFd.append("file_size", videoFile.size);
                            chunkFd.append("extension", ext);
                            if (token) chunkFd.append("upload_token", token);
                            const response = await fetch("{{ route('store-panel.products.video_chunk') }}", {
                                method: "POST", body: chunkFd,
                                headers: { "Accept": "application/json", "X-Requested-With": "XMLHttpRequest" },
                                credentials: "same-origin"
                            });
                            const result = await response.json().catch(() => ({}));
                            if (!response.ok || !result.ok) {
                                throw new Error(result.errors?.video?.[0] || result.errors?.chunk?.[0]
                                    || result.message || `Video chunk ${index + 1} failed (HTTP ${response.status}).`);
                            }
                            token = result.token;
                            setProgress(Math.round(((index + 1) / total) * 90));
                        }
                        fd.delete("video");
                        fd.set("video_upload_token", token);
                    } catch (error) {
                        toast(error.message || "Video upload failed. Please try again.", "error");
                        isSubmitting = false;
                        setSubmitting(false);
                        resetProgress();
                        return;
                    }
                }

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
                        } else if (xhr.status === 413) {
                            toast("Upload is larger than the server allows. Set PHP upload_max_filesize to at least 64M, post_max_size to at least 80M, and web-server request size accordingly.", "error");
                        } else if (xhr.status === 419) {
                            toast("Session expired or server rejected the upload. Refresh the page and check server POST size limits.", "error");
                        } else {
                            toast(xhr.responseJSON?.message || "Request failed. For videos, check your PHP upload_max_filesize and post_max_size settings.", "error");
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
