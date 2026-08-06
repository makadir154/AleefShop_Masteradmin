<?php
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
?>

<?php $__env->startPush('style'); ?>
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
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>

    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
        <div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-2"></div>

        <div class="mx-auto space-y-6">
            <div class="flex items-center gap-4">
                <a href="<?php echo e(route('store-panel.products.index')); ?>"
                    class="inline-flex items-center justify-center h-10 w-10 border-2 border-gray-200 hover:bg-gray-50 transition-colors">
                    ←
                </a>

                <div>
                    <h1 class="text-3xl font-bold tracking-tight">Edit Product</h1>
                    <p class="text-gray-500">Update product for the logged-in vendor store.</p>
                </div>
            </div>

            <form id="productForm" enctype="multipart/form-data">
                <?php echo csrf_field(); ?>

                <div class="grid gap-6 lg:grid-cols-2">

                    
                    <div class="space-y-6">

                        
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
                                        <div class="text-sm font-mono font-bold"><?php echo e($product->sku); ?></div>
                                    </div>
                                </div>
                            </div>

                            <div class="p-6 space-y-4">
                                <div class="space-y-2">
                                    <label class="text-sm font-medium">Product Name</label>
                                    <input name="name" id="nameInput" type="text"
                                        value="<?php echo e(old('name', $product->name)); ?>"
                                        placeholder="e.g. Rice Miniket"
                                        class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                    <p class="text-sm text-red-600 hidden" data-err="name"></p>
                                    <p class="text-xs text-gray-500">Slug is regenerated automatically from the product name.</p>
                                </div>

                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Categories</label>

                                        <select id="categoryMulti" multiple placeholder="Search and select categories...">
                                            <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                <option value="<?php echo e($c->id); ?>" <?php if(in_array((string) $c->id, (array) ($selectedCategoryIds ?? []), true)): echo 'selected'; endif; ?>>
                                                    <?php echo e($c->name); ?>

                                                </option>
                                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                        </select>

                                        <input type="hidden" name="category_id" id="category_id"
                                            value="<?php echo e(old('category_id', $product->category_id)); ?>">
                                        <input type="hidden" name="category_ids" id="category_ids_json"
                                            value='<?php echo json_encode($existingCategoryIdsRaw ?? [], 15, 512) ?>'>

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
                                            <?php $__currentLoopData = $units; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $u): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                <option value="<?php echo e($u->id); ?>" <?php if((int) old('product_unit_id', $product->product_unit_id) === (int) $u->id): echo 'selected'; endif; ?>>
                                                    <?php echo e($u->name); ?><?php echo e($u->short_name ? ' (' . $u->short_name . ')' : ''); ?>

                                                </option>
                                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                        </select>
                                        <p class="text-sm text-red-600 hidden" data-err="product_unit_id"></p>
                                    </div>
                                </div>

                                <div class="grid gap-4 sm:grid-cols-3">
                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Product Code</label>
                                        <input name="product_code" type="text"
                                            value="<?php echo e(old('product_code', $product->product_code)); ?>"
                                            placeholder="ITM-000001"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="product_code"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">SKU</label>
                                        <input name="sku" type="text"
                                            value="<?php echo e(old('sku', $product->sku)); ?>"
                                            placeholder="PRD-000001"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="sku"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Barcode</label>
                                        <input name="barcode" id="barcodeInput" type="text"
                                            value="<?php echo e(old('barcode', $product->barcode)); ?>"
                                            placeholder="Scan / type barcode"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="barcode"></p>
                                    </div>
                                </div>

                                <div class="space-y-2">
                                    <label class="text-sm font-medium">Description</label>
                                    <textarea name="description" placeholder="Product description..."
                                        class="w-full min-h-[100px] border-2 border-gray-200 p-3 focus:outline-none focus:border-gray-900 resize-none"><?php echo e(old('description', $product->description)); ?></textarea>
                                    <p class="text-sm text-red-600 hidden" data-err="description"></p>
                                </div>
                            </div>
                        </div>

                        
                        <div class="border-2 border-gray-200 bg-white">
                            <div class="p-6 border-b border-gray-200">
                                <h3 class="text-lg font-bold">Add-ons, Attributes & Variations</h3>
                                <p class="text-sm text-gray-500 mt-1">
                                    Auto generates AleefMart item format: add_ons, attributes, choice_options and variations.
                                </p>
                            </div>

                            <div class="p-6 space-y-6">

                                
                                <div class="space-y-3">
                                    <label class="text-sm font-bold">Add-ons</label>

                                    <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                                        <?php $__empty_1 = true; $__currentLoopData = $addOns; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $addon): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                            <label class="flex items-center gap-2 border-2 border-gray-200 p-3 text-sm">
                                                <input type="checkbox"
                                                    class="addonCheck"
                                                    value="<?php echo e($addon->id); ?>"
                                                    data-name="<?php echo e(e($addon->name)); ?>"
                                                    data-price="<?php echo e($addon->price); ?>"
                                                    <?php if(in_array((string) $addon->id, ($existingAddOns ?? []), true)): echo 'checked'; endif; ?>>

                                                <span>
                                                    <?php echo e($addon->name); ?>

                                                    <span class="text-xs text-gray-500">
                                                        (<?php echo e(number_format((float) $addon->price, 2)); ?>)
                                                    </span>
                                                </span>
                                            </label>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                            <div class="text-sm text-gray-500">No add-ons found.</div>
                                        <?php endif; ?>
                                    </div>

                                    <input type="hidden" name="add_ons" id="add_ons_json" value='<?php echo json_encode($existingAddOns ?? [], 15, 512) ?>'>
                                    <p class="text-sm text-red-600 hidden" data-err="add_ons"></p>
                                </div>

                                
                                <div class="space-y-3">
                                    <label class="text-sm font-bold">Attributes / Variation Options</label>

                                    <div class="space-y-3">
                                        <?php $__empty_1 = true; $__currentLoopData = $attributes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $attr): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                            <?php
                                                $attrId = (string) $attr->id;
                                                $isChecked = in_array($attrId, ($existingAttributes ?? []), true);
                                                $attrOptions = ($choiceMap ?? [])[$attrId] ?? [];
                                            ?>

                                            <div class="border-2 border-gray-200 p-3">
                                                <label class="flex items-center gap-2 text-sm font-semibold">
                                                    <input type="checkbox"
                                                        class="attrCheck"
                                                        value="<?php echo e($attr->id); ?>"
                                                        data-title="<?php echo e(strtoupper($attr->name)); ?>"
                                                        <?php if($isChecked): echo 'checked'; endif; ?>>
                                                    <?php echo e($attr->name); ?>

                                                </label>

                                                <input type="text"
                                                    class="attrOptions mt-2 w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900"
                                                    data-attr-id="<?php echo e($attr->id); ?>"
                                                    data-title="<?php echo e(strtoupper($attr->name)); ?>"
                                                    value="<?php echo e(implode(', ', $attrOptions)); ?>"
                                                    placeholder="Values comma separated, e.g. Red, White or S, M, L"
                                                    <?php if(! $isChecked): echo 'disabled'; endif; ?>>
                                            </div>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                            <div class="text-sm text-gray-500">No attributes found.</div>
                                        <?php endif; ?>
                                    </div>

                                    <input type="hidden" name="attributes" id="attributes_json" value='<?php echo json_encode($existingAttributes ?? [], 15, 512) ?>'>
                                    <input type="hidden" name="choice_options" id="choice_options_json" value='<?php echo json_encode($existingChoiceOptions ?? [], 15, 512) ?>'>
                                    <input type="hidden" name="variations" id="variations_json" value='<?php echo json_encode($existingVariations ?? [], 15, 512) ?>'>
                                    <input type="hidden" name="food_variations" id="food_variations_json" value='<?php echo json_encode($existingFoodVariations ?? [], 15, 512) ?>'>

                                    <p class="text-sm text-red-600 hidden" data-err="attributes"></p>
                                    <p class="text-sm text-red-600 hidden" data-err="choice_options"></p>
                                    <p class="text-sm text-red-600 hidden" data-err="variations"></p>
                                    <p class="text-sm text-red-600 hidden" data-err="food_variations"></p>
                                </div>

                                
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
                                                    <?php if(($isB2b ?? false)): ?>
                                                        <th class="p-3 text-right min-w-[110px]">B2B</th>
                                                    <?php else: ?>
                                                        <th class="p-3 text-right min-w-[110px]">Retail</th>
                                                    <?php endif; ?>
                                                    <th class="p-3 text-right min-w-[110px]">Stock</th>
                                                </tr>
                                            </thead>

                                            <tbody id="variationTbody">
                                                <?php $__empty_1 = true; $__currentLoopData = ($existingVariations ?? []); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $variation): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                                    <?php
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
                                                    ?>
                                                    <tr data-type="<?php echo e(e($variationType)); ?>">
                                                        <td class="p-3 font-mono font-semibold"><?php echo e($variationType); ?></td>
                                                        <td class="p-3 text-right">
                                                            <input type="number" step="any" min="0" value="<?php echo e($variationCost); ?>"
                                                                data-var-cost class="w-24 h-9 border-2 border-gray-200 px-2 text-right">
                                                        </td>
                                                        <?php if(($isB2b ?? false)): ?>
                                                            <td class="p-3 text-right">
                                                                <input type="number" step="any" min="0" value="<?php echo e($variationB2b); ?>"
                                                                    data-var-b2b class="w-24 h-9 border-2 border-gray-200 px-2 text-right">
                                                                <input type="hidden" value="<?php echo e($variationB2b); ?>" data-var-price>
                                                            </td>
                                                        <?php else: ?>
                                                            <td class="p-3 text-right">
                                                                <input type="number" step="any" min="0" value="<?php echo e($variationRetail); ?>"
                                                                    data-var-price class="w-24 h-9 border-2 border-gray-200 px-2 text-right">
                                                                <input type="hidden" value="0" data-var-b2b>
                                                            </td>
                                                        <?php endif; ?>
                                                        <td class="p-3 text-right">
                                                            <input type="number" step="any" min="0" value="<?php echo e($variationStock); ?>"
                                                                data-var-stock class="w-24 h-9 border-2 border-gray-200 px-2 text-right">
                                                        </td>
                                                    </tr>
                                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                                    <tr>
                                                        <td colspan="4" class="p-5 text-center text-gray-500">
                                                            Select attributes and click Generate.
                                                        </td>
                                                    </tr>
                                                <?php endif; ?>
                                            </tbody>
                                        </table>
                                    </div>

                                    <div class="text-xs text-gray-500">
                                        Variation supports cost, retail, B2B and stock.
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
                                        <input name="buy_price" id="buyPriceInput" type="number" step="any"
                                            value="<?php echo e(old('buy_price', $product->buy_price)); ?>"
                                            placeholder="0.00"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <input name="cost_price" id="costPriceInput" type="hidden" value="<?php echo e(old('cost_price', $product->cost_price ?? $product->buy_price)); ?>">
                                        <p class="text-sm text-red-600 hidden" data-err="buy_price"></p>
                                        <p class="text-sm text-red-600 hidden" data-err="cost_price"></p>
                                    </div>

                                    <?php if(!($isB2b ?? false)): ?>
                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Retail / Sell Price</label>
                                        <input name="sell_price" id="sellPriceInput" type="number" step="any"
                                            value="<?php echo e(old('sell_price', $product->retail_price ?? $product->sell_price)); ?>"
                                            placeholder="0.00"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <input name="retail_price" id="retailPriceInput" type="hidden" value="<?php echo e(old('retail_price', $product->retail_price ?? $product->sell_price)); ?>">
                                        <p class="text-sm text-red-600 hidden" data-err="sell_price"></p>
                                        <p class="text-sm text-red-600 hidden" data-err="retail_price"></p>
                                    </div>
                                    <?php else: ?>
                                        <input name="sell_price" id="sellPriceInput" type="hidden" value="<?php echo e(old('sell_price', $product->b2b_price ?? 0)); ?>">
                                        <input name="retail_price" id="retailPriceInput" type="hidden" value="<?php echo e(old('retail_price', $product->b2b_price ?? 0)); ?>">
                                    <?php endif; ?>

<?php if(($isB2b ?? false)): ?>
<div class="space-y-2">
                                        <label class="text-sm font-medium">B2B Selling Price</label>
                                        <input name="b2b_price" id="b2bPriceInput" type="number" step="any" value="<?php echo e(old('b2b_price', $product->b2b_price ?? 0)); ?>" placeholder="0.00"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="b2b_price"></p>
                                    </div>
<?php else: ?>
    <input name="b2b_price" id="b2bPriceInput" type="hidden" value="0">
<?php endif; ?>
</div>

                                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
<div class="space-y-2">
                                        <label class="text-sm font-medium">Affiliate Commission</label>
                                        <input name="affiliate_commission" id="affiliateCommissionInput" type="number" step="any" value="<?php echo e(old('affiliate_commission', $product->affiliate_commission ?? 0)); ?>" placeholder="0.00"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="affiliate_commission"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Affiliate Type</label>
                                        <select name="affiliate_commission_type" id="affiliateTypeInput"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900 bg-white">
                                            <option value="percent" <?php if(old('affiliate_commission_type', $product->affiliate_commission_type ?? 'percent') === 'percent'): echo 'selected'; endif; ?>>Percent</option>
                                            <option value="fixed" <?php if(old('affiliate_commission_type', $product->affiliate_commission_type ?? 'percent') === 'fixed'): echo 'selected'; endif; ?>>Fixed</option>
                                        </select>
                                        <p class="text-sm text-red-600 hidden" data-err="affiliate_commission_type"></p>
                                    </div>
</div>
<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Tax</label>
                                        <input name="tax" id="taxInput" type="number" step="any" min="0"
                                            value="<?php echo e(old('tax', $product->tax ?? 0)); ?>"
                                            placeholder="0.00"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="tax"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Tax Type</label>
                                        <select name="tax_type"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900 bg-white">
                                            <option value="percent" <?php if(old('tax_type', $product->tax_type ?? 'percent') === 'percent'): echo 'selected'; endif; ?>>Percent</option>
                                            <option value="amount" <?php if(old('tax_type', $product->tax_type ?? 'percent') === 'amount'): echo 'selected'; endif; ?>>Amount</option>
                                        </select>
                                        <p class="text-sm text-red-600 hidden" data-err="tax_type"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Taxable?</label>
                                        <select name="is_taxable"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900 bg-white">
                                            <option value="1" <?php if((string) old('is_taxable', $product->is_taxable ?? 1) === '1'): echo 'selected'; endif; ?>>Yes</option>
                                            <option value="0" <?php if((string) old('is_taxable', $product->is_taxable ?? 1) === '0'): echo 'selected'; endif; ?>>No</option>
                                        </select>
                                        <p class="text-sm text-red-600 hidden" data-err="is_taxable"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Discount</label>
                                        <input name="discount" type="number" step="any"
                                            value="<?php echo e(old('discount', $product->discount ?? 0)); ?>"
                                            placeholder="0.00"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="discount"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Discount Type</label>
                                        <select name="discount_type"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900 bg-white">
                                            <option value="percent" <?php if(old('discount_type', $product->discount_type ?? 'percent') === 'percent'): echo 'selected'; endif; ?>>Percent</option>
                                            <option value="amount" <?php if(old('discount_type', $product->discount_type ?? 'percent') === 'amount'): echo 'selected'; endif; ?>>Amount</option>
                                        </select>
                                        <p class="text-sm text-red-600 hidden" data-err="discount_type"></p>
                                    </div>
                                </div>
                            </div>
                        </div>


                        <div class="border-2 border-gray-200 bg-white">
                            <div class="p-6 border-b border-gray-200">
                                <h3 class="text-lg font-bold">Stock</h3>
                            </div>

                            <div class="p-6 space-y-4">
                                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Initial Stock</label>
                                        <input name="stock" type="number" step="any"
                                            value="<?php echo e(old('stock', $product->stock)); ?>"
                                            placeholder="0"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="stock"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Min Stock</label>
                                        <input name="min_stock" type="number" step="any"
                                            value="<?php echo e(old('min_stock', $product->min_stock)); ?>"
                                            placeholder="0"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="min_stock"></p>
                                    </div>
<div class="space-y-2">
                                        <label class="text-sm font-medium">Track Stock</label>
                                        <select name="track_stock"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900 bg-white">
                                            <option value="1" <?php if((string) old('track_stock', $product->track_stock ?? 1) === '1'): echo 'selected'; endif; ?>>Yes</option>
                                            <option value="0" <?php if((string) old('track_stock', $product->track_stock ?? 1) === '0'): echo 'selected'; endif; ?>>No</option>
                                        </select>
                                        <p class="text-sm text-red-600 hidden" data-err="track_stock"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Max Cart Qty</label>
                                        <input name="maximum_cart_quantity" type="number"
                                            value="<?php echo e(old('maximum_cart_quantity', $product->maximum_cart_quantity)); ?>"
                                            placeholder="Optional"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="maximum_cart_quantity"></p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <?php if(\App\StorePanel\Helpers\storeConfigHelper::supports('medicine_fields')): ?>
                        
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
                                            <?php $__currentLoopData = $medicinForms; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $form): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                <option value="<?php echo e($form->id); ?>" <?php if((int) old('medicin_form_id', $product->medicin_form_id) === (int) $form->id): echo 'selected'; endif; ?>>
                                                    <?php echo e($form->name); ?><?php echo e($form->short_name ? ' (' . $form->short_name . ')' : ''); ?>

                                                </option>
                                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                        </select>
                                        <p class="text-sm text-red-600 hidden" data-err="medicin_form_id"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Generic</label>
                                        <select name="generic_id"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900 bg-white">
                                            <option value="">Select generic</option>
                                            <?php $__currentLoopData = $generics; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $generic): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                <option value="<?php echo e($generic->id); ?>" <?php if((int) old('generic_id', $product->generic_id) === (int) $generic->id): echo 'selected'; endif; ?>>
                                                    <?php echo e($generic->name); ?>

                                                </option>
                                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                        </select>
                                        <p class="text-sm text-red-600 hidden" data-err="generic_id"></p>
                                    </div>
                                </div>

                                <div class="grid gap-4 sm:grid-cols-3">
                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Batch No</label>
                                        <input name="batch_no" type="text"
                                            value="<?php echo e(old('batch_no', $product->batch_no)); ?>"
                                            placeholder="Optional"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="batch_no"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">MFG Date</label>
                                        <input name="manufactured_at" type="date"
                                            value="<?php echo e(old('manufactured_at', $manufacturedAtValue)); ?>"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="manufactured_at"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Expiry Date</label>
                                        <input name="expiry_date" type="date"
                                            value="<?php echo e(old('expiry_date', $expiryDateValue)); ?>"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="expiry_date"></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>

                    
                    <div class="space-y-6">

                        
                        <div class="border-2 border-gray-200 bg-white">
                            <div class="p-6 border-b border-gray-200">
                                <h3 class="text-lg font-bold">Status & Flags</h3>
                            </div>

                            <div class="p-6 space-y-4">
                                <div class="space-y-2">
                                    <label class="text-sm font-medium">Status</label>
                                    <select name="status"
                                        class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900 bg-white">
                                        <option value="active" <?php if(($statusValue ?? 'active') === 'active'): echo 'selected'; endif; ?>>Active</option>
                                        <option value="inactive" <?php if(($statusValue ?? 'active') === 'inactive'): echo 'selected'; endif; ?>>Inactive</option>
                                    </select>
                                    <p class="text-sm text-red-600 hidden" data-err="status"></p>
                                </div>

                                <div class="grid gap-3 sm:grid-cols-2">
                                    <label class="flex items-center gap-2 text-sm">
                                        <input type="checkbox" name="is_approved" value="1" <?php if((bool) old('is_approved', $product->is_approved ?? 1)): echo 'checked'; endif; ?>>
                                        Approved
                                    </label>

                                    <label class="flex items-center gap-2 text-sm">
                                        <input type="checkbox" name="recommended" value="1" <?php if((bool) old('recommended', $product->recommended ?? 0)): echo 'checked'; endif; ?>>
                                        Recommended
                                    </label>

                                    <label class="flex items-center gap-2 text-sm">
                                        <input type="checkbox" name="organic" value="1" <?php if((bool) old('organic', $product->organic ?? 0)): echo 'checked'; endif; ?>>
                                        Organic
                                    </label>

                                    <label class="flex items-center gap-2 text-sm">
                                        <input type="checkbox" name="is_halal" value="1" <?php if((bool) old('is_halal', $product->is_halal ?? 0)): echo 'checked'; endif; ?>>
                                        Halal
                                    </label>

                                    <label class="flex items-center gap-2 text-sm">
                                        <input type="checkbox" name="veg" value="1" <?php if((bool) old('veg', $product->veg ?? 0)): echo 'checked'; endif; ?>>
                                        Veg
                                    </label>
                                </div>
                            </div>
                        </div>

                        
                        <div class="border-2 border-gray-200 bg-white">
                            <div class="p-6 border-b border-gray-200">
                                <h3 class="text-lg font-bold">Availability</h3>
                            </div>

                            <div class="p-6 space-y-4">
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Start Time</label>
                                        <input name="available_time_starts" type="time"
                                            value="<?php echo e(old('available_time_starts', $availableTimeStartsValue)); ?>"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="available_time_starts"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">End Time</label>
                                        <input name="available_time_ends" type="time"
                                            value="<?php echo e(old('available_time_ends', $availableTimeEndsValue)); ?>"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="available_time_ends"></p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        
                        <div class="border-2 border-gray-200 bg-white">
                            <div class="p-6 border-b border-gray-200">
                                <h3 class="text-lg font-bold">Coin & Affiliate</h3>
                            </div>

                            <div class="p-6 space-y-4">
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Coin</label>
                                        <input name="coin" type="number"
                                            value="<?php echo e(old('coin', $product->coin ?? 0)); ?>"
                                            placeholder="0"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="coin"></p>
                                    </div>
</div>

                                <label class="flex items-center gap-2 text-sm">
                                    <input type="checkbox" name="is_affiliate" value="1" <?php if((bool) old('is_affiliate', $product->is_affiliate ?? 0)): echo 'checked'; endif; ?>>
                                    Enable Affiliate
                                </label>

                                <div class="space-y-2">
                                    <label class="text-sm font-medium">Commission Rate</label>
                                    <input name="affiliate_commission_rate" type="number" step="any"
                                        value="<?php echo e(old('affiliate_commission_rate', $product->affiliate_commission_rate ?? 0)); ?>"
                                        placeholder="0.00"
                                        class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                    <p class="text-sm text-red-600 hidden" data-err="affiliate_commission_rate"></p>
                                </div>

                                <div class="space-y-2">
                                    <label class="text-sm font-medium">Affiliate Type</label>
                                    <select name="affiliate_type"
                                        class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900 bg-white">
                                        <option value="discount" <?php if(old('affiliate_type', $product->affiliate_type ?? 'discount') === 'discount'): echo 'selected'; endif; ?>>Discount</option>
                                        <option value="flat" <?php if(old('affiliate_type', $product->affiliate_type ?? 'discount') === 'flat'): echo 'selected'; endif; ?>>Flat</option>
                                    </select>
                                    <p class="text-sm text-red-600 hidden" data-err="affiliate_type"></p>
                                </div>

                                <div class="space-y-2">
                                    <label class="text-sm font-medium">Affiliate Expiry</label>
                                    <input name="affiliate_expires_at" type="date"
                                        value="<?php echo e(old('affiliate_expires_at', $affiliateExpiresAtValue)); ?>"
                                        class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                    <p class="text-sm text-red-600 hidden" data-err="affiliate_expires_at"></p>
                                </div>
                            </div>
                        </div>

                        
                        <div class="border-2 border-gray-200 bg-white">
                            <div class="p-6 border-b border-gray-200">
                                <h3 class="text-lg font-bold">Product Image</h3>
                            </div>

                            <div class="p-6 space-y-6">
                                <div class="space-y-2">
                                    <div class="border-2 border-gray-200 bg-gray-50 p-3">
                                        <?php if($currentImageUrl): ?>
                                            <img id="currentImg" src="<?php echo e($currentImageUrl); ?>"
                                                class="w-full border border-gray-200 bg-white" alt="">

                                            <label class="flex items-center gap-2 text-sm text-gray-700 mt-3">
                                                <input type="checkbox" name="remove_image" value="1" id="removeImageChk">
                                                Remove current image
                                            </label>
                                        <?php else: ?>
                                            <div class="text-sm text-gray-500">No image uploaded.</div>
                                        <?php endif; ?>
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
<?php $__env->stopSection(); ?>

<?php $__env->startPush('script'); ?>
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
                <?php if(($isB2b ?? false)): ?>
                $("#sellPriceInput, #retailPriceInput").val($("#b2bPriceInput").val() || 0);
                <?php else: ?>
                $("#retailPriceInput").val($("#sellPriceInput").val() || 0);
                <?php endif; ?>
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
                            <?php if(($isB2b ?? false)): ?>
                            <td class="p-3 text-right">
                                <input type="number" step="any" min="0" value="${row.b2b ?? baseB2b}" data-var-b2b class="w-24 h-9 border-2 border-gray-200 px-2 text-right">
                                <input type="hidden" value="${row.b2b ?? baseB2b}" data-var-price>
                            </td>
                            <?php else: ?>
                            <td class="p-3 text-right">
                                <input type="number" step="any" min="0" value="${row.price ?? basePrice}" data-var-price class="w-24 h-9 border-2 border-gray-200 px-2 text-right">
                                <input type="hidden" value="0" data-var-b2b>
                            </td>
                            <?php endif; ?>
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
                    const retail = <?php echo json_encode((bool) ($isB2b ?? false), 15, 512) ?> ? b2b : parseFloat($(this).find("[data-var-price]").val() || 0);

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
                        url: "<?php echo e(route('store-panel.products.update', $product->id)); ?>",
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
                        window.location.href = res.redirect || "<?php echo e(route('store-panel.products.index')); ?>";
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
<?php $__env->stopPush(); ?>

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\aleefmart\alefmart-final\resources\views/store_panel/products/edit.blade.php ENDPATH**/ ?>