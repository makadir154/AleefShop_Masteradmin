<?php $__env->startSection('content'); ?>
    <?php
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
    ?>

    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <div class="mx-auto space-y-6">

            
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h1 class="text-3xl font-bold tracking-tight">Product Details</h1>
                    <p class="text-gray-500">
                        View product information, pricing, stock, options and movement history.
                    </p>
                </div>

                <div class="flex gap-2">
                    <a href="<?php echo e(route('store-panel.products.index')); ?>"
                        class="inline-flex items-center justify-center h-10 px-4 font-medium border-2 border-gray-200 hover:bg-gray-50">
                        ← Back
                    </a>

                    <a href="<?php echo e(route('store-panel.products.edit', $product->id)); ?>"
                        class="inline-flex items-center justify-center h-10 px-4 font-medium text-white bg-green-900 hover:bg-gray-800">
                        ✎ Edit
                    </a>
                </div>
            </div>

            
            <div class="border-2 border-gray-200 bg-white">
                <div class="p-6 border-b border-gray-200 flex flex-col lg:flex-row gap-6">

                    
                    <div class="w-full lg:w-[280px] shrink-0">
                        <?php if($currentImageUrl): ?>
                            <img src="<?php echo e($currentImageUrl); ?>"
                                class="w-full h-[240px] object-cover border-2 border-gray-200 bg-white"
                                alt="<?php echo e($product->name); ?>">
                        <?php else: ?>
                            <div
                                class="w-full h-[240px] border-2 border-gray-200 bg-gray-50 flex items-center justify-center text-gray-500">
                                No Image
                            </div>
                        <?php endif; ?>

                        <?php if($currentVideoUrl): ?>
                            <div class="mt-3">
                                <div class="text-xs font-semibold text-gray-700 mb-1">Product Video</div>
                                <video controls preload="metadata" class="w-full max-h-56 bg-black border border-gray-200">
                                    <source src="<?php echo e($currentVideoUrl); ?>">
                                </video>
                            </div>
                        <?php endif; ?>
                        <div class="mt-3 border-2 border-gray-200 p-3 text-xs text-gray-600 space-y-1">
                            <div>
                                <span class="font-semibold text-gray-800">Image:</span>
                                <?php echo e($imageName ?: '-'); ?>

                            </div>
                        </div>
                    </div>

                    
                    <div class="flex-1">
                        <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4">
                            <div>
                                <div class="text-2xl font-bold text-gray-900"><?php echo e($product->name); ?></div>

                                <div class="text-sm text-gray-500 font-mono mt-1">
                                    SKU: <?php echo e($product->sku ?? '-'); ?>

                                    • Code: <?php echo e($product->product_code ?? '-'); ?>

                                    • Barcode: <?php echo e($product->barcode ?? '-'); ?>

                                </div>

                                <div class="text-sm text-gray-500 mt-1">
                                    Slug: <span class="font-mono"><?php echo e($product->slug ?: '-'); ?></span>
                                </div>
                            </div>

                            <div class="flex flex-wrap gap-2">
                                <span class="inline-flex items-center px-3 h-9 text-sm font-semibold <?php echo e($statusBadge($statusValue)); ?>">
                                    <?php echo e(ucfirst($statusValue)); ?>

                                </span>

                                <?php if($product->is_approved): ?>
                                    <span class="inline-flex items-center px-3 h-9 text-sm font-semibold bg-blue-100 text-blue-800 border border-blue-200">
                                        Approved
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex items-center px-3 h-9 text-sm font-semibold bg-yellow-100 text-yellow-800 border border-yellow-200">
                                        Pending Approval
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>

                        
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-6">
                            <div class="border-2 border-gray-200 p-4">
                                <div class="text-xs text-gray-500">Main Category</div>
                                <div class="font-semibold text-gray-900">
                                    <?php echo e(optional($product->category)->name ?? ($categoryNames[$product->category_id] ?? '-')); ?>

                                </div>
                            </div>

                            <div class="border-2 border-gray-200 p-4">
                                <div class="text-xs text-gray-500">Unit</div>
                                <div class="font-semibold text-gray-900"><?php echo e($unitName); ?></div>
                            </div>

                            <div class="border-2 border-gray-200 p-4">
                                <div class="text-xs text-gray-500">Currency</div>
                                <div class="font-semibold text-gray-900">
                                    <?php echo e($product->currency_code ?: '-'); ?>

                                </div>
                            </div>

                            <div class="border-2 border-gray-200 p-4">
                                <div class="text-xs text-gray-500">Cost / Buy Price</div>
                                <div class="font-semibold text-gray-900 font-mono">
                                    <?php echo e($money($product->cost_price ?? $product->buy_price, $currency)); ?>

                                </div>
                            </div>

                            <div class="border-2 border-gray-200 p-4">
                                <div class="text-xs text-gray-500"><?php echo e(\App\StorePanel\Helpers\storeConfigHelper::isB2b() ? 'B2B Price' : 'Retail Price'); ?></div>
                                <div class="font-semibold text-gray-900 font-mono">
                                    <?php echo e($money($sellPrice, $currency)); ?>

                                </div>
                            </div>

                            <div class="border-2 border-gray-200 p-4">
                                <div class="text-xs text-gray-500">Point</div>
                                <div class="font-semibold text-gray-900 font-mono"><?php echo e(number_format((float) ($product->point ?? 0), 3)); ?></div>
                            </div>

                            <div class="border-2 border-gray-200 p-4">
                                <div class="text-xs text-gray-500">Discount</div>
                                <div class="font-semibold text-gray-900 font-mono">
                                    <?php echo e(number_format((float) ($product->discount ?? 0), 2)); ?>

                                    <span class="text-xs text-gray-500">(<?php echo e($product->discount_type ?? 'percent'); ?>)</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>


            
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="border-2 border-gray-200 bg-white p-5">
                    <div class="text-xs text-gray-500">Opening Stock</div>
                    <div class="text-2xl font-bold font-mono"><?php echo e($qty($openingStock ?? $product->stock)); ?></div>
                </div>

                <div class="border-2 border-gray-200 bg-white p-5">
                    <div class="text-xs text-gray-500">Total In</div>
                    <div class="text-2xl font-bold font-mono text-green-700"><?php echo e($qty($totalIn)); ?></div>
                </div>

                <div class="border-2 border-gray-200 bg-white p-5">
                    <div class="text-xs text-gray-500">Total Out</div>
                    <div class="text-2xl font-bold font-mono text-red-700"><?php echo e($qty($totalOut)); ?></div>
                </div>

                <div class="border-2 border-gray-200 bg-white p-5">
                    <div class="text-xs text-gray-500">Current Stock</div>
                    <div class="text-2xl font-bold font-mono text-gray-900"><?php echo e($qty($currentStock)); ?></div>

                    <?php if((float) $currentStock <= (float) ($product->min_stock ?? 0) && $product->track_stock): ?>
                        <div class="mt-2 text-xs font-semibold text-red-700">Low stock</div>
                    <?php endif; ?>
                </div>
            </div>

            
            <div class="border-2 border-gray-200 bg-white">
                <div class="p-5 border-b border-gray-200">
                    <h3 class="text-lg font-bold">Product Options</h3>
                    <p class="text-sm text-gray-500 mt-1">
                        Categories, variations, add-ons and attributes are shown as normal readable lists.
                    </p>
                </div>

                <div class="p-5 space-y-6">

                    
                    <div>
                        <div class="font-bold text-gray-900 mb-3">Categories</div>

                        <?php if(count(($categoryIdsArray) ?? [])): ?>
                            <div class="flex flex-wrap gap-2">
                                <?php $__currentLoopData = $categoryIdsArray; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <?php
                                        $catId = is_array($row) ? ($row['id'] ?? null) : $row;
                                        $position = is_array($row) ? ($row['position'] ?? $loop->iteration) : $loop->iteration;
                                        $catName = $categoryNames[(int) $catId] ?? '-';
                                        $isMain = (string) $catId === (string) $product->category_id || (int) $position === 1;
                                    ?>

                                    <span class="inline-flex items-center gap-2 px-3 py-2 text-sm border
                                        <?php echo e($isMain ? 'bg-green-100 text-green-800 border-green-200' : 'bg-gray-100 text-gray-700 border-gray-200'); ?>">
                                        <span class="font-semibold"><?php echo e($catName); ?></span>
                                        <span class="text-xs opacity-75">Position <?php echo e($position); ?></span>

                                        <?php if($isMain): ?>
                                            <span class="text-[10px] uppercase font-bold">Main</span>
                                        <?php endif; ?>
                                    </span>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </div>
                        <?php elseif($product->category_id): ?>
                            <div class="flex flex-wrap gap-2">
                                <span class="inline-flex items-center gap-2 px-3 py-2 text-sm border bg-green-100 text-green-800 border-green-200">
                                    <span class="font-semibold"><?php echo e(optional($product->category)->name ?? '-'); ?></span>
                                    <span class="text-[10px] uppercase font-bold">Main</span>
                                </span>
                            </div>
                        <?php else: ?>
                            <div class="border border-gray-200 p-4 text-sm text-gray-500">
                                No categories selected.
                            </div>
                        <?php endif; ?>
                    </div>

                    
                    <div>
                        <div class="font-bold text-gray-900 mb-3">Variations</div>

                        <?php if(count(($variationArray) ?? [])): ?>
                            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                                <?php $__currentLoopData = $variationArray; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $variation): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <div class="border border-gray-200 p-4">
                                        <?php if(!empty($variation['image'])): ?>
                                            <img src="<?php echo e($imageUrlFromName($variation['image'])); ?>"
                                                class="w-full h-32 object-cover border border-gray-200 mb-3"
                                                alt="<?php echo e($variation['type'] ?? 'Variation'); ?>">
                                        <?php endif; ?>
                                        <div class="font-bold text-gray-900 font-mono">
                                            <?php echo e($variation['type'] ?? $variation['name'] ?? '-'); ?>

                                        </div>

                                        <div class="mt-3 grid grid-cols-2 gap-3 text-sm">
                                            <div>
                                                <div class="text-xs text-gray-500">Price</div>
                                                <div class="font-semibold font-mono">
                                                    <?php echo e($money($variation['price'] ?? 0, $currency)); ?>

                                                </div>
                                            </div>

                                            <div>
                                                <div class="text-xs text-gray-500">Stock</div>
                                                <div class="font-semibold font-mono">
                                                    <?php echo e($qty($variation['stock'] ?? 0)); ?>

                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </div>
                        <?php else: ?>
                            <div class="border border-gray-200 p-4 text-sm text-gray-500">
                                No variations selected.
                            </div>
                        <?php endif; ?>
                    </div>

                    
                    <div>
                        <div class="font-bold text-gray-900 mb-3">Add-ons</div>

                        <?php if($addOnIds->count()): ?>
                            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                                <?php $__currentLoopData = $addOnIds; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $addonId): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <?php
                                        $addon = $addOnModels[$addonId] ?? null;
                                    ?>

                                    <div class="border border-gray-200 p-4">
                                        <div class="font-semibold text-gray-900">
                                            <?php echo e($addon?->name ?? ('Add-on #' . $addonId)); ?>

                                        </div>

                                        <div class="mt-1 text-sm text-gray-500">
                                            ID: <span class="font-mono"><?php echo e($addonId); ?></span>
                                        </div>

                                        <div class="mt-2 font-mono font-semibold">
                                            <?php echo e($addon ? $money($addon->price, $currency) : '-'); ?>

                                        </div>
                                    </div>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </div>
                        <?php else: ?>
                            <div class="border border-gray-200 p-4 text-sm text-gray-500">
                                No add-ons selected.
                            </div>
                        <?php endif; ?>
                    </div>

                    
                    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
                        <div>
                            <div class="font-bold text-gray-900 mb-3">Attributes</div>

                            <div class="border border-gray-200 p-4 min-h-[80px]">
                                <?php $__empty_1 = true; $__currentLoopData = $attributeIds; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $attributeId): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                    <span class="inline-flex items-center px-3 py-1 mr-2 mb-2 text-sm bg-gray-100 text-gray-800 border border-gray-200">
                                        <?php echo e($attributeNames[$attributeId] ?? ('Attribute #' . $attributeId)); ?>

                                    </span>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                    <div class="text-sm text-gray-500">No attributes selected.</div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div>
                            <div class="font-bold text-gray-900 mb-3">Choice Options</div>

                            <div class="border border-gray-200 p-4 min-h-[80px] space-y-3">
                                <?php $__empty_1 = true; $__currentLoopData = $choiceOptionArray; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $option): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                    <?php
                                        $title = $option['title'] ?? $option['name'] ?? 'Option';
                                        $options = $option['options'] ?? [];
                                    ?>

                                    <div>
                                        <div class="text-sm font-semibold text-gray-900 mb-1"><?php echo e($title); ?></div>

                                        <div class="flex flex-wrap gap-2">
                                            <?php $__empty_2 = true; $__currentLoopData = $options; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_2 = false; ?>
                                                <span class="inline-flex px-2.5 py-1 text-xs bg-green-50 text-green-800 border border-green-200">
                                                    <?php echo e($value); ?>

                                                </span>
                                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_2): ?>
                                                <span class="text-xs text-gray-500">No values</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                    <div class="text-sm text-gray-500">No choice options selected.</div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    
                    <div>
                        <div class="font-bold text-gray-900 mb-3">Food Variations</div>

                        <?php if(count(($foodVariationArray) ?? [])): ?>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <?php $__currentLoopData = $foodVariationArray; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $fv): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <?php
                                        $fvValues = $fv['values'] ?? $fv['options'] ?? [];
                                    ?>

                                    <div class="border border-gray-200 p-4">
                                        <div class="font-semibold text-gray-900">
                                            <?php echo e($fv['name'] ?? $fv['title'] ?? '-'); ?>

                                        </div>

                                        <div class="mt-1 text-sm text-gray-500">
                                            Type: <?php echo e($fv['type'] ?? '-'); ?>

                                            • Required: <?php echo e(!empty($fv['required']) ? 'Yes' : 'No'); ?>

                                        </div>

                                        <div class="mt-3 flex flex-wrap gap-2">
                                            <?php $__empty_1 = true; $__currentLoopData = $fvValues; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                                <span class="inline-flex px-2 py-0.5 text-xs bg-gray-100 text-gray-800 border border-gray-200">
                                                    <?php echo e(is_array($value) ? ($value['label'] ?? $value['option_name'] ?? $value['name'] ?? '-') : $value); ?>

                                                </span>
                                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                                <span class="text-xs text-gray-500">No values</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </div>
                        <?php else: ?>
                            <div class="border border-gray-200 p-4 text-sm text-gray-500">
                                No food variations selected.
                            </div>
                        <?php endif; ?>
                    </div>

                    
                    <div>
                        <div class="font-bold text-gray-900 mb-3">Images</div>

                        <?php if($imagesArray): ?>
                            <div class="grid grid-cols-2 md:grid-cols-4 xl:grid-cols-6 gap-4">
                                <?php $__currentLoopData = $imagesArray; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $imgRow): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <?php
                                        $imgName = is_array($imgRow) ? ($imgRow['img'] ?? null) : $imgRow;
                                        $imgUrl = $imageUrlFromName($imgName);
                                    ?>

                                    <div class="border border-gray-200 p-2">
                                        <?php if($imgUrl): ?>
                                            <img src="<?php echo e($imgUrl); ?>" class="w-full h-24 object-cover border border-gray-100" alt="">
                                        <?php else: ?>
                                            <div class="w-full h-24 bg-gray-50 flex items-center justify-center text-xs text-gray-500">
                                                No image
                                            </div>
                                        <?php endif; ?>

                                        <div class="mt-2 text-[11px] text-gray-500 break-all">
                                            <?php echo e($imgName ?: '-'); ?>

                                        </div>
                                    </div>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </div>
                        <?php else: ?>
                            <div class="border border-gray-200 p-4 text-sm text-gray-500">
                                No extra images selected.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>


            
            <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">

                
                <div class="border-2 border-gray-200 bg-white">
                    <div class="p-5 border-b border-gray-200">
                        <h3 class="text-lg font-bold">Pricing, Tax & Discount</h3>
                    </div>

                    <div class="p-5 grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="border border-gray-200 p-3">
                            <div class="text-xs text-gray-500">Currency</div>
                            <div class="font-semibold"><?php echo e($product->currency_code ?: '-'); ?></div>
                        </div>

                        <div class="border border-gray-200 p-3">
                            <div class="text-xs text-gray-500">Tax</div>
                            <div class="font-semibold font-mono">
                                <?php echo e(number_format((float) ($product->tax ?? 0), 2)); ?>

                                <span class="text-xs text-gray-500">(<?php echo e($product->tax_type ?? 'percent'); ?>)</span>
                            </div>
                        </div>

                        <div class="border border-gray-200 p-3">
                            <div class="text-xs text-gray-500">Taxable</div>
                            <div class="font-semibold"><?php echo e($yesNo($product->is_taxable)); ?></div>
                        </div>

                        <div class="border border-gray-200 p-3">
                            <div class="text-xs text-gray-500">Effective Price</div>
                            <div class="font-semibold font-mono">
                                <?php echo e($money($effectivePrice, $currency)); ?>

                            </div>
                        </div>
                    </div>
                </div>

                
                <div class="border-2 border-gray-200 bg-white">
                    <div class="p-5 border-b border-gray-200">
                        <h3 class="text-lg font-bold">Stock & Unit</h3>
                    </div>

                    <div class="p-5 grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="border border-gray-200 p-3">
                            <div class="text-xs text-gray-500">Stock Tracking</div>
                            <div class="font-semibold"><?php echo e($product->track_stock ? 'Enabled' : 'Disabled'); ?></div>
                        </div>

                        <div class="border border-gray-200 p-3">
                            <div class="text-xs text-gray-500">Min Stock</div>
                            <div class="font-semibold font-mono"><?php echo e($qty($product->min_stock)); ?></div>
                        </div>

                        <div class="border border-gray-200 p-3">
                            <div class="text-xs text-gray-500">Maximum Cart Quantity</div>
                            <div class="font-semibold font-mono"><?php echo e($product->maximum_cart_quantity ?: '-'); ?></div>
                        </div>

                        <div class="border border-gray-200 p-3">
                            <div class="text-xs text-gray-500">Unit ID</div>
                            <div class="font-semibold font-mono"><?php echo e($product->unit_id ?: '-'); ?></div>
                        </div>
                    </div>
                </div>

                
                <div class="border-2 border-gray-200 bg-white">
                    <div class="p-5 border-b border-gray-200">
                        <h3 class="text-lg font-bold">Flags</h3>
                    </div>

                    <div class="p-5 flex flex-wrap gap-2">
                        <span class="px-3 py-1 border text-sm <?php echo e($flagClass($product->recommended)); ?>">
                            Recommended: <?php echo e($yesNo($product->recommended)); ?>

                        </span>

                        <span class="px-3 py-1 border text-sm <?php echo e($flagClass($product->organic)); ?>">
                            Organic: <?php echo e($yesNo($product->organic)); ?>

                        </span>

                        <span class="px-3 py-1 border text-sm <?php echo e($flagClass($product->is_halal)); ?>">
                            Halal: <?php echo e($yesNo($product->is_halal)); ?>

                        </span>

                        <span class="px-3 py-1 border text-sm <?php echo e($flagClass($product->veg)); ?>">
                            Veg: <?php echo e($yesNo($product->veg)); ?>

                        </span>
                    </div>
                </div>

                <?php if(\App\StorePanel\Helpers\storeConfigHelper::supports('medicine_fields')): ?>
                
                <div class="border-2 border-gray-200 bg-white">
                    <div class="p-5 border-b border-gray-200">
                        <h3 class="text-lg font-bold">Medicine, Batch & Expiry</h3>
                    </div>

                    <div class="p-5 grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="border border-gray-200 p-3">
                            <div class="text-xs text-gray-500">Medicine Form</div>
                            <div class="font-semibold">
                                <?php echo e(optional($product->medicinForm)->name ?? '-'); ?>

                            </div>
                        </div>

                        <div class="border border-gray-200 p-3">
                            <div class="text-xs text-gray-500">Generic</div>
                            <div class="font-semibold">
                                <?php echo e(optional($product->generic)->name ?? '-'); ?>

                            </div>
                        </div>

                        <div class="border border-gray-200 p-3">
                            <div class="text-xs text-gray-500">Batch No</div>
                            <div class="font-semibold font-mono"><?php echo e($product->batch_no ?: '-'); ?></div>
                        </div>

                        <div class="border border-gray-200 p-3">
                            <div class="text-xs text-gray-500">MFG Date</div>
                            <div class="font-semibold font-mono"><?php echo e($dateValue($product->manufactured_at)); ?></div>
                        </div>

                        <div class="border border-gray-200 p-3">
                            <div class="text-xs text-gray-500">Expiry Date</div>
                            <div class="font-semibold font-mono"><?php echo e($dateValue($product->expiry_date)); ?></div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                
                <div class="border-2 border-gray-200 bg-white">
                    <div class="p-5 border-b border-gray-200">
                        <h3 class="text-lg font-bold">Availability & Rating</h3>
                    </div>

                    <div class="p-5 grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="border border-gray-200 p-3">
                            <div class="text-xs text-gray-500">Available Start</div>
                            <div class="font-semibold font-mono"><?php echo e($timeValue($product->available_time_starts)); ?></div>
                        </div>

                        <div class="border border-gray-200 p-3">
                            <div class="text-xs text-gray-500">Available End</div>
                            <div class="font-semibold font-mono"><?php echo e($timeValue($product->available_time_ends)); ?></div>
                        </div>

                        <div class="border border-gray-200 p-3">
                            <div class="text-xs text-gray-500">Order Count</div>
                            <div class="font-semibold font-mono"><?php echo e($product->order_count ?? 0); ?></div>
                        </div>

                        <div class="border border-gray-200 p-3">
                            <div class="text-xs text-gray-500">Average Rating</div>
                            <div class="font-semibold font-mono">
                                <?php echo e(number_format((float) ($product->avg_rating ?? 0), 2)); ?>

                                / <?php echo e($product->rating_count ?? 0); ?> ratings
                            </div>
                        </div>
                    </div>
                </div>

                            </div>

            
            <div class="border-2 border-gray-200 bg-white">
                <div class="p-5 border-b border-gray-200">
                    <h3 class="text-lg font-bold">Description</h3>
                </div>

                <div class="p-5 text-gray-800 whitespace-pre-line">
                    <?php echo e($product->description ?: '—'); ?>

                </div>
            </div>


            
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
                                <?php $__empty_1 = true; $__currentLoopData = $history; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-4 py-3 font-mono text-xs text-gray-700">
                                            <?php echo e(\Carbon\Carbon::parse($m->date)->format('Y-m-d')); ?>

                                        </td>

                                        <td class="px-4 py-3">
                                            <?php if($m->type === 'in'): ?>
                                                <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-semibold bg-green-100 text-green-800 border border-green-200">
                                                    IN
                                                </span>
                                            <?php else: ?>
                                                <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-semibold bg-red-100 text-red-800 border border-red-200">
                                                    OUT
                                                </span>
                                            <?php endif; ?>
                                        </td>

                                        <td class="px-4 py-3 font-mono font-semibold text-right">
                                            <?php echo e($qty($m->quantity)); ?>

                                        </td>

                                        <td class="px-4 py-3">
                                            <div class="text-gray-900">
                                                <?php echo e($m->source ? strtoupper($m->source) : '-'); ?>


                                                <?php if($m->source_id): ?>
                                                    <span class="text-xs text-gray-500 font-mono">
                                                        #<?php echo e($m->source_id); ?>

                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </td>

                                        <td class="px-4 py-3 text-gray-700">
                                            <?php echo e($m->note ?: '—'); ?>

                                        </td>
                                    </tr>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                    <tr>
                                        <td colspan="5" class="px-4 py-6 text-center text-gray-500">
                                            No stock movements found.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">
                        <?php echo e($history->links()); ?>

                    </div>
                </div>
            </div>

        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\alefmart_main\resources\views/store_panel/products/show.blade.php ENDPATH**/ ?>