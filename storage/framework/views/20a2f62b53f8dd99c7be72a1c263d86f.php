<?php $__env->startSection('content'); ?>
    <?php
        $deliveryFrom = old('delivery_time_from', 30);
        $deliveryTo = old('delivery_time_to', 60);
        $deliveryUnit = old('delivery_time_unit', 'Minutes');

        if (!old('delivery_time_from') && !old('delivery_time_to') && !empty($store->delivery_time)) {
            if (preg_match('/(\d+)\s*-\s*(\d+)\s*([a-zA-Z]+)/', $store->delivery_time, $m)) {
                $deliveryFrom = $m[1];
                $deliveryTo = $m[2];

                $unit = strtolower($m[3]);
                $deliveryUnit = match ($unit) {
                    'hour', 'hours', 'hr', 'hrs' => 'Hours',
                    'day', 'days' => 'Days',
                    default => 'Minutes',
                };
            }
        }

        $gst = json_decode($store->gst ?? '{}', true) ?: [];
        $gstStatus = (string) old('gst_status', ($gst['status'] ?? '0') == '1' ? '1' : '0') === '1';
        $gstCode = old('gst_code', $gst['code'] ?? null);

        $selectedCurrency = old('currency_code', $store->currency_code);
        $selectedCountry = old('country_code', $store->country_code);
        $selectedModuleId = (int) old('module_id', $store->module_id);

        $countryOptionCode = null;
        if ($selectedCurrency) {
            $countryOptionCode = $currencies->firstWhere('currency_code', $selectedCurrency)?->currency_code;
        }
        if (!$countryOptionCode && $selectedCountry) {
            $countryOptionCode = $currencies->firstWhere('country_code', $selectedCountry)?->currency_code;
        }
    ?>

    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <div class="mx-auto space-y-6">

            <div>
                <h1 class="text-2xl font-extrabold tracking-tight flex items-center gap-2">
                    ⚙️ Store Setup
                </h1>
            </div>

            <?php if(session('success')): ?>
                <div class="border border-emerald-200 bg-emerald-50 text-emerald-700 px-4 py-3 rounded-lg">
                    <?php echo e(session('success')); ?>

                </div>
            <?php endif; ?>

            <?php if($errors->any()): ?>
                <div class="border border-red-200 bg-red-50 text-red-700 px-4 py-3 rounded-lg">
                    Please fix the highlighted fields.
                </div>
            <?php endif; ?>

            <form method="POST" action="<?php echo e(route('store-panel.store-settings.update')); ?>" class="space-y-6">
                <?php echo csrf_field(); ?>
                <?php echo method_field('PUT'); ?>

                
                <div class="bg-white border border-gray-200 rounded-xl shadow-sm">
                    <div class="px-5 py-4 border-b border-gray-200 font-bold">
                        ⚙️ Store Settings
                    </div>

                    <div class="p-5 grid grid-cols-1 md:grid-cols-3 gap-4">
                        <label class="flex items-center justify-between border rounded-lg px-4 py-3">
                            <span class="font-semibold text-sm">Scheduled Order</span>
                            <input type="checkbox" name="schedule_order" value="1" class="accent-emerald-700"
                                <?php if(old('schedule_order', $store->schedule_order)): echo 'checked'; endif; ?>>
                        </label>

                        <label class="flex items-center justify-between gap-4 border rounded-lg px-4 py-3">
                            <span>
                                <span class="block font-semibold text-sm">Take Away</span>
                                <span class="block text-xs text-gray-500 mt-1">Walk-in POS order collected from the store.</span>
                            </span>
                            <input type="checkbox" name="take_away" value="1" class="accent-emerald-700"
                                <?php if(old('take_away', $store->take_away ?? true)): echo 'checked'; endif; ?>>
                        </label>

                        <label class="flex items-center justify-between gap-4 border rounded-lg px-4 py-3">
                            <span>
                                <span class="block font-semibold text-sm">Allow Home Delivery</span>
                                <span class="block text-xs text-gray-500 mt-1">Show Home Delivery in POS and require customer delivery details.</span>
                            </span>
                            <input id="allowHomeDelivery" type="checkbox" name="allow_home_delivery" value="1" class="accent-emerald-700"
                                <?php if(old('allow_home_delivery', $config->allow_home_delivery ?? $store->delivery ?? false)): echo 'checked'; endif; ?>>
                        </label>

                        <label class="flex items-center justify-between gap-4 border rounded-lg px-4 py-3">
                            <span>
                                <span class="block font-semibold text-sm">Allow Online / E-commerce Delivery</span>
                                <span class="block text-xs text-gray-500 mt-1">Show E-commerce Delivery in POS and enable Online Delivery Assignments for this store.</span>
                            </span>
                            <input id="allowOnlineDelivery" type="checkbox" name="allow_online_delivery" value="1" class="accent-emerald-700"
                                <?php if(old('allow_online_delivery', $config->allow_online_delivery ?? false)): echo 'checked'; endif; ?>>
                        </label>

                        <label class="flex items-center justify-between gap-4 border rounded-lg px-4 py-3">
                            <span>
                                <span class="block font-semibold text-sm">Use Own Delivery Men</span>
                                <span class="block text-xs text-gray-500 mt-1">Allow cashier to assign an active delivery man from POS.</span>
                            </span>
                            <input id="selfDeliverySystem" type="checkbox" name="self_delivery_system" value="1" class="accent-emerald-700"
                                <?php if(old('self_delivery_system', $store->self_delivery_system ?? false)): echo 'checked'; endif; ?>>
                        </label>

                        <label class="flex items-center justify-between border rounded-lg px-4 py-3">
                            <span class="font-semibold text-sm">Halal Tag Status</span>
                            <input type="checkbox" name="halal_tag_status" value="1" class="accent-emerald-700"
                                <?php if(old('halal_tag_status', $config->halal_tag_status)): echo 'checked'; endif; ?>>
                        </label>

                        <label class="flex items-center justify-between gap-4 border rounded-lg px-4 py-3">
                            <span>
                                <span class="block font-semibold text-sm">Allow Negative Stock Sale</span>
                                <span class="block text-xs text-gray-500 mt-1">Permit Grocery POS and Pharmacy POS to sell beyond available quantity.</span>
                            </span>
                            <input type="checkbox" name="allow_negative_stock_sale" value="1" class="accent-emerald-700"
                                <?php if(old('allow_negative_stock_sale', $config->allow_negative_stock_sale ?? false)): echo 'checked'; endif; ?>>
                        </label>

                        <label class="flex items-center justify-between gap-4 border rounded-lg px-4 py-3 md:col-span-2">
                            <span>
                                <span class="block font-semibold text-sm">GRN (Goods Received Note)</span>
                                <span class="block text-xs text-gray-500 mt-1">When active, a purchase does not change stock. Stock is added only after the GRN is completed, with batch number, lot number, production date and expiry date.</span>
                            </span>
                            <input type="checkbox" name="grn_enabled" value="1" class="accent-emerald-700"
                                <?php if(old('grn_enabled', $config->grn_enabled ?? false)): echo 'checked'; endif; ?>>
                        </label>
                    </div>
                </div>

                <?php $__errorArgs = ['take_away'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                    <div class="border border-red-200 bg-red-50 text-red-700 px-4 py-3 rounded-lg"><?php echo e($message); ?></div>
                <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>

                
                <div class="bg-white border border-gray-200 rounded-xl shadow-sm">
                    <div class="px-5 py-4 border-b border-gray-200 flex items-center justify-between gap-3">
                        <div>
                            <div class="font-bold">🚚 Delivery Men</div>
                            <p class="text-sm text-gray-500 mt-1">Used for POS Home Delivery and Online / E-commerce Delivery.</p>
                        </div>
                        <?php if(\Illuminate\Support\Facades\Route::has('store-panel.delivery-men.index')): ?>
                            <a href="<?php echo e(route('store-panel.delivery-men.index')); ?>" class="h-10 px-4 rounded-lg bg-[#107980] text-white font-bold inline-flex items-center justify-center">Manage Delivery Men</a>
                        <?php endif; ?>
                    </div>
                    <div class="p-5">
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-4">
                            <div class="border rounded-lg p-3"><div class="text-xs text-gray-500">Total Delivery Men</div><div class="text-xl font-extrabold"><?php echo e((int) ($deliveryManCount ?? 0)); ?></div></div>
                            <div class="border rounded-lg p-3"><div class="text-xs text-gray-500">Active / Available</div><div class="text-xl font-extrabold text-emerald-700"><?php echo e((int) ($activeDeliveryManCount ?? 0)); ?></div></div>
                        </div>
                        <?php if(($deliveryMen ?? collect())->count()): ?>
                            <div class="overflow-x-auto border rounded-lg">
                                <table class="w-full text-sm">
                                    <thead class="bg-gray-50"><tr><th class="text-left px-3 py-2">Name</th><th class="text-left px-3 py-2">Phone</th><th class="text-left px-3 py-2">Status</th><th class="text-right px-3 py-2">Current Orders</th></tr></thead>
                                    <tbody class="divide-y">
                                        <?php $__currentLoopData = $deliveryMen; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $dm): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <tr>
                                                <td class="px-3 py-2 font-semibold"><?php echo e(trim(($dm->f_name ?? '') . ' ' . ($dm->l_name ?? '')) ?: ('Delivery Man #' . $dm->id)); ?></td>
                                                <td class="px-3 py-2"><?php echo e($dm->phone ?: '-'); ?></td>
                                                <td class="px-3 py-2"><?php echo e(($dm->status && $dm->active && $dm->application_status === 'approved') ? 'Available' : ucfirst((string) ($dm->application_status ?: 'inactive'))); ?></td>
                                                <td class="px-3 py-2 text-right font-mono"><?php echo e((int) ($dm->current_orders ?? 0)); ?></td>
                                            </tr>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="border border-dashed rounded-lg p-5 text-sm text-gray-500 text-center">No delivery man added yet. Add delivery men before assigning delivery orders.</div>
                        <?php endif; ?>
                    </div>
                </div>

                
                <div class="bg-white border border-gray-200 rounded-xl shadow-sm">
                    <div class="px-5 py-4 border-b border-gray-200">
                        <div class="font-bold">🎯 Default Loyalty Point Settings</div>
                        <p class="text-sm text-gray-500 mt-1">
                            Product-specific points are used first. When a product has no points, the default rate below is used.
                        </p>
                    </div>

                    <div class="p-5 grid grid-cols-1 md:grid-cols-3 gap-5">
                        <div class="border rounded-lg p-4 space-y-4">
                            <label class="flex items-center justify-between gap-4">
                                <span>
                                    <span class="block font-semibold text-sm">Default Product Point Applicable</span>
                                    <span class="block text-xs text-gray-500 mt-1">Apply only when the item's own point value is zero.</span>
                                </span>
                                <input id="defaultPointApplicable" type="checkbox" name="default_point_applicable" value="1"
                                    class="accent-emerald-700"
                                    <?php if(old('default_point_applicable', $config->default_point_applicable ?? false)): echo 'checked'; endif; ?>>
                            </label>

                            <div>
                                <label class="text-sm font-semibold">Point per 1 Currency Value</label>
                                <input id="pointPerCurrency" name="point_per_currency" type="number" min="0" step="0.001"
                                    value="<?php echo e(old('point_per_currency', $config->point_per_currency ?? 1)); ?>"
                                    class="mt-2 w-full h-11 border rounded-lg px-3"
                                    placeholder="1.000">
                                <p class="text-xs text-gray-500 mt-1">Example: rate 1 and product price 10 = 10 points.</p>
                                <?php $__errorArgs = ['point_per_currency'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                    <p class="mt-1 text-sm text-red-600"><?php echo e($message); ?></p>
                                <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                            </div>

                            <div class="rounded-lg border border-amber-200 bg-amber-50 p-3">
                                <div class="flex items-center justify-between gap-4">
                                    <span>
                                        <span class="block font-semibold text-sm">Allow Negative Reward Wallet</span>
                                        <span class="block text-xs text-gray-500 mt-1">When off, customer rewards are limited by the store point wallet balance. When on, rewards may take the store point wallet below zero.</span>
                                    </span>
                                    <input type="checkbox" name="allow_negative_point_balance" value="1" class="accent-emerald-700"
                                        <?php if(old('allow_negative_point_balance', $config->allow_negative_point_balance ?? false)): echo 'checked'; endif; ?>>
                                </div>
                                <div class="mt-3 text-xs font-semibold text-gray-700">Current reward wallet balance: <span class="font-mono"><?php echo e(number_format((float) ($store->coin ?? 0), 3)); ?></span></div>
                            </div>
                        </div>

                        <div class="border rounded-lg p-4 space-y-4">
                            <label class="flex items-center justify-between gap-4">
                                <span>
                                    <span class="block font-semibold text-sm uppercase">POINT REDEEM</span>
                                    <span class="block text-xs text-gray-500 mt-1">Allow this store's customers to use their loyalty points as payment in POS.</span>
                                </span>
                                <input id="pointRedeemEnabled" type="checkbox" name="point_redeem_enabled" value="1"
                                    class="accent-emerald-700"
                                    <?php if(old('point_redeem_enabled', $config->point_redeem_enabled ?? true)): echo 'checked'; endif; ?>>
                            </label>

                            <div>
                                <label class="text-sm font-semibold">Redemption Value per Point (<?php echo e(\App\StorePanel\Helpers\storeConfigHelper::currencySymbol()); ?>)</label>
                                <input id="pointValuePerPoint" name="point_value_per_point" type="number"
                                    min="0.000001" step="0.000001"
                                    value="<?php echo e(old('point_value_per_point', $config->point_value_per_point ?? $defaultPointValuePerPoint)); ?>"
                                    class="mt-2 w-full h-11 border rounded-lg px-3"
                                    placeholder="0.010000" required>
                                <p class="text-xs text-gray-500 mt-1">Money value of one point. Example: 0.10 means 1 point = 0.10 and 10 points = 1.00.</p>
                                <?php $__errorArgs = ['point_value_per_point'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                    <p class="mt-1 text-sm text-red-600"><?php echo e($message); ?></p>
                                <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                            </div>

                            <div>
                                <label class="text-sm font-semibold">Minimum Redeem Points by Customer</label>
                                <input id="minimumRedeemPoint" name="minimum_redeem_point" type="number"
                                    min="0" step="0.001"
                                    value="<?php echo e(old('minimum_redeem_point', $config->minimum_redeem_point ?? 0)); ?>"
                                    class="mt-2 w-full h-11 border rounded-lg px-3"
                                    placeholder="0.000">
                                <p class="text-xs text-gray-500 mt-1">Minimum points a customer must redeem in one POS transaction. Set 0 for no minimum.</p>
                                <?php $__errorArgs = ['minimum_redeem_point'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                    <p class="mt-1 text-sm text-red-600"><?php echo e($message); ?></p>
                                <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                            </div>

                            <p class="text-xs text-gray-500">This store-level option works only when Customer Loyalty Points are enabled in the Admin Panel.</p>
                        </div>

                        <div class="border rounded-lg p-4 space-y-4">
                            <label class="flex items-center justify-between gap-4">
                                <span>
                                    <span class="block font-semibold text-sm">Courier Point Applicable</span>
                                    <span class="block text-xs text-gray-500 mt-1">Award points to the selected sender/customer when a shipment is booked.</span>
                                </span>
                                <input id="courierPointApplicable" type="checkbox" name="courier_point_applicable" value="1"
                                    class="accent-emerald-700"
                                    <?php if(old('courier_point_applicable', $config->courier_point_applicable ?? false)): echo 'checked'; endif; ?>>
                            </label>

                            <div>
                                <label class="text-sm font-semibold">Courier Point per 1 Charge Value</label>
                                <input id="courierPointPerCurrency" name="courier_point_per_currency" type="number" min="0" step="0.001"
                                    value="<?php echo e(old('courier_point_per_currency', $config->courier_point_per_currency ?? 1)); ?>"
                                    class="mt-2 w-full h-11 border rounded-lg px-3"
                                    placeholder="1.000">
                                <p class="text-xs text-gray-500 mt-1">A courier service can override this rate from Courier Service Pricing.</p>
                                <?php $__errorArgs = ['courier_point_per_currency'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                    <p class="mt-1 text-sm text-red-600"><?php echo e($message); ?></p>
                                <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                            </div>
                        </div>
                    </div>
                </div>

                
                <div class="bg-white border border-gray-200 rounded-xl shadow-sm">
                    <div class="px-5 py-4 border-b border-gray-200 font-bold">
                        ⚙️ Store Basic Settings
                    </div>

                    <div class="p-5 grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="text-sm font-semibold">Store Category</label>
                            <select name="module_id" class="mt-2 w-full h-11 border rounded-lg px-3" data-no-search>
                                <option value="">Select Store Category</option>
                                <?php $__currentLoopData = $modules; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $moduleOption): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($moduleOption->id); ?>" <?php if($selectedModuleId === (int) $moduleOption->id): echo 'selected'; endif; ?>>
                                        <?php echo e($moduleOption->module_name); ?>

                                    </option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>

                            <?php $__errorArgs = ['module_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                <p class="mt-1 text-sm text-red-600"><?php echo e($message); ?></p>
                            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>

                        <div>
                            <label class="text-sm font-semibold">Store Country</label>
                            <select id="countrySelect" name="country_code" class="mt-2 w-full h-11 border rounded-lg px-3">
                                <option value="">Select Country</option>

                                <?php $__currentLoopData = $currencies; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $currency): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option
                                        value="<?php echo e($currency->country_code); ?>"
                                        data-currency-code="<?php echo e($currency->currency_code); ?>"
                                        <?php if($countryOptionCode === $currency->currency_code): echo 'selected'; endif; ?>
                                    >
                                        <?php echo e($currency->country); ?> (<?php echo e($currency->currency_code); ?>)
                                    </option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>

                            <?php $__errorArgs = ['country_code'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                <p class="mt-1 text-sm text-red-600"><?php echo e($message); ?></p>
                            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>

                        <div>
                            <label class="text-sm font-semibold">Store Currency</label>
                            <select id="currencySelect" name="currency_code" class="mt-2 w-full h-11 border rounded-lg px-3">
                                <option value="">Select Currency</option>

                                <?php $__currentLoopData = $currencies; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $currency): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option
                                        value="<?php echo e($currency->currency_code); ?>"
                                        data-country-code="<?php echo e($currency->country_code); ?>"
                                        <?php if($selectedCurrency === $currency->currency_code): echo 'selected'; endif; ?>
                                    >
                                        <?php echo e($currency->currency_code); ?> - <?php echo e($currency->country); ?>

                                        <?php if($currency->currency_symbol): ?>
                                            (<?php echo e($currency->currency_symbol); ?>)
                                        <?php endif; ?>
                                    </option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>

                            <?php $__errorArgs = ['currency_code'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                <p class="mt-1 text-sm text-red-600"><?php echo e($message); ?></p>
                            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>

                        <div>
                            <label class="text-sm font-semibold">Minimum Order Amount</label>
                            <input name="minimum_order" value="<?php echo e(old('minimum_order', $store->minimum_order)); ?>"
                                class="mt-2 w-full h-11 border rounded-lg px-3">

                            <?php $__errorArgs = ['minimum_order'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                <p class="mt-1 text-sm text-red-600"><?php echo e($message); ?></p>
                            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>

                        <div>
                            <label class="text-sm font-semibold">Minimum Processing Time</label>
                            <input name="minimum_processing_time"
                                value="<?php echo e(old('minimum_processing_time', $store->order_place_to_schedule_interval)); ?>"
                                class="mt-2 w-full h-11 border rounded-lg px-3">

                            <?php $__errorArgs = ['minimum_processing_time'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                <p class="mt-1 text-sm text-red-600"><?php echo e($message); ?></p>
                            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>

                        <div>
                            <label class="text-sm font-semibold">Approx Delivery Time</label>
                            <div class="mt-2 grid grid-cols-3 gap-2">
                                <input name="delivery_time_from" value="<?php echo e($deliveryFrom); ?>"
                                    class="h-11 border rounded-lg px-3">

                                <input name="delivery_time_to" value="<?php echo e($deliveryTo); ?>"
                                    class="h-11 border rounded-lg px-3">

                                <select name="delivery_time_unit" class="h-11 border rounded-lg px-3">
                                    <option value="Minutes" <?php if($deliveryUnit === 'Minutes'): echo 'selected'; endif; ?>>Minutes</option>
                                    <option value="Hours" <?php if($deliveryUnit === 'Hours'): echo 'selected'; endif; ?>>Hours</option>
                                    <option value="Days" <?php if($deliveryUnit === 'Days'): echo 'selected'; endif; ?>>Days</option>
                                </select>
                            </div>

                            <?php $__errorArgs = ['delivery_time_from'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                <p class="mt-1 text-sm text-red-600"><?php echo e($message); ?></p>
                            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>

                            <?php $__errorArgs = ['delivery_time_to'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                <p class="mt-1 text-sm text-red-600"><?php echo e($message); ?></p>
                            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>

                            <?php $__errorArgs = ['delivery_time_unit'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                <p class="mt-1 text-sm text-red-600"><?php echo e($message); ?></p>
                            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>

                        <div>
                            <label class="text-sm font-semibold">Minimum Stock For Warning</label>
                            <input name="minimum_stock_for_warning"
                                value="<?php echo e(old('minimum_stock_for_warning', $config->minimum_stock_for_warning)); ?>"
                                class="mt-2 w-full h-11 border rounded-lg px-3">

                            <?php $__errorArgs = ['minimum_stock_for_warning'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                <p class="mt-1 text-sm text-red-600"><?php echo e($message); ?></p>
                            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>

                        <div>
                            <label class="text-sm font-semibold">GST</label>
                            <div class="mt-2 flex gap-2">
                                <input type="checkbox" name="gst_status" value="1" class="accent-emerald-700"
                                    <?php if($gstStatus): echo 'checked'; endif; ?>>

                                <input name="gst_code" value="<?php echo e($gstCode); ?>"
                                    class="w-full h-11 border rounded-lg px-3" placeholder="GST code">
                            </div>

                            <?php $__errorArgs = ['gst_code'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                <p class="mt-1 text-sm text-red-600"><?php echo e($message); ?></p>
                            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>
                    </div>

                    <div class="px-5 pb-5 flex justify-end gap-3">
                        <button type="reset" class="h-11 px-6 rounded-lg bg-gray-100 font-bold">
                            Reset
                        </button>

                        <button type="submit"
                            class="h-11 px-6 rounded-lg bg-[#107980] hover:bg-[#0d665d] text-white font-bold">
                            Update
                        </button>
                    </div>
                </div>

                
                <div class="bg-white border border-gray-200 rounded-xl shadow-sm">
                    <div class="px-5 py-4 border-b border-gray-200 font-bold">
                        🏪 Store Meta Data
                    </div>

                    <div class="p-5 grid grid-cols-1 lg:grid-cols-2 gap-6">
                        <div>
                            <div class="flex gap-5 border-b mb-4">
                                <button type="button" class="pb-3 border-b-2 border-[#107980] text-[#107980] font-bold">
                                    Default
                                </button>

                                <button type="button" class="pb-3 text-gray-600">
                                    English(EN)
                                </button>
                            </div>

                            <label class="text-sm font-semibold">Meta Title</label>
                            <input name="meta_title" value="<?php echo e(old('meta_title', $store->meta_title)); ?>"
                                class="mt-2 mb-4 w-full h-11 border rounded-lg px-3">

                            <?php $__errorArgs = ['meta_title'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                <p class="mb-3 text-sm text-red-600"><?php echo e($message); ?></p>
                            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>

                            <label class="text-sm font-semibold">Meta Description</label>
                            <textarea name="meta_description" class="mt-2 w-full min-h-[120px] border rounded-lg p-3"><?php echo e(old('meta_description', $store->meta_description)); ?></textarea>

                            <?php $__errorArgs = ['meta_description'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                <p class="mt-1 text-sm text-red-600"><?php echo e($message); ?></p>
                            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>

                        <div>
                            <div class="font-bold border-b pb-3 mb-4">▦ Store Meta Image</div>
                            <div
                                class="w-36 h-36 rounded-xl bg-emerald-50 border border-emerald-100 flex items-center justify-center text-5xl text-emerald-300">
                                🖼️
                            </div>
                        </div>
                    </div>

                    <div class="px-5 pb-5 flex justify-end">
                        <button type="submit"
                            class="h-11 px-6 rounded-lg bg-[#107980] hover:bg-[#0d665d] text-white font-bold">
                            Save Changes
                        </button>
                    </div>
                </div>

                
                <div class="bg-white border border-gray-200 rounded-xl shadow-sm">
                    <div class="px-5 py-4 border-b border-gray-200 font-bold">
                        🗓️ Daily Time Schedule
                    </div>

                    <div class="p-5 divide-y">
                        <?php $__currentLoopData = $days; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $dayNo => $dayName): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php
                                $schedule = $store->schedules->firstWhere('day', $dayNo);
                                $isOff = !$schedule;
                            ?>

                            <div class="py-4 grid grid-cols-1 md:grid-cols-4 gap-3 items-center">
                                <div class="font-semibold"><?php echo e($dayName); ?> :</div>

                                <label class="inline-flex items-center gap-2">
                                    <input type="checkbox" name="schedules[<?php echo e($dayNo); ?>][off]" value="1"
                                        class="accent-red-500" <?php if($isOff): echo 'checked'; endif; ?>>

                                    <span class="px-3 py-1 rounded border border-red-200 text-red-500 bg-red-50 text-sm">
                                        Off day
                                    </span>
                                </label>

                                <input type="time" name="schedules[<?php echo e($dayNo); ?>][opening_time]"
                                    value="<?php echo e(old("schedules.$dayNo.opening_time", $schedule?->opening_time ? substr($schedule->opening_time, 0, 5) : '00:00')); ?>"
                                    class="h-11 border rounded-lg px-3">

                                <input type="time" name="schedules[<?php echo e($dayNo); ?>][closing_time]"
                                    value="<?php echo e(old("schedules.$dayNo.closing_time", $schedule?->closing_time ? substr($schedule->closing_time, 0, 5) : '23:59')); ?>"
                                    class="h-11 border rounded-lg px-3">
                            </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        const countrySelect = document.getElementById('countrySelect');
        const currencySelect = document.getElementById('currencySelect');

        countrySelect?.addEventListener('change', function () {
            const selectedOption = this.options[this.selectedIndex];
            const currencyCode = selectedOption.getAttribute('data-currency-code');

            if (currencyCode && currencySelect.value !== currencyCode) {
                currencySelect.value = currencyCode;
                currencySelect.dispatchEvent(new Event('sync'));
            }
        });

        currencySelect?.addEventListener('change', function () {
            const selectedOption = this.options[this.selectedIndex];
            const countryCode = selectedOption.getAttribute('data-country-code');

            if (countryCode && countrySelect.value !== countryCode) {
                countrySelect.value = countryCode;
                countrySelect.dispatchEvent(new Event('sync'));
            }
        });


        const defaultPointApplicable = document.getElementById('defaultPointApplicable');
        const pointPerCurrency = document.getElementById('pointPerCurrency');
        const courierPointApplicable = document.getElementById('courierPointApplicable');
        const courierPointPerCurrency = document.getElementById('courierPointPerCurrency');

        function syncPointInputs() {
            if (pointPerCurrency) {
                pointPerCurrency.readOnly = !defaultPointApplicable?.checked;
                pointPerCurrency.classList.toggle('bg-gray-100', pointPerCurrency.readOnly);
            }
            if (courierPointPerCurrency) {
                courierPointPerCurrency.readOnly = !courierPointApplicable?.checked;
                courierPointPerCurrency.classList.toggle('bg-gray-100', courierPointPerCurrency.readOnly);
            }
        }

        defaultPointApplicable?.addEventListener('change', syncPointInputs);
        courierPointApplicable?.addEventListener('change', syncPointInputs);
        syncPointInputs();

        const allowHomeDelivery = document.getElementById('allowHomeDelivery');
        const allowOnlineDelivery = document.getElementById('allowOnlineDelivery');
        const selfDeliverySystem = document.getElementById('selfDeliverySystem');
        function syncDeliverySettings() {
            if (!selfDeliverySystem) return;
            const enabled = !!(allowHomeDelivery?.checked || allowOnlineDelivery?.checked);
            selfDeliverySystem.disabled = !enabled;
            if (!enabled) selfDeliverySystem.checked = false;
            selfDeliverySystem.closest('label')?.classList.toggle('opacity-50', !enabled);
        }
        allowHomeDelivery?.addEventListener('change', syncDeliverySettings);
        allowOnlineDelivery?.addEventListener('change', syncDeliverySettings);
        syncDeliverySettings();
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\alefmart_main\resources\views/store_panel/store-settings/edit.blade.php ENDPATH**/ ?>