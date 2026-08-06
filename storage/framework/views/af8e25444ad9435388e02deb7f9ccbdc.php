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
        $gstStatus = old('gst_status', $gst['status'] ?? null);
        $gstCode = old('gst_code', $gst['code'] ?? null);

        $selectedCurrency = old('currency_code', $store->currency_code);
        $selectedCountry = old('country_code', $store->country_code);

        if (!$selectedCountry && $selectedCurrency) {
            $matchedCurrency = $currencies->firstWhere('currency_code', $selectedCurrency);
            $selectedCountry = $matchedCurrency?->country_code;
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

                        <label class="flex items-center justify-between border rounded-lg px-4 py-3">
                            <span class="font-semibold text-sm">Delivery</span>
                            <input type="checkbox" name="delivery" value="1" class="accent-emerald-700"
                                <?php if(old('delivery', $store->delivery)): echo 'checked'; endif; ?>>
                        </label>

                        <label class="flex items-center justify-between border rounded-lg px-4 py-3">
                            <span class="font-semibold text-sm">Take Away</span>
                            <input type="checkbox" name="take_away" value="1" class="accent-emerald-700"
                                <?php if(old('take_away', $store->take_away)): echo 'checked'; endif; ?>>
                        </label>

                        <label class="flex items-center justify-between border rounded-lg px-4 py-3">
                            <span class="font-semibold text-sm">Halal Tag Status</span>
                            <input type="checkbox" name="halal_tag_status" value="1" class="accent-emerald-700"
                                <?php if(old('halal_tag_status', $config->halal_tag_status)): echo 'checked'; endif; ?>>
                        </label>
                    </div>
                </div>

                
                <div class="bg-white border border-gray-200 rounded-xl shadow-sm">
                    <div class="px-5 py-4 border-b border-gray-200">
                        <div class="font-bold">🎯 Default Loyalty Point Settings</div>
                        <p class="text-sm text-gray-500 mt-1">
                            Product-specific coin is used first. When product coin is zero, the default rate below is used.
                        </p>
                    </div>

                    <div class="p-5 grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div class="border rounded-lg p-4 space-y-4">
                            <label class="flex items-center justify-between gap-4">
                                <span>
                                    <span class="block font-semibold text-sm">Default Product Point Applicable</span>
                                    <span class="block text-xs text-gray-500 mt-1">Apply only when the item's own coin/point is zero.</span>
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
                            <select name="store_category" class="mt-2 w-full h-11 border rounded-lg px-3">
                                <option value="">Select Store Category</option>
                                <option value="grocery" <?php if(old('store_category', $store->store_category) === 'grocery'): echo 'selected'; endif; ?>>Grocery</option>
                                <option value="pharmacy" <?php if(old('store_category', $store->store_category) === 'pharmacy'): echo 'selected'; endif; ?>>Pharmacy</option>
                                <option value="food_gallery" <?php if(old('store_category', $store->store_category) === 'food_gallery'): echo 'selected'; endif; ?>>Food Gallery</option>
                                <option value="fresh_sea_food" <?php if(old('store_category', $store->store_category) === 'fresh_sea_food'): echo 'selected'; endif; ?>>Fresh Fish & Sea Foods</option>
                                <option value="parcel_delivery" <?php if(old('store_category', $store->store_category) === 'parcel_delivery'): echo 'selected'; endif; ?>>Parcel Delivery</option>
                            </select>

                            <?php $__errorArgs = ['store_category'];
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
                                        <?php if(
                                            $selectedCountry === $currency->country_code ||
                                            $selectedCurrency === $currency->currency_code
                                        ): echo 'selected'; endif; ?>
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
                            class="h-11 px-6 rounded-lg bg-[#00645f] hover:bg-[#004e4a] text-white font-bold">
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
                                <button type="button" class="pb-3 border-b-2 border-[#00645f] text-[#00645f] font-bold">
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
                            class="h-11 px-6 rounded-lg bg-[#00645f] hover:bg-[#004e4a] text-white font-bold">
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

                            <div class="py-4 grid grid-cols-1 md:grid-cols-5 gap-3 items-center">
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

                                <button type="button" class="h-9 w-9 rounded bg-[#00645f] text-white font-bold">
                                    +
                                </button>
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

            if (currencyCode) {
                currencySelect.value = currencyCode;
            }
        });

        currencySelect?.addEventListener('change', function () {
            const selectedOption = this.options[this.selectedIndex];
            const countryCode = selectedOption.getAttribute('data-country-code');

            if (countryCode) {
                countrySelect.value = countryCode;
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
</script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\aleefmart\alefmart-final\resources\views/store_panel/store-settings/edit.blade.php ENDPATH**/ ?>