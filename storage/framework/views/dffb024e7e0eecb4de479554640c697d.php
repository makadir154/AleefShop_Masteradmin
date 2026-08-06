<?php $__env->startPush('style'); ?>
    <style>
        :root {
            --dash-primary: #00645f;
            --dash-primary-dark: #004e4a;
            --dash-soft: rgba(0, 100, 95, .08);
            --dash-line: #dbe3ea;
            --dash-text: #0f172a;
            --dash-muted: #64748b;
        }

        .dash-wrap {
            background: #f4f7fb;
        }

        .dash-card {
            background: #fff;
            border: 1px solid var(--dash-line);
            border-radius: 22px;
            box-shadow: 0 14px 34px rgba(15, 23, 42, .06);
        }

        .dash-title {
            font-size: 30px;
            font-weight: 950;
            letter-spacing: -.045em;
            color: var(--dash-text);
        }

        .dash-sub {
            font-size: 12px;
            font-weight: 750;
            color: var(--dash-muted);
        }

        .dash-btn {
            height: 40px;
            border-radius: 13px;
            border: 1px solid #cbd5e1;
            background: #fff;
            padding: 0 14px;
            font-size: 13px;
            font-weight: 900;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            white-space: nowrap;
            transition: .15s ease;
        }

        .dash-btn:hover {
            background: #f8fafc;
            border-color: #94a3b8;
        }

        .dash-btn-primary {
            background: var(--dash-primary);
            border-color: var(--dash-primary);
            color: #fff;
        }

        .dash-btn-primary:hover {
            background: var(--dash-primary-dark);
            color: #fff;
        }

        .dash-input {
            height: 40px;
            border: 1px solid #cbd5e1;
            border-radius: 13px;
            padding: 0 12px;
            font-size: 13px;
            font-weight: 800;
            outline: none;
            background: #fff;
        }

        .dash-input:focus {
            border-color: var(--dash-primary);
            box-shadow: 0 0 0 4px var(--dash-soft);
        }

        .metric-card {
            position: relative;
            overflow: hidden;
        }

        .metric-card:after {
            content: "";
            position: absolute;
            width: 96px;
            height: 96px;
            right: -34px;
            top: -34px;
            background: var(--dash-soft);
            border-radius: 999px;
        }

        .metric-label {
            font-size: 12px;
            font-weight: 850;
            color: var(--dash-muted);
        }

        .metric-value {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", monospace;
            font-size: 26px;
            line-height: 1.1;
            font-weight: 950;
            letter-spacing: -.04em;
            color: var(--dash-text);
        }

        .pill {
            display: inline-flex;
            align-items: center;
            border-radius: 999px;
            padding: 5px 10px;
            font-size: 11px;
            font-weight: 950;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            color: #475569;
        }

        .pill-green {
            background: #ecfdf5;
            color: #047857;
            border-color: #bbf7d0;
        }

        .pill-red {
            background: #fef2f2;
            color: #b91c1c;
            border-color: #fecaca;
        }

        .pill-blue {
            background: #eff6ff;
            color: #1d4ed8;
            border-color: #bfdbfe;
        }

        .pill-warn {
            background: #fffbeb;
            color: #b45309;
            border-color: #fde68a;
        }

        .chart-box {
            position: relative;
            min-height: 310px;
        }

        .dash-table th {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: .05em;
            color: #64748b;
            font-weight: 950;
            background: #f8fafc;
        }

        .dash-table td {
            font-size: 13px;
            color: #0f172a;
        }

        @media print {
            .no-print {
                display: none !important;
            }

            .dash-wrap {
                background: #fff;
                padding: 0 !important;
            }

            .dash-card {
                box-shadow: none;
            }
        }
    </style>
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
    <?php
        $fmt = fn($v) => number_format((float) $v, 2);
        $qty = fn($v) => number_format((float) $v, 3);
        $isUp = $salesChangePercent >= 0;
    ?>

    <div class="flex-1 overflow-auto dash-wrap p-4 lg:p-6">
        <div class="mx-auto max-w-[1800px] space-y-5">

            
            <div class="dash-card p-5">
                <div class="flex flex-col gap-4 2xl:flex-row 2xl:items-center 2xl:justify-between">
                    <div>
                        <div class="dash-title">Business Dashboard</div>
                        <div class="dash-sub mt-1">
                            Smart overview of sales, profit, inventory, cash/accounts, receivable and payable.
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2 no-print">
                        <a href="<?php echo e(route('store-panel.pos.index')); ?>" class="dash-btn dash-btn-primary" target="_blank">Grocery POS</a>
                        <a href="<?php echo e(route('store-panel.restaurant.pos.order')); ?>" class="dash-btn dash-btn-primary" target="_blank">Restaurant</a>
                        <a href="<?php echo e(route('store-panel.pharmacy.pos')); ?>" class="dash-btn dash-btn-primary" target="_blank">Pharmacy</a>
                        <a href="<?php echo e(route('store-panel.pos_return.screen')); ?>" class="dash-btn" target="_blank">Sale Return</a>
                        <a href="<?php echo e(route('store-panel.purchase.pos')); ?>" class="dash-btn" target="_blank">New Purchase</a>
                    </div>
                </div>

                <form method="GET" class="mt-5 grid gap-3 md:grid-cols-5 no-print">
                    <div>
                        <label class="dash-sub">From date</label>
                        <input type="date" name="from_date" value="<?php echo e($fromDate->format('Y-m-d')); ?>" class="dash-input w-full mt-1">
                    </div>
                    <div>
                        <label class="dash-sub">To date</label>
                        <input type="date" name="to_date" value="<?php echo e($toDate->format('Y-m-d')); ?>" class="dash-input w-full mt-1">
                    </div>
                    <div class="md:col-span-3 flex flex-wrap items-end gap-2">
                        <button class="dash-btn dash-btn-primary" type="submit">Apply Filter</button>
                        <a class="dash-btn" href="<?php echo e(url()->current()); ?>">This Month</a>
                        <span class="dash-sub">
                            Showing <?php echo e($fromDate->format('M d, Y')); ?> → <?php echo e($toDate->format('M d, Y')); ?>

                            <?php if($chartFrom->format('Y-m-d') !== $fromDate->format('Y-m-d')): ?>
                                • Charts show latest <?php echo e($chartFrom->diffInDays($chartTo) + 1); ?> days
                            <?php endif; ?>
                        </span>
                    </div>
                </form>
            </div>

            
            <div class="dash-card p-5 no-print">
                <div class="flex items-center justify-between gap-3 mb-4">
                    <div>
                        <h3 class="text-lg font-black tracking-tight">Shortcuts</h3>
                        <div class="dash-sub">Fast access to your daily working screens</div>
                    </div>
                </div>

                <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-7">
                    <a href="<?php echo e(route('store-panel.sales.create')); ?>" class="dash-btn">New Sale</a>
                    <a href="<?php echo e(route('store-panel.sales.index')); ?>" class="dash-btn">Sales</a>
                    <a href="<?php echo e(route('store-panel.purchases.create')); ?>" class="dash-btn">New Purchase</a>
                    <a href="<?php echo e(route('store-panel.purchases.index')); ?>" class="dash-btn">Purchases</a>
                    <a href="<?php echo e(route('store-panel.expenses.create')); ?>" class="dash-btn">Add Expense</a>
                    <a href="<?php echo e(route('store-panel.expenses.index')); ?>" class="dash-btn">Expenses</a>
                    <a href="<?php echo e(route('store-panel.products.index')); ?>" class="dash-btn">Products</a>
                    <a href="<?php echo e(route('store-panel.stock_adjustments.index')); ?>" class="dash-btn">Stock Adj.</a>
                    <a href="<?php echo e(route('store-panel.customers.index')); ?>" class="dash-btn">Customers</a>
                    <a href="<?php echo e(route('store-panel.suppliers.index')); ?>" class="dash-btn">Suppliers</a>
                    <a href="<?php echo e(route('store-panel.staff.index')); ?>" class="dash-btn">Staff</a>
                    <a href="<?php echo e(route('store-panel.salary-sheets.index')); ?>" class="dash-btn">Salary</a>
                    <a href="<?php echo e(route('store-panel.profit-report.index')); ?>" class="dash-btn">Profit Report</a>
                    <a href="<?php echo e(route('store-panel.reports.closing.index')); ?>" class="dash-btn">Closing</a>
                    <?php if(\Illuminate\Support\Facades\Route::has('store-panel.accounts.index')): ?>
                        <a href="<?php echo e(route('store-panel.accounts.index')); ?>" class="dash-btn">Accounts</a>
                    <?php endif; ?>
                </div>
            </div>

            
            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-6">
                <div class="dash-card metric-card p-5">
                    <div class="flex items-start justify-between gap-2">
                        <div class="metric-label">Today Sales</div>
                        <span class="pill <?php echo e($isUp ? 'pill-green' : 'pill-red'); ?>">
                            <?php echo e($isUp ? '+' : ''); ?><?php echo e(number_format($salesChangePercent, 1)); ?>%
                        </span>
                    </div>
                    <div class="metric-value mt-3"><?php echo e($fmt($todaySales)); ?></div>
                    <div class="dash-sub mt-2">Yesterday: <?php echo e($fmt($yesterdaySales)); ?></div>
                </div>

                <div class="dash-card metric-card p-5">
                    <div class="metric-label">Today Orders</div>
                    <div class="metric-value mt-3"><?php echo e(number_format($todayOrders)); ?></div>
                    <div class="dash-sub mt-2">Invoices created today</div>
                </div>

                <div class="dash-card metric-card p-5">
                    <div class="metric-label">Net Sales</div>
                    <div class="metric-value mt-3"><?php echo e($fmt($netSalesMTD)); ?></div>
                    <div class="dash-sub mt-2">Gross <?php echo e($fmt($incomeMTD)); ?> − returns <?php echo e($fmt($saleReturnMTD)); ?></div>
                </div>

                <div class="dash-card metric-card p-5">
                    <div class="metric-label">Net Profit</div>
                    <div class="metric-value mt-3 <?php echo e($profitMTD >= 0 ? 'text-emerald-700' : 'text-red-600'); ?>">
                        <?php echo e($fmt($profitMTD)); ?>

                    </div>
                    <div class="dash-sub mt-2">Margin: <?php echo e(number_format($profitMargin, 1)); ?>%</div>
                </div>

                <div class="dash-card metric-card p-5">
                    <div class="metric-label">Inventory Value</div>
                    <div class="metric-value mt-3"><?php echo e($fmt($inventoryValue)); ?></div>
                    <div class="dash-sub mt-2">Stock qty: <?php echo e($qty($totalStockQty)); ?></div>
                </div>

                <div class="dash-card metric-card p-5">
                    <div class="metric-label">Account Balance</div>
                    <div class="metric-value mt-3 <?php echo e($totalAccountBalance >= 0 ? 'text-emerald-700' : 'text-red-600'); ?>">
                        <?php echo e($fmt($totalAccountBalance)); ?>

                    </div>
                    <div class="dash-sub mt-2">All active/inactive accounts combined</div>
                </div>
            </div>

            
            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                <div class="dash-card p-5">
                    <div class="flex items-center justify-between">
                        <div>
                            <div class="metric-label">Sales Collection</div>
                            <div class="text-2xl font-black font-mono mt-2"><?php echo e($fmt($paidMTD)); ?></div>
                        </div>
                        <span class="pill pill-blue">Due <?php echo e($fmt($dueMTD)); ?></span>
                    </div>
                    <div class="dash-sub mt-3">Orders: <?php echo e(number_format($ordersMTD)); ?> • Avg sale: <?php echo e($fmt($averageSale)); ?></div>
                </div>

                <div class="dash-card p-5">
                    <div class="flex items-center justify-between">
                        <div>
                            <div class="metric-label">COGS / Gross Profit</div>
                            <div class="text-2xl font-black font-mono mt-2"><?php echo e($fmt($netCogsMTD)); ?></div>
                        </div>
                        <span class="pill <?php echo e($grossProfitMTD >= 0 ? 'pill-green' : 'pill-red'); ?>">
                            GP <?php echo e($fmt($grossProfitMTD)); ?>

                        </span>
                    </div>
                    <div class="dash-sub mt-3">COGS adjusted by sale-return cost</div>
                </div>

                <div class="dash-card p-5">
                    <div class="flex items-center justify-between">
                        <div>
                            <div class="metric-label">Purchase / Expense</div>
                            <div class="text-2xl font-black font-mono mt-2"><?php echo e($fmt($purchaseMTD)); ?></div>
                        </div>
                        <span class="pill pill-warn">Expense <?php echo e($fmt($expenseMTD)); ?></span>
                    </div>
                    <div class="dash-sub mt-3">Purchase returns: <?php echo e($fmt($purchaseReturnMTD)); ?></div>
                </div>

                <div class="dash-card p-5">
                    <div class="flex items-center justify-between">
                        <div>
                            <div class="metric-label">Salary / Advance</div>
                            <div class="text-2xl font-black font-mono mt-2"><?php echo e($fmt($salaryPaidMTD)); ?></div>
                        </div>
                        <span class="pill">Advance <?php echo e($fmt($salaryAdvanceMTD)); ?></span>
                    </div>
                    <div class="dash-sub mt-3">Active staff: <?php echo e(number_format($activeStaff)); ?></div>
                </div>
            </div>

            
            <div class="grid gap-4 lg:grid-cols-4">
                <div class="dash-card p-5">
                    <div class="metric-label">Total Receivable</div>
                    <div class="text-3xl font-black font-mono mt-3 text-emerald-700"><?php echo e($fmt($totalReceivable)); ?></div>
                    <div class="dash-sub mt-2">Customer opening + unpaid sales due</div>
                </div>

                <div class="dash-card p-5">
                    <div class="metric-label">Total Payable</div>
                    <div class="text-3xl font-black font-mono mt-3 text-red-600"><?php echo e($fmt($totalPayable)); ?></div>
                    <div class="dash-sub mt-2">Supplier opening + purchases − returns − paid</div>
                </div>

                <div class="dash-card p-5">
                    <div class="metric-label">Stock Alerts</div>
                    <div class="flex items-end gap-3 mt-3">
                        <div class="text-3xl font-black font-mono text-red-600"><?php echo e(number_format($lowStockCount)); ?></div>
                        <span class="pill pill-red mb-1">Out <?php echo e(number_format($outOfStockCount)); ?></span>
                    </div>
                    <div class="dash-sub mt-2">Low stock rule: stock ≤ min stock / <?php echo e($threshold); ?></div>
                </div>

                <div class="dash-card p-5">
                    <div class="metric-label">Account Debit / Credit</div>
                    <div class="grid grid-cols-2 gap-3 mt-3">
                        <div class="rounded-2xl bg-emerald-50 border border-emerald-100 p-3">
                            <div class="dash-sub">Credit</div>
                            <div class="font-mono font-black text-emerald-700"><?php echo e($fmt($accountCreditMTD)); ?></div>
                        </div>
                        <div class="rounded-2xl bg-red-50 border border-red-100 p-3">
                            <div class="dash-sub">Debit</div>
                            <div class="font-mono font-black text-red-600"><?php echo e($fmt($accountDebitMTD)); ?></div>
                        </div>
                    </div>
                </div>
            </div>

            
            <div class="grid gap-4 xl:grid-cols-3">
                <div class="dash-card p-5">
                    <div class="flex items-start justify-between gap-3 mb-4">
                        <div>
                            <h3 class="text-lg font-black tracking-tight">Sales Bar Chart</h3>
                            <div class="dash-sub">Sales, due and order count</div>
                        </div>
                        <span class="pill pill-blue"><?php echo e($chartFrom->format('M d')); ?> → <?php echo e($chartTo->format('M d')); ?></span>
                    </div>
                    <div class="chart-box">
                        <canvas id="salesChart"></canvas>
                    </div>
                </div>

                <div class="dash-card p-5">
                    <div class="flex items-start justify-between gap-3 mb-4">
                        <div>
                            <h3 class="text-lg font-black tracking-tight">Stock Movement</h3>
                            <div class="dash-sub">Stock in vs stock out quantity</div>
                        </div>
                        <span class="pill">In <?php echo e($qty($stockInMTD)); ?> / Out <?php echo e($qty($stockOutMTD)); ?></span>
                    </div>
                    <div class="chart-box">
                        <canvas id="stockChart"></canvas>
                    </div>
                </div>

                <div class="dash-card p-5">
                    <div class="flex items-start justify-between gap-3 mb-4">
                        <div>
                            <h3 class="text-lg font-black tracking-tight">Accounts Debit / Credit</h3>
                            <div class="dash-sub">Top accounts by selected-period cash flow</div>
                        </div>
                        <span class="pill pill-green">Balance <?php echo e($fmt($totalAccountBalance)); ?></span>
                    </div>
                    <div class="chart-box">
                        <canvas id="accountChart"></canvas>
                    </div>
                </div>
            </div>

            
            <div class="dash-card overflow-hidden">
                <div class="p-5 border-b border-slate-200 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="text-lg font-black tracking-tight">Per Account Balance</h3>
                        <div class="dash-sub">Balance = opening balance + credit − debit</div>
                    </div>
                    <?php if(\Illuminate\Support\Facades\Route::has('store-panel.accounts.index')): ?>
                        <a href="<?php echo e(route('store-panel.accounts.index')); ?>" class="dash-btn no-print">Manage Accounts</a>
                    <?php endif; ?>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full dash-table">
                        <thead>
                            <tr>
                                <th class="px-4 py-3 text-left">Account</th>
                                <th class="px-4 py-3 text-left">Method</th>
                                <th class="px-4 py-3 text-right">Opening</th>
                                <th class="px-4 py-3 text-right">Credit</th>
                                <th class="px-4 py-3 text-right">Debit</th>
                                <th class="px-4 py-3 text-right">Balance</th>
                                <th class="px-4 py-3 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php $__empty_1 = true; $__currentLoopData = $accountBalances; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                <tr class="hover:bg-slate-50">
                                    <td class="px-4 py-3">
                                        <div class="font-black">
                                            <?php echo e($a->name); ?>

                                            <?php if((int) $a->is_primary === 1): ?>
                                                <span class="pill pill-green ml-2">Primary</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="dash-sub">
                                            <?php echo e($a->account_no ?: 'No account no'); ?>

                                            <?php if($a->provider): ?>
                                                • <?php echo e($a->provider); ?>

                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 font-bold"><?php echo e($a->method_name); ?></td>
                                    <td class="px-4 py-3 text-right font-mono font-black"><?php echo e($fmt($a->opening_balance)); ?></td>
                                    <td class="px-4 py-3 text-right font-mono font-black text-emerald-700"><?php echo e($fmt($a->credit_mtd)); ?></td>
                                    <td class="px-4 py-3 text-right font-mono font-black text-red-600"><?php echo e($fmt($a->debit_mtd)); ?></td>
                                    <td class="px-4 py-3 text-right font-mono font-black <?php echo e((float) $a->balance >= 0 ? 'text-emerald-700' : 'text-red-600'); ?>">
                                        <?php echo e($fmt($a->balance)); ?>

                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="pill <?php echo e((int) $a->is_active === 1 ? 'pill-green' : 'pill-red'); ?>">
                                            <?php echo e((int) $a->is_active === 1 ? 'Active' : 'Inactive'); ?>

                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                <tr>
                                    <td colspan="7" class="px-4 py-8 text-center text-slate-500 font-bold">No account found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            
            <div class="grid gap-4 xl:grid-cols-2">
                <div class="dash-card overflow-hidden">
                    <div class="p-5 border-b border-slate-200 flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-black tracking-tight">Top Selling Products</h3>
                            <div class="dash-sub">Best products by sales amount in selected period</div>
                        </div>
                        <span class="pill pill-blue"><?php echo e(number_format($totalProducts)); ?> products</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full dash-table">
                            <thead>
                                <tr>
                                    <th class="px-4 py-3 text-left">Product</th>
                                    <th class="px-4 py-3 text-right">Qty</th>
                                    <th class="px-4 py-3 text-right">Sales</th>
                                    <th class="px-4 py-3 text-right">Profit</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <?php $__empty_1 = true; $__currentLoopData = $topSellingProducts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                    <tr class="hover:bg-slate-50">
                                        <td class="px-4 py-3">
                                            <div class="font-black"><?php echo e($p->product_name); ?></div>
                                            <div class="dash-sub">SKU: <?php echo e($p->sku); ?></div>
                                        </td>
                                        <td class="px-4 py-3 text-right font-mono font-black"><?php echo e($qty($p->qty)); ?></td>
                                        <td class="px-4 py-3 text-right font-mono font-black"><?php echo e($fmt($p->amount)); ?></td>
                                        <td class="px-4 py-3 text-right font-mono font-black <?php echo e((float) $p->profit >= 0 ? 'text-emerald-700' : 'text-red-600'); ?>">
                                            <?php echo e($fmt($p->profit)); ?>

                                        </td>
                                    </tr>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                    <tr>
                                        <td colspan="4" class="px-4 py-8 text-center text-slate-500 font-bold">No product sales found.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="dash-card overflow-hidden">
                    <div class="p-5 border-b border-slate-200 flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-black tracking-tight">Low Stock Watchlist</h3>
                            <div class="dash-sub">Items that need reorder attention</div>
                        </div>
                        <span class="pill pill-red"><?php echo e(number_format($lowStockCount)); ?> low</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full dash-table">
                            <thead>
                                <tr>
                                    <th class="px-4 py-3 text-left">Product</th>
                                    <th class="px-4 py-3 text-right">Stock</th>
                                    <th class="px-4 py-3 text-right">Min</th>
                                    <th class="px-4 py-3 text-right">Value</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <?php $__empty_1 = true; $__currentLoopData = $lowStockItems; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                    <tr class="hover:bg-slate-50">
                                        <td class="px-4 py-3">
                                            <div class="font-black"><?php echo e($p->name); ?></div>
                                            <div class="dash-sub">SKU: <?php echo e($p->sku ?: '-'); ?> • Barcode: <?php echo e($p->barcode ?: '-'); ?></div>
                                        </td>
                                        <td class="px-4 py-3 text-right font-mono font-black text-red-600"><?php echo e($qty($p->stock)); ?></td>
                                        <td class="px-4 py-3 text-right font-mono font-black"><?php echo e($qty($p->min_stock ?: $threshold)); ?></td>
                                        <td class="px-4 py-3 text-right font-mono font-black"><?php echo e($fmt(((float) $p->stock) * ((float) $p->buy_price))); ?></td>
                                    </tr>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                    <tr>
                                        <td colspan="4" class="px-4 py-8 text-center text-slate-500 font-bold">No low stock item found.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            
            <div class="grid gap-4 xl:grid-cols-3">
                <div class="dash-card overflow-hidden">
                    <div class="p-5 border-b border-slate-200 flex items-center justify-between">
                        <h3 class="text-lg font-black tracking-tight">Recent Sales</h3>
                        <a href="<?php echo e(route('store-panel.sales.index')); ?>" class="dash-sub hover:text-slate-900 no-print">View all</a>
                    </div>
                    <div class="divide-y divide-slate-100">
                        <?php $__empty_1 = true; $__currentLoopData = $recentSales; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <div class="p-4 flex items-start justify-between gap-3 hover:bg-slate-50">
                                <div>
                                    <div class="font-black"><?php echo e($s->invoice_no); ?></div>
                                    <div class="dash-sub">
                                        <?php echo e(\Carbon\Carbon::parse($s->sale_date)->format('Y-m-d')); ?>

                                        • <?php echo e($s->customer?->name ?? 'Walk-in'); ?>

                                    </div>
                                    <span class="pill mt-2"><?php echo e(ucfirst($s->status)); ?></span>
                                </div>
                                <div class="text-right">
                                    <div class="font-mono font-black"><?php echo e($fmt($s->total)); ?></div>
                                    <div class="dash-sub">Due <?php echo e($fmt($s->due_amount)); ?></div>
                                </div>
                            </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <div class="p-6 text-sm text-slate-500 font-bold">No sales found.</div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="dash-card overflow-hidden">
                    <div class="p-5 border-b border-slate-200 flex items-center justify-between">
                        <h3 class="text-lg font-black tracking-tight">Recent Purchases</h3>
                        <a href="<?php echo e(route('store-panel.purchases.index')); ?>" class="dash-sub hover:text-slate-900 no-print">View all</a>
                    </div>
                    <div class="divide-y divide-slate-100">
                        <?php $__empty_1 = true; $__currentLoopData = $recentPurchases; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <div class="p-4 flex items-start justify-between gap-3 hover:bg-slate-50">
                                <div>
                                    <div class="font-black"><?php echo e($p->po_number); ?></div>
                                    <div class="dash-sub">
                                        <?php echo e(\Carbon\Carbon::parse($p->purchase_date)->format('Y-m-d')); ?>

                                        • <?php echo e($p->supplier?->name ?? '-'); ?>

                                    </div>
                                    <span class="pill mt-2"><?php echo e(ucfirst($p->status)); ?></span>
                                </div>
                                <div class="font-mono font-black"><?php echo e($fmt($p->total)); ?></div>
                            </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <div class="p-6 text-sm text-slate-500 font-bold">No purchases found.</div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="dash-card overflow-hidden">
                    <div class="p-5 border-b border-slate-200 flex items-center justify-between">
                        <h3 class="text-lg font-black tracking-tight">Latest Account Transactions</h3>
                        <span class="dash-sub">Debit / Credit activity</span>
                    </div>
                    <div class="divide-y divide-slate-100">
                        <?php $__empty_1 = true; $__currentLoopData = $latestAccountTransactions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <div class="p-4 flex items-start justify-between gap-3 hover:bg-slate-50">
                                <div>
                                    <div class="font-black"><?php echo e($t->account_name); ?></div>
                                    <div class="dash-sub">
                                        <?php echo e(\Carbon\Carbon::parse($t->tx_date)->format('Y-m-d')); ?>

                                        • <?php echo e(ucwords(str_replace('_', ' ', $t->type))); ?>

                                    </div>
                                    <div class="dash-sub mt-1"><?php echo e($t->reference_no ?: $t->remark); ?></div>
                                </div>
                                <div class="text-right">
                                    <span class="pill <?php echo e($t->dc === 'credit' ? 'pill-green' : 'pill-red'); ?>">
                                        <?php echo e(ucfirst($t->dc)); ?>

                                    </span>
                                    <div class="font-mono font-black mt-1"><?php echo e($fmt($t->amount)); ?></div>
                                </div>
                            </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <div class="p-6 text-sm text-slate-500 font-bold">No account transactions found.</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('script'); ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const data = <?php echo json_encode($chartData, 15, 512) ?>;

            if (!window.Chart) {
                return;
            }

            Chart.defaults.font.family = "'Inter', ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif";
            Chart.defaults.color = '#475569';

            const moneyTick = value => Number(value || 0).toLocaleString(undefined, {
                maximumFractionDigits: 0
            });

            const baseOptions = {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    intersect: false,
                    mode: 'index'
                },
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            usePointStyle: true,
                            boxWidth: 8,
                            font: {
                                weight: '700'
                            }
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: context => `${context.dataset.label}: ${Number(context.raw || 0).toLocaleString()}`
                        }
                    }
                },
                scales: {
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            maxRotation: 0,
                            autoSkip: true,
                            font: {
                                weight: '700'
                            }
                        }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: moneyTick,
                            font: {
                                weight: '700'
                            }
                        },
                        grid: {
                            color: 'rgba(148, 163, 184, .22)'
                        }
                    }
                }
            };

            const buildChart = (id, labels, datasets, options = {}) => {
                const el = document.getElementById(id);
                if (!el) return;

                new Chart(el, {
                    type: 'bar',
                    data: {
                        labels,
                        datasets
                    },
                    options: {
                        ...baseOptions,
                        ...options,
                        scales: {
                            ...baseOptions.scales,
                            ...(options.scales || {})
                        },
                        plugins: {
                            ...baseOptions.plugins,
                            ...(options.plugins || {})
                        }
                    }
                });
            };

            buildChart('salesChart', data.labels, [{
                    label: 'Sales',
                    data: data.sales.total,
                    backgroundColor: 'rgba(0, 100, 95, .78)',
                    borderColor: '#00645f',
                    borderWidth: 1,
                    borderRadius: 8
                },
                {
                    label: 'Due',
                    data: data.sales.due,
                    backgroundColor: 'rgba(220, 38, 38, .55)',
                    borderColor: '#dc2626',
                    borderWidth: 1,
                    borderRadius: 8
                },
                {
                    label: 'Orders',
                    data: data.sales.orders,
                    backgroundColor: 'rgba(37, 99, 235, .50)',
                    borderColor: '#2563eb',
                    borderWidth: 1,
                    borderRadius: 8
                }
            ]);

            buildChart('stockChart', data.labels, [{
                    label: 'Stock In',
                    data: data.stock.in,
                    backgroundColor: 'rgba(5, 150, 105, .68)',
                    borderColor: '#059669',
                    borderWidth: 1,
                    borderRadius: 8
                },
                {
                    label: 'Stock Out',
                    data: data.stock.out,
                    backgroundColor: 'rgba(245, 158, 11, .68)',
                    borderColor: '#d97706',
                    borderWidth: 1,
                    borderRadius: 8
                }
            ]);

            buildChart('accountChart', data.accounts.labels, [{
                    label: 'Credit',
                    data: data.accounts.credit,
                    backgroundColor: 'rgba(16, 185, 129, .68)',
                    borderColor: '#10b981',
                    borderWidth: 1,
                    borderRadius: 8
                },
                {
                    label: 'Debit',
                    data: data.accounts.debit,
                    backgroundColor: 'rgba(239, 68, 68, .65)',
                    borderColor: '#ef4444',
                    borderWidth: 1,
                    borderRadius: 8
                },
                {
                    label: 'Balance',
                    data: data.accounts.balance,
                    backgroundColor: 'rgba(59, 130, 246, .48)',
                    borderColor: '#3b82f6',
                    borderWidth: 1,
                    borderRadius: 8
                }
            ], {
                scales: {
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            maxRotation: 35,
                            minRotation: 0,
                            autoSkip: false,
                            font: {
                                weight: '700',
                                size: 11
                            }
                        }
                    },
                    y: baseOptions.scales.y
                }
            });
        });
    </script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\aleefmart\alefmart-upgrade\resources\views/store_panel/home.blade.php ENDPATH**/ ?>