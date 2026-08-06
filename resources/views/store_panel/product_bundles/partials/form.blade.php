@php
    $isEdit = ($mode ?? 'create') === 'edit';

    $bundleItems = $isEdit && $bundle
        ? $bundle->items->map(function ($item) {
            $product = $item->product;

            $imageName = $product->image ?? null;
            $imageUrl = null;

            if ($imageName) {
                $imageName = ltrim((string) $imageName, '/');
                $imageUrl = str_contains($imageName, '/') ? asset($imageName) : asset('products/' . $imageName);
            }

            return [
                'product_id' => $item->product_id,
                'name' => $product->name ?? 'Deleted product',
                'sku' => $product->sku ?? null,
                'product_code' => $product->product_code ?? null,
                'barcode' => $product->barcode ?? null,
                'qty' => (float) $item->qty,
                'buy_price' => (float) $item->unit_buy_price,
                'sell_price' => (float) $item->unit_sell_price,
                'stock' => (float) ($product->stock ?? 0),
                'coin' => (int) (($item->coin && $item->qty > 0) ? round($item->coin / $item->qty) : ($product->coin ?? 0)),
                'unit' => optional($item->productUnit)->unit ?? optional($item->productUnit)->name ?? optional($product?->unit)->unit,
                'image_url' => $imageUrl,
            ];
        })->values()
        : collect();

    $currentImage = $isEdit && $bundle ? $bundle->image_path : null;
    $currentImageUrl = $currentImage ? asset($currentImage) : null;
@endphp

<div class="flex-1 overflow-auto p-4 lg:p-8 bg-slate-50 min-h-screen">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-2"></div>

    <div class="mx-auto space-y-6">
        {{-- Header --}}
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex items-center gap-4">
                <a href="{{ route('store-panel.product-bundles.index') }}"
                    class="inline-flex items-center justify-center h-10 w-10 border border-gray-200 bg-white hover:bg-gray-50 transition-colors">
                    ←
                </a>

                <div>
                    <h1 class="text-3xl font-bold tracking-tight text-slate-950">
                        {{ $isEdit ? 'Edit Product Bundle' : 'Add Product Bundle' }}
                    </h1>
                    <p class="text-gray-500">
                        Build a bundle from items table products with live search, cost, sale price and stock calculation.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button type="button" id="btnClearProducts"
                    class="h-10 px-4 border border-gray-200 bg-white text-sm font-semibold hover:bg-gray-50">
                    Clear Products
                </button>

                <button type="button" id="btnUseRealPrice"
                    class="h-10 px-4 border border-green-200 bg-green-50 text-green-800 text-sm font-semibold hover:bg-green-100">
                    Use Real Price
                </button>
            </div>
        </div>

        <form id="bundleForm" enctype="multipart/form-data">
            @csrf

            @if ($isEdit)
                <input type="hidden" name="_method" value="PUT">
            @endif

            <div class="grid gap-6 lg:grid-cols-3">
                {{-- LEFT --}}
                <div class="lg:col-span-2 space-y-6">
                    {{-- Bundle Details --}}
                    <div class="border border-gray-200 bg-white">
                        <div class="p-6 border-b border-gray-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div>
                                <h3 class="text-lg font-bold text-gray-950">Bundle Details</h3>
                                <p class="text-sm text-gray-500">Slug will be generated from bundle name by controller.</p>
                            </div>

                            <span class="inline-flex w-fit px-3 py-1 text-xs font-bold bg-slate-100 text-slate-700 border border-slate-200">
                                {{ $isEdit ? 'EDIT MODE' : 'CREATE MODE' }}
                            </span>
                        </div>

                        <div class="p-6 space-y-4">
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div class="space-y-2 sm:col-span-2">
                                    <label class="text-sm font-semibold text-gray-800">Bundle Name <span class="text-red-600">*</span></label>
                                    <input name="name" id="nameInput" value="{{ old('name', $bundle->name ?? '') }}" type="text"
                                        placeholder="e.g. Family Grocery Pack"
                                        class="w-full h-11 border border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                    <p class="text-sm text-red-600 hidden" data-err="name"></p>
                                </div>
                            </div>

                            <div class="grid gap-4 sm:grid-cols-3">
                                <div class="space-y-2">
                                    <label class="text-sm font-semibold text-gray-800">Bundle Code</label>
                                    <input name="bundle_code" value="{{ old('bundle_code', $bundle->bundle_code ?? '') }}" type="text"
                                        placeholder="Auto e.g. BND-000001"
                                        class="w-full h-11 border border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                    <p class="text-sm text-red-600 hidden" data-err="bundle_code"></p>
                                </div>

                                <div class="space-y-2">
                                    <label class="text-sm font-semibold text-gray-800">Barcode</label>
                                    <input name="barcode" value="{{ old('barcode', $bundle->barcode ?? '') }}" type="text"
                                        placeholder="Optional barcode"
                                        class="w-full h-11 border border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                    <p class="text-sm text-red-600 hidden" data-err="barcode"></p>
                                </div>

                                <div class="space-y-2">
                                    <label class="text-sm font-semibold text-gray-800">Category</label>
                                    <select name="category_id"
                                        class="w-full h-11 border border-gray-200 px-3 bg-white focus:outline-none focus:border-gray-900">
                                        <option value="">Default / None</option>
                                        @foreach ($categories as $category)
                                            <option value="{{ $category->id }}" @selected((int) old('category_id', $bundle->category_id ?? 0) === (int) $category->id)>
                                                {{ $category->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <p class="text-sm text-red-600 hidden" data-err="category_id"></p>
                                </div>
                            </div>

                            <div class="grid gap-4 sm:grid-cols-3">
                                <div class="space-y-2">
                                    <label class="text-sm font-semibold text-gray-800">Bundle Sale Price <span class="text-red-600">*</span></label>
                                    <input name="sale_price" id="salePriceInput" value="{{ old('sale_price', $bundle->sale_price ?? 0) }}"
                                        type="number" step="0.01" min="0"
                                        class="w-full h-11 border border-gray-200 px-3 text-right font-mono focus:outline-none focus:border-gray-900">
                                    <p class="text-sm text-red-600 hidden" data-err="sale_price"></p>
                                </div>

                                <div class="space-y-2">
                                    <label class="text-sm font-semibold text-gray-800">Start Date</label>
                                    <input name="starts_at" value="{{ old('starts_at', optional($bundle->starts_at ?? null)->format('Y-m-d\TH:i')) }}"
                                        type="datetime-local"
                                        class="w-full h-11 border border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                    <p class="text-sm text-red-600 hidden" data-err="starts_at"></p>
                                </div>

                                <div class="space-y-2">
                                    <label class="text-sm font-semibold text-gray-800">End Date</label>
                                    <input name="ends_at" value="{{ old('ends_at', optional($bundle->ends_at ?? null)->format('Y-m-d\TH:i')) }}"
                                        type="datetime-local"
                                        class="w-full h-11 border border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                    <p class="text-sm text-red-600 hidden" data-err="ends_at"></p>
                                </div>
                            </div>

                            <div class="space-y-2">
                                <label class="text-sm font-semibold text-gray-800">Description</label>
                                <textarea name="description" placeholder="Bundle description..."
                                    class="w-full min-h-[100px] border border-gray-200 p-3 focus:outline-none focus:border-gray-900 resize-none">{{ old('description', $bundle->description ?? '') }}</textarea>
                                <p class="text-sm text-red-600 hidden" data-err="description"></p>
                            </div>
                        </div>
                    </div>

                    {{-- Included Products --}}
                    <div class="border border-gray-200 bg-white">
                        <div class="p-6 border-b border-gray-200 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                            <div>
                                <h3 class="text-lg font-bold text-gray-950">Included Products</h3>
                                <p class="text-sm text-gray-500">Search from <b>items</b> table by product name, SKU, barcode or product code.</p>
                            </div>

                            <div class="text-sm text-gray-500">
                                <span class="font-semibold text-gray-900" id="itemCountText">0</span> product(s) selected
                            </div>
                        </div>

                        <div class="p-6 space-y-4">
                            {{-- Product search --}}
                            <div class="relative">
                                <label class="block text-sm font-semibold text-gray-800 mb-2">Search Product</label>

                                <div class="relative">
                                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">🔍</span>
                                    <input id="productSearch" type="text" autocomplete="off"
                                        placeholder="Type product name, SKU, barcode or code..."
                                        class="w-full h-12 pl-10 pr-28 border border-gray-200 bg-white focus:outline-none focus:border-gray-900">
                                    <button type="button" id="btnSearchProducts"
                                        class="absolute right-1 top-1 h-10 px-4 bg-gray-900 text-white text-sm font-semibold hover:bg-green-900">
                                        Search
                                    </button>
                                </div>

                                <div id="productSuggest"
                                    class="absolute left-0 right-0 top-[78px] bg-white border border-gray-200 max-h-96 overflow-auto hidden z-30 shadow-xl"></div>

                                <p class="text-xs text-gray-500 mt-2">
                                    Click a product from suggestions to add it. If already added, quantity will increase by 1.
                                </p>
                            </div>

                            {{-- Selected items --}}
                            <div class="border border-gray-200 overflow-x-auto">
                                <table class="w-full text-sm text-left">
                                    <thead class="bg-gray-100 text-gray-900">
                                        <tr>
                                            <th class="px-3 py-3 font-bold min-w-[280px]">Product</th>
                                            <th class="px-3 py-3 font-bold text-right min-w-[100px]">Qty</th>
                                            <th class="px-3 py-3 font-bold text-right min-w-[110px]">Buy</th>
                                            <th class="px-3 py-3 font-bold text-right min-w-[110px]">Sell</th>
                                            <th class="px-3 py-3 font-bold text-right min-w-[110px]">Cost</th>
                                            <th class="px-3 py-3 font-bold text-right min-w-[110px]">Real Price</th>
                                            <th class="px-3 py-3 font-bold text-right min-w-[90px]">Stock</th>
                                            <th class="px-3 py-3 font-bold text-right min-w-[90px]">Point</th>
                                            <th class="px-3 py-3 font-bold text-right min-w-[80px]">Remove</th>
                                        </tr>
                                    </thead>

                                    <tbody id="bundleItemsTbody" class="divide-y divide-gray-200">
                                        <tr>
                                            <td colspan="9" class="px-3 py-8 text-center text-gray-500">
                                                No product added.
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <p class="text-sm text-red-600 hidden" data-err="items"></p>
                        </div>
                    </div>
                </div>

                {{-- RIGHT --}}
                <div class="space-y-6">
                    {{-- Summary --}}
                    <div class="border border-gray-200 bg-white sticky top-4">
                        <div class="p-6 border-b border-gray-200">
                            <h3 class="text-lg font-bold text-gray-950">Bundle Summary</h3>
                            <p class="text-sm text-gray-500">Calculated from selected products.</p>
                        </div>

                        <div class="p-6 space-y-3">
                            <div class="grid grid-cols-2 gap-3">
                                <div class="border border-gray-200 p-3">
                                    <div class="text-xs text-gray-500">Real Sell Price</div>
                                    <div class="font-bold font-mono text-gray-900" id="sumReal">0.00</div>
                                </div>

                                <div class="border border-gray-200 p-3">
                                    <div class="text-xs text-gray-500">Total Cost</div>
                                    <div class="font-bold font-mono text-gray-900" id="sumCost">0.00</div>
                                </div>

                                <div class="border border-gray-200 p-3">
                                    <div class="text-xs text-gray-500">Discount</div>
                                    <div class="font-bold font-mono text-orange-700" id="sumDiscount">0.00</div>
                                </div>

                                <div class="border border-gray-200 p-3">
                                    <div class="text-xs text-gray-500">Profit</div>
                                    <div class="font-bold font-mono" id="sumProfit">0.00</div>
                                </div>

                                <div class="border border-gray-200 p-3">
                                    <div class="text-xs text-gray-500">Possible Bundles</div>
                                    <div class="font-bold font-mono text-gray-900" id="sumAvailable">0</div>
                                </div>

                                <div class="border border-gray-200 p-3">
                                    <div class="text-xs text-gray-500">Total Point</div>
                                    <div class="font-bold font-mono text-gray-900" id="sumPoint">0</div>
                                </div>
                            </div>

                            <div class="border border-gray-200 p-4 bg-gray-50 text-sm text-gray-600">
                                <div class="font-semibold text-gray-900 mb-1">Calculation</div>
                                <div>Real Price = sum of product sell price × qty</div>
                                <div>Cost = sum of product buy price × qty</div>
                                <div>Profit = bundle sale price - cost</div>
                            </div>
                        </div>
                    </div>

                    {{-- Status --}}
                    <div class="border border-gray-200 bg-white">
                        <div class="p-6 border-b border-gray-200">
                            <h3 class="text-lg font-bold text-gray-950">Status</h3>
                        </div>

                        <div class="p-6 space-y-4">
                            <div class="space-y-2">
                                <label class="text-sm font-semibold text-gray-800">Status</label>
                                <select name="status"
                                    class="w-full h-11 border border-gray-200 px-3 bg-white focus:outline-none focus:border-gray-900">
                                    @foreach (['active' => 'Active', 'inactive' => 'Inactive', 'draft' => 'Draft'] as $value => $label)
                                        <option value="{{ $value }}" @selected(old('status', $bundle->status ?? 'active') === $value)>
                                            {{ $label }}
                                        </option>
                                    @endforeach
                                </select>
                                <p class="text-sm text-red-600 hidden" data-err="status"></p>
                            </div>
                        </div>
                    </div>

                    {{-- Image --}}
                    <div class="border border-gray-200 bg-white">
                        <div class="p-6 border-b border-gray-200">
                            <h3 class="text-lg font-bold text-gray-950">Bundle Image</h3>
                        </div>

                        <div class="p-6 space-y-4">
                            @if ($currentImageUrl)
                                <div id="currentImageWrap" class="border border-gray-200 p-3">
                                    <img src="{{ $currentImageUrl }}" class="w-full h-44 object-cover border border-gray-100" alt="Bundle image">

                                    <label class="flex items-center gap-2 text-sm mt-3">
                                        <input type="checkbox" name="remove_image" id="removeImageChk" value="1">
                                        Remove current image
                                    </label>
                                </div>
                            @endif

                            <label class="border border-dashed border-gray-300 p-6 flex flex-col items-center justify-center text-center hover:bg-gray-50 transition-colors cursor-pointer">
                                <input type="file" name="image" accept="image/*" class="hidden" id="imageInput">
                                <div class="text-2xl text-gray-400 mb-2">⬆</div>
                                <span class="text-sm text-gray-500" id="imageText">Click to upload image</span>
                                <span class="text-xs text-gray-400 mt-1" id="imageHint">JPG, PNG, WEBP max 4MB</span>
                            </label>

                            <img id="previewImg" class="hidden w-full h-44 object-cover border border-gray-200" alt="Preview">
                            <p class="text-sm text-red-600 hidden" data-err="image"></p>

                            <button id="btnSave" type="submit"
                                class="w-full h-12 bg-green-900 text-white font-bold hover:bg-gray-800 transition-colors inline-flex items-center justify-center gap-2">
                                <span id="btnText">{{ $isEdit ? 'Update Bundle' : 'Save Bundle' }}</span>
                                <span id="btnSpin" class="hidden animate-spin">⟳</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

@push('script')
    <script>
        (function() {
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });

            let items = @json($bundleItems);
            let searchReq = null;
            let timer = null;
            let submitting = false;

            const searchUrl = `{{ route('store-panel.product-bundles.products.search') }}`;
            const submitUrl = `{{ $submitUrl }}`;
            const indexUrl = `{{ route('store-panel.product-bundles.index') }}`;
            const defaultBtnText = `{{ $isEdit ? 'Update Bundle' : 'Save Bundle' }}`;

            const money = n => Number(n || 0).toFixed(2);
            const numberText = n => Number(n || 0).toLocaleString(undefined, { maximumFractionDigits: 3 });

            function esc(s) {
                return (s ?? '').toString()
                    .replaceAll('&', '&amp;')
                    .replaceAll('<', '&lt;')
                    .replaceAll('>', '&gt;')
                    .replaceAll('"', '&quot;')
                    .replaceAll("'", '&#039;');
            }

            function toast(msg, type = 'success') {
                const color = type === 'error' ? 'border-red-200 text-red-700' : 'border-green-200 text-green-700';

                const $t = $(`
                    <div class="px-4 py-3 border ${color} text-sm bg-white shadow flex items-center justify-between gap-3 min-w-[260px]">
                        <div>${esc(msg)}</div>
                        <button type="button" class="text-gray-500 hover:text-gray-900">✕</button>
                    </div>
                `);

                $t.find('button').on('click', () => $t.remove());
                $('#toastContainer').append($t);
                setTimeout(() => $t.fadeOut(200, () => $t.remove()), 2600);
            }

            function clearErrors() {
                $('[data-err]').addClass('hidden').text('');
            }

            function showErrors(errors) {
                clearErrors();

                Object.keys(errors || {}).forEach(k => {
                    const key = k.replace(/items\.\d+\..*/, 'items');
                    $(`[data-err="${key}"]`).removeClass('hidden').text(errors[k][0]);
                });
            }

            function setSubmitting(on) {
                submitting = on;
                $('#btnSave').prop('disabled', on).toggleClass('opacity-60', on);
                $('#btnSpin').toggleClass('hidden', !on);
                $('#btnText').text(on ? 'Submitting...' : defaultBtnText);
            }

            function addProduct(p) {
                const existing = items.find(x => Number(x.product_id) === Number(p.id));

                if (existing) {
                    existing.qty = Number(existing.qty || 0) + 1;
                } else {
                    items.push({
                        product_id: Number(p.id),
                        name: p.name || 'Product',
                        sku: p.sku || '',
                        product_code: p.product_code || '',
                        barcode: p.barcode || '',
                        qty: 1,
                        buy_price: Number(p.buy_price || 0),
                        sell_price: Number(p.sell_price || 0),
                        stock: Number(p.stock || 0),
                        coin: Number(p.coin || 0),
                        unit: p.unit || '',
                        image_url: p.image_url || '',
                    });
                }

                $('#productSearch').val('').trigger('focus');
                $('#productSuggest').addClass('hidden').html('');
                renderItems();
            }

            function renderSuggest(rows) {
                if (!rows.length) {
                    $('#productSuggest').removeClass('hidden').html(`
                        <div class="px-4 py-5 text-sm text-gray-500 text-center">
                            No product found from items table.
                        </div>
                    `);
                    return;
                }

                $('#productSuggest').removeClass('hidden').html(rows.map(p => `
                    <button type="button" data-pid="${p.id}" class="w-full text-left px-4 py-3 hover:bg-gray-50 border-b border-gray-100 flex gap-3">
                        <div class="h-12 w-12 border border-gray-200 bg-gray-50 shrink-0 flex items-center justify-center overflow-hidden">
                            ${p.image_url ? `<img src="${esc(p.image_url)}" class="h-full w-full object-cover" alt="">` : `<span class="text-[10px] text-gray-400">IMG</span>`}
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="font-semibold text-gray-900 truncate">${esc(p.name)}</div>
                            <div class="text-xs text-gray-500 mt-0.5">
                                SKU: ${esc(p.sku || '-')} ${p.product_code ? '• Code: ' + esc(p.product_code) : ''} ${p.barcode ? '• Barcode: ' + esc(p.barcode) : ''}
                            </div>
                            <div class="text-xs text-gray-600 mt-1">
                                Stock: <b>${numberText(p.stock)}</b> ${p.unit ? esc(p.unit) : ''}
                                • Sell: <b>${money(p.sell_price)}</b>
                                • Cost: <b>${money(p.buy_price)}</b>
                                • Point: <b>${p.coin || 0}</b>
                            </div>
                        </div>

                        <div class="self-center text-xs font-bold text-green-800 bg-green-50 border border-green-200 px-2 py-1">
                            Add
                        </div>
                    </button>
                `).join(''));

                $('#productSuggest [data-pid]').on('click', function() {
                    const p = rows.find(x => Number(x.id) === Number($(this).data('pid')));
                    if (p) addProduct(p);
                });
            }

            function searchProducts() {
                const q = $('#productSearch').val().trim();

                if (q.length < 1) {
                    $('#productSuggest').addClass('hidden').html('');
                    return;
                }

                if (searchReq) {
                    searchReq.abort();
                }

                $('#productSuggest').removeClass('hidden').html(`
                    <div class="px-4 py-5 text-sm text-gray-500 text-center">
                        Searching products...
                    </div>
                `);

                searchReq = $.get(searchUrl, { q })
                    .done(res => renderSuggest(res.items || []))
                    .fail(xhr => {
                        if (xhr.statusText === 'abort') return;

                        $('#productSuggest').removeClass('hidden').html(`
                            <div class="px-4 py-5 text-sm text-red-600 text-center">
                                Search failed. Check route/controller.
                            </div>
                        `);
                    });
            }

            $('#productSearch').on('input', function() {
                clearTimeout(timer);
                timer = setTimeout(searchProducts, 250);
            });

            $('#productSearch').on('keydown', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    searchProducts();
                }
            });

            $('#btnSearchProducts').on('click', searchProducts);

            $(document).on('click', function(e) {
                if (!$(e.target).closest('#productSearch, #productSuggest, #btnSearchProducts').length) {
                    $('#productSuggest').addClass('hidden');
                }
            });

            function renderItems() {
                if (!items.length) {
                    $('#bundleItemsTbody').html(`
                        <tr>
                            <td colspan="9" class="px-3 py-8 text-center text-gray-500">
                                No product added.
                            </td>
                        </tr>
                    `);
                    updateSummary();
                    return;
                }

                $('#bundleItemsTbody').html(items.map((it, i) => {
                    const qty = Number(it.qty || 0);
                    const cost = qty * Number(it.buy_price || 0);
                    const real = qty * Number(it.sell_price || 0);
                    const points = Math.round(qty * Number(it.coin || 0));
                    const stockClass = qty > Number(it.stock || 0) ? 'text-red-700' : 'text-gray-900';

                    return `
                        <tr class="hover:bg-gray-50">
                            <td class="px-3 py-3">
                                <div class="flex items-center gap-3">
                                    <div class="h-11 w-11 border border-gray-200 bg-gray-50 shrink-0 flex items-center justify-center overflow-hidden">
                                        ${it.image_url ? `<img src="${esc(it.image_url)}" class="h-full w-full object-cover" alt="">` : `<span class="text-[10px] text-gray-400">IMG</span>`}
                                    </div>

                                    <div class="min-w-0">
                                        <div class="font-semibold text-gray-900 truncate">${esc(it.name)}</div>
                                        <div class="text-xs text-gray-500">
                                            SKU: ${esc(it.sku || '-')} ${it.product_code ? '• Code: ' + esc(it.product_code) : ''} ${it.unit ? '• ' + esc(it.unit) : ''}
                                        </div>
                                    </div>
                                </div>

                                <input type="hidden" name="items[${i}][product_id]" value="${it.product_id}">
                            </td>

                            <td class="px-3 py-3 text-right">
                                <input data-qty="${i}" name="items[${i}][qty]" type="number" step="0.001" min="0.001" value="${it.qty}"
                                    class="w-24 h-9 border border-gray-200 px-2 text-right font-mono focus:outline-none focus:border-gray-900">
                            </td>

                            <td class="px-3 py-3 text-right font-mono">${money(it.buy_price)}</td>
                            <td class="px-3 py-3 text-right font-mono">${money(it.sell_price)}</td>
                            <td class="px-3 py-3 text-right font-mono">${money(cost)}</td>
                            <td class="px-3 py-3 text-right font-mono">${money(real)}</td>
                            <td class="px-3 py-3 text-right font-mono font-semibold ${stockClass}">${numberText(it.stock)}</td>
                            <td class="px-3 py-3 text-right font-mono">${points}</td>
                            <td class="px-3 py-3 text-right">
                                <button type="button" data-remove="${i}" class="px-3 h-8 border border-red-200 text-red-700 hover:bg-red-50">
                                    ✕
                                </button>
                            </td>
                        </tr>
                    `;
                }).join(''));

                updateSummary();
            }

            function updateSummary() {
                let real = 0;
                let cost = 0;
                let points = 0;
                let available = null;

                items.forEach(it => {
                    const qty = Number(it.qty || 0);

                    real += qty * Number(it.sell_price || 0);
                    cost += qty * Number(it.buy_price || 0);
                    points += Math.round(qty * Number(it.coin || 0));

                    if (qty > 0) {
                        const canMake = Math.floor(Number(it.stock || 0) / qty);
                        available = available === null ? canMake : Math.min(available, canMake);
                    }
                });

                const sale = Number($('#salePriceInput').val() || 0);
                const discount = Math.max(0, real - sale);
                const profit = sale - cost;

                $('#itemCountText').text(items.length);
                $('#sumReal').text(money(real));
                $('#sumCost').text(money(cost));
                $('#sumDiscount').text(money(discount));
                $('#sumProfit')
                    .text(money(profit))
                    .removeClass('text-red-700 text-green-700 text-gray-900')
                    .addClass(profit < 0 ? 'text-red-700' : (profit > 0 ? 'text-green-700' : 'text-gray-900'));
                $('#sumAvailable').text(available === null ? 0 : Math.max(0, available));
                $('#sumPoint').text(points);
            }

            $(document).on('input', '[data-qty]', function() {
                const i = Number($(this).data('qty'));
                items[i].qty = Number($(this).val() || 0);
                renderItems();
            });

            $(document).on('click', '[data-remove]', function() {
                items.splice(Number($(this).data('remove')), 1);
                renderItems();
            });

            $('#salePriceInput').on('input', updateSummary);

            $('#btnUseRealPrice').on('click', function() {
                let real = 0;

                items.forEach(it => {
                    real += Number(it.qty || 0) * Number(it.sell_price || 0);
                });

                $('#salePriceInput').val(money(real));
                updateSummary();
            });

            $('#btnClearProducts').on('click', function() {
                if (!items.length) return;

                if (!confirm('Remove all products from this bundle?')) return;

                items = [];
                renderItems();
            });

            $('#imageInput').on('change', function() {
                const f = this.files?.[0];

                if (!f) {
                    $('#previewImg').addClass('hidden');
                    $('#imageText').text('Click to upload image');
                    $('#imageHint').text('JPG, PNG, WEBP max 4MB');
                    return;
                }

                $('#imageText').text(f.name);
                $('#imageHint').text(`Selected: ${(f.size / (1024 * 1024)).toFixed(2)} MB`);
                $('#previewImg').attr('src', URL.createObjectURL(f)).removeClass('hidden');
                $('#removeImageChk').prop('checked', false);
            });

            $('#bundleForm').on('submit', function(e) {
                e.preventDefault();

                if (submitting) return;

                clearErrors();

                if (!items.length) {
                    showErrors({ items: ['Please add at least one product.'] });
                    toast('Please add at least one product', 'error');
                    return;
                }

                const fd = new FormData(this);

                setSubmitting(true);

                $.ajax({
                    url: submitUrl,
                    method: 'POST',
                    data: fd,
                    processData: false,
                    contentType: false,
                })
                    .done(res => {
                        if (!res?.ok) {
                            toast(res?.message || 'Something went wrong', 'error');
                            return;
                        }

                        toast(res.message || 'Saved');
                        window.location.href = res.redirect || indexUrl;
                    })
                    .fail(xhr => {
                        if (xhr.status === 422) {
                            showErrors(xhr.responseJSON.errors);
                            toast('Please fix the errors', 'error');
                        } else {
                            toast(xhr.responseJSON?.message || 'Request failed', 'error');
                        }
                    })
                    .always(() => setSubmitting(false));
            });

            renderItems();
        })();
    </script>
@endpush
