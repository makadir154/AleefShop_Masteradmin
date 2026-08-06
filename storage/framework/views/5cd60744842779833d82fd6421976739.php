<?php $__env->startSection('content'); ?>
    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
        <div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-2"></div>

        <div class="mx-auto space-y-6">
            <div class="flex items-center gap-4">
                <a href="<?php echo e(route('store-panel.customers.index')); ?>"
                    class="inline-flex items-center justify-center h-10 w-10 border-2 border-gray-200 hover:bg-gray-50 transition-colors">
                    ←
                </a>

                <div>
                    <h1 class="text-3xl font-bold tracking-tight">Add Customer</h1>
                    <p class="text-gray-500">Register customer in users table with wallet, address and loyalty fields.</p>
                </div>
            </div>

            <form id="customerForm" enctype="multipart/form-data">
                <?php echo csrf_field(); ?>

                <div class="grid gap-6 lg:grid-cols-3">
                    <div class="lg:col-span-2 space-y-6">
                        <div class="border-2 border-gray-200 bg-white">
                            <div class="p-6 border-b border-gray-200">
                                <h3 class="text-lg font-bold">Customer Information</h3>
                            </div>

                            <div class="p-6 space-y-4">
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Customer Name</label>
                                        <input name="name" type="text" placeholder="Customer full name"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="name"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Customer Code</label>
                                        <input name="code" type="text" placeholder="Auto e.g. CUS-000001"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="code"></p>
                                    </div>
                                </div>

                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">First Name</label>
                                        <input name="f_name" type="text" placeholder="users.f_name"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="f_name"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Last Name</label>
                                        <input name="l_name" type="text" placeholder="users.l_name"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="l_name"></p>
                                    </div>
                                </div>

                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Mobile Number</label>
                                        <input name="phone" type="text" placeholder="+880..."
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="phone"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Email</label>
                                        <input name="email" type="email" placeholder="email@example.com"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="email"></p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="border-2 border-gray-200 bg-white">
                            <div class="p-6 border-b border-gray-200">
                                <h3 class="text-lg font-bold">User Account Fields</h3>
                                <p class="text-sm text-gray-500 mt-1">Optional fields from the users table.</p>
                            </div>

                            <div class="p-6 space-y-4">
                                <div class="grid gap-4 sm:grid-cols-4">
                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Zone ID</label>
                                        <input name="zone_id" type="number" placeholder="users.zone_id"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="zone_id"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Order Count</label>
                                        <input name="order_count" type="number" placeholder="0"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="order_count"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Language</label>
                                        <input name="current_language_key" type="text" placeholder="en"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="current_language_key"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Interest</label>
                                        <input name="interest" type="text" placeholder="Optional"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="interest"></p>
                                    </div>
                                </div>

                                <div class="grid gap-4 sm:grid-cols-3">
                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Ref Code</label>
                                        <input name="ref_code" type="text" placeholder="Referral code"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="ref_code"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Ref By</label>
                                        <input name="ref_by" type="number" placeholder="Referrer user ID"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="ref_by"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Module IDs</label>
                                        <input name="module_ids" type="text" placeholder="1,2,3"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="module_ids"></p>
                                    </div>
                                </div>

                                <div class="grid gap-4 sm:grid-cols-3">
                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Login Medium</label>
                                        <input name="login_medium" type="text" placeholder="manual / google / facebook"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="login_medium"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Social ID</label>
                                        <input name="social_id" type="text" placeholder="Social ID"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="social_id"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Temp Token</label>
                                        <input name="temp_token" type="text" placeholder="Temporary token"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="temp_token"></p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="border-2 border-gray-200 bg-white">
                            <div class="p-6 border-b border-gray-200">
                                <h3 class="text-lg font-bold">Address Information</h3>
                            </div>

                            <div class="p-6 space-y-4">
                                <div class="grid gap-4 sm:grid-cols-3">
                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Address Type</label>
                                        <input name="address_type" type="text" placeholder="home / office"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="address_type"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Contact Person</label>
                                        <input name="contact_person_name" type="text" placeholder="Contact name"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="contact_person_name"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Contact Number</label>
                                        <input name="contact_person_number" type="text" placeholder="Contact number"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="contact_person_number"></p>
                                    </div>
                                </div>

                                <div class="space-y-2">
                                    <label class="text-sm font-medium">Full Address</label>
                                    <textarea name="address" placeholder="Full address..."
                                        class="w-full min-h-[90px] border-2 border-gray-200 p-3 focus:outline-none focus:border-gray-900 resize-none"></textarea>
                                    <p class="text-sm text-red-600 hidden" data-err="address"></p>
                                </div>

                                <div class="grid gap-4 sm:grid-cols-4">
                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Area</label>
                                        <input name="area" type="text" placeholder="Area"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="area"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">City</label>
                                        <input name="city" type="text" placeholder="City"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="city"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Country Code</label>
                                        <input name="country_code" type="text" placeholder="BD / AE"
                                            class="w-full h-10 border-2 border-gray-200 px-3 uppercase focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="country_code"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Floor</label>
                                        <input name="floor" type="text" placeholder="Floor"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="floor"></p>
                                    </div>
                                </div>

                                <div class="grid gap-4 sm:grid-cols-4">
                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Road</label>
                                        <input name="road" type="text" placeholder="Road"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="road"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">House</label>
                                        <input name="house" type="text" placeholder="House"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="house"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Latitude</label>
                                        <input name="latitude" type="text" placeholder="Latitude"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="latitude"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Longitude</label>
                                        <input name="longitude" type="text" placeholder="Longitude"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="longitude"></p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="border-2 border-gray-200 bg-white">
                            <div class="p-6 border-b border-gray-200">
                                <h3 class="text-lg font-bold">Wallet, Loyalty & Currency</h3>
                            </div>

                            <div class="p-6 space-y-4">
                                <div class="grid gap-4 sm:grid-cols-3">
                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Opening Balance</label>
                                        <input name="opening_balance" type="number" step="0.01" placeholder="0.00"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="opening_balance"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Wallet Balance</label>
                                        <input name="wallet_balance" type="number" step="0.001" placeholder="0.000"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="wallet_balance"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Loyalty Point</label>
                                        <input name="loyalty_point" type="number" step="0.001" placeholder="0.000"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="loyalty_point"></p>
                                    </div>
                                </div>

                                <div class="grid gap-4 sm:grid-cols-4">
                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Preferred Currency</label>
                                        <input name="preferred_currency_code" maxlength="3" type="text" placeholder="<?php echo e(\App\StorePanel\Helpers\storeConfigHelper::currencyCode()); ?>"
                                            class="w-full h-10 border-2 border-gray-200 px-3 uppercase focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="preferred_currency_code"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Wallet Currency</label>
                                        <input name="wallet_currency_code" maxlength="3" type="text" placeholder="<?php echo e(\App\StorePanel\Helpers\storeConfigHelper::currencyCode()); ?>"
                                            class="w-full h-10 border-2 border-gray-200 px-3 uppercase focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="wallet_currency_code"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Currency Balance</label>
                                        <input name="currency_wallet_balance" type="number" step="0.000001" placeholder="0"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="currency_wallet_balance"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Pending Balance</label>
                                        <input name="currency_wallet_pending_balance" type="number" step="0.000001" placeholder="0"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="currency_wallet_pending_balance"></p>
                                    </div>
                                </div>

                                <div class="space-y-2">
                                    <label class="text-sm font-medium">Reserved Balance</label>
                                    <input name="currency_wallet_reserved_balance" type="number" step="0.000001" placeholder="0"
                                        class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                    <p class="text-sm text-red-600 hidden" data-err="currency_wallet_reserved_balance"></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-6">
                        <div class="border-2 border-gray-200 bg-white">
                            <div class="p-6 border-b border-gray-200">
                                <h3 class="text-lg font-bold">Status & Verification</h3>
                            </div>

                            <div class="p-6 space-y-4">
                                <div class="space-y-2">
                                    <label class="text-sm font-medium">Status</label>
                                    <select name="status"
                                        class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <option value="active" selected>Active</option>
                                        <option value="inactive">Inactive</option>
                                    </select>
                                    <p class="text-sm text-red-600 hidden" data-err="status"></p>
                                </div>

                                <div class="space-y-2">
                                    <label class="text-sm font-medium">Customer Type</label>
                                    <select name="type"
                                        class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <option value="both" selected>Both</option>
                                        <option value="sender">Sender</option>
                                        <option value="receiver">Receiver</option>
                                    </select>
                                    <p class="text-sm text-red-600 hidden" data-err="type"></p>
                                </div>

                                <div class="grid gap-3 sm:grid-cols-2">
                                    <label class="flex items-center gap-2 text-sm">
                                        <input type="checkbox" name="is_default" value="1">
                                        Default
                                    </label>

                                    <label class="flex items-center gap-2 text-sm">
                                        <input type="checkbox" name="is_phone_verified" value="1">
                                        Phone Verified
                                    </label>

                                    <label class="flex items-center gap-2 text-sm">
                                        <input type="checkbox" name="is_email_verified" value="1">
                                        Email Verified
                                    </label>

                                    <label class="flex items-center gap-2 text-sm">
                                        <input type="checkbox" name="is_from_pos" value="1" checked>
                                        From POS
                                    </label>
                                </div>

                                <div class="space-y-2">
                                    <label class="text-sm font-medium">Email Verified At</label>
                                    <input name="email_verified_at" type="datetime-local"
                                        class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                    <p class="text-sm text-red-600 hidden" data-err="email_verified_at"></p>
                                </div>
                            </div>
                        </div>

                        <div class="border-2 border-gray-200 bg-white">
                            <div class="p-6 border-b border-gray-200">
                                <h3 class="text-lg font-bold">Pro & Affiliate</h3>
                            </div>

                            <div class="p-6 space-y-4">
                                <div class="space-y-2">
                                    <label class="text-sm font-medium">Pro Activated At</label>
                                    <input name="pro_activated_at" type="datetime-local"
                                        class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                    <p class="text-sm text-red-600 hidden" data-err="pro_activated_at"></p>
                                </div>

                                <div class="space-y-2">
                                    <label class="text-sm font-medium">Pro Account Coin</label>
                                    <input name="pro_account_coin" type="number" placeholder="0"
                                        class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                    <p class="text-sm text-red-600 hidden" data-err="pro_account_coin"></p>
                                </div>

                                <div class="space-y-2">
                                    <label class="text-sm font-medium">Affiliate Requested At</label>
                                    <input name="affiliate_requested_at" type="datetime-local"
                                        class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                    <p class="text-sm text-red-600 hidden" data-err="affiliate_requested_at"></p>
                                </div>

                                <div class="space-y-2">
                                    <label class="text-sm font-medium">Affiliate Approved At</label>
                                    <input name="affiliate_request_approved_at" type="datetime-local"
                                        class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                    <p class="text-sm text-red-600 hidden" data-err="affiliate_request_approved_at"></p>
                                </div>
                            </div>
                        </div>

                        <div class="border-2 border-gray-200 bg-white">
                            <div class="p-6 border-b border-gray-200">
                                <h3 class="text-lg font-bold">Customer Image</h3>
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
                                    <span id="btnText">Save Customer</span>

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
<?php $__env->stopSection(); ?>

<?php $__env->startPush('script'); ?>
    <script>
        (function() {
            $.ajaxSetup({
                headers: {
                    "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content")
                }
            });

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

                const $t = $(`<div class="${base} ${color} flex items-center justify-between gap-3"><div>${esc(msg)}</div><button type="button" class="text-gray-500 hover:text-gray-900">✕</button></div>`);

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
                $("#btnText").text(on ? "Submitting..." : "Save Customer");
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

            $("#imageInput").on("change", function() {
                const f = this.files?.[0];

                if (!f) {
                    $("#previewImg").addClass("hidden");
                    $("#imageText").text("Click to upload image");
                    $("#imageHint").text("JPG, PNG, WEBP max 4MB");
                    return;
                }

                $("#imageText").text(f.name);

                const mb = (f.size / (1024 * 1024)).toFixed(2);
                $("#imageHint").text(`Selected: ${mb} MB`);

                const url = URL.createObjectURL(f);
                $("#previewImg").attr("src", url).removeClass("hidden");
            });

            let isSubmitting = false;

            $("#customerForm").on("submit", function(e) {
                e.preventDefault();

                if (isSubmitting) return;

                clearErrors();
                resetProgress();

                const fd = new FormData(this);

                isSubmitting = true;
                setSubmitting(true);

                $.ajax({
                    url: "<?php echo e(route('store-panel.customers.store')); ?>",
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
                    toast(res.message || "Customer saved");
                    window.location.href = res.redirect || "<?php echo e(route('store-panel.customers.index')); ?>";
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
<?php $__env->stopPush(); ?>

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\aleefmart\alefmart-final\resources\views/store_panel/customers/create.blade.php ENDPATH**/ ?>