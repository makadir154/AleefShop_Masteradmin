<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\Account;
use App\Models\StorePanel\Expense;
use App\Models\StorePanel\Purchase;
use App\Models\StorePanel\Sale;
use App\Models\StorePanel\VendorEmployee;
use App\Models\StorePanel\Supplier;
use App\Models\StorePanel\SupplierPayment;
use App\Models\StorePanel\User;
use App\StorePanel\Helpers\storeConfigHelper;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        $storeId = (int) storeConfigHelper::storeId();

        // =========================
        // Date range
        // =========================
        $today     = Carbon::today();
        $yesterday = Carbon::yesterday();

        $fromDate = $request->filled('from_date')
            ? Carbon::parse($request->get('from_date'))->startOfDay()
            : Carbon::now()->startOfMonth()->startOfDay();

        $toDate = $request->filled('to_date')
            ? Carbon::parse($request->get('to_date'))->endOfDay()
            : Carbon::now()->endOfDay();

        if ($fromDate->gt($toDate)) {
            $oldFrom  = $fromDate->copy();
            $fromDate = $toDate->copy()->startOfDay();
            $toDate   = $oldFrom->copy()->endOfDay();
        }

        $from = $fromDate->toDateString();
        $to   = $toDate->toDateString();

        // For charts, very long ranges are limited to the last 45 days for clean display.
        [$chartKeys, $chartLabels, $chartFrom, $chartTo] = $this->dateAxis($fromDate, $toDate);

        // =========================
        // Today / yesterday sales
        // =========================
        $todaySales = (float) Sale::query()
            ->whereDate('sale_date', $today)
            ->whereNotIn('status', ['cancelled'])
            ->sum('total');

        $yesterdaySales = (float) Sale::query()
            ->whereDate('sale_date', $yesterday)
            ->whereNotIn('status', ['cancelled'])
            ->sum('total');

        $salesChangePercent = 0.0;
        if ($yesterdaySales > 0) {
            $salesChangePercent = (($todaySales - $yesterdaySales) / $yesterdaySales) * 100;
        } elseif ($todaySales > 0) {
            $salesChangePercent = 100;
        }

        $todayOrders = (int) Sale::query()
            ->whereDate('sale_date', $today)
            ->whereNotIn('status', ['cancelled'])
            ->count();

        // =========================
        // Staff
        // =========================
        $activeStaff = (int) VendorEmployee::where('staff_status', 'active')->count();

        // =========================
        // Period sales / return / profit
        // =========================
        $salesBase = Sale::query()
            ->whereBetween('sale_date', [$from, $to])
            ->whereNotIn('status', ['cancelled']);

        $incomeMTD = (float) (clone $salesBase)->sum('total');
        $paidMTD   = (float) (clone $salesBase)->sum('paid_amount');
        $dueMTD    = (float) (clone $salesBase)->sum('due_amount');
        $ordersMTD = (int) (clone $salesBase)->count();
        $averageSale = $ordersMTD > 0 ? ($incomeMTD / $ordersMTD) : 0.0;

        $saleReturnMTD = $this->tableExists('sale_returns')
            ? (float) DB::table('sale_returns')
                ->where('store_id', $storeId)
                ->whereBetween('return_date', [$from, $to])
                ->whereNotIn('status', ['cancelled'])
                ->sum('total')
            : 0.0;

        $netSalesMTD = $incomeMTD - $saleReturnMTD;

        $cogsMTD = $this->tableExists('sale_items')
            ? (float) DB::table('sale_items')
                ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
                ->where('sales.store_id', $storeId)
                ->whereBetween('sales.sale_date', [$from, $to])
                ->whereNotIn('sales.status', ['cancelled'])
                ->sum('sale_items.buy_total')
            : 0.0;

        $returnCogsMTD = ($this->tableExists('sale_return_items') && $this->tableExists('sale_returns'))
            ? (float) DB::table('sale_return_items')
                ->join('sale_returns', 'sale_return_items.sale_return_id', '=', 'sale_returns.id')
                ->where('sale_returns.store_id', $storeId)
                ->whereBetween('sale_returns.return_date', [$from, $to])
                ->whereNotIn('sale_returns.status', ['cancelled'])
                ->sum('sale_return_items.buy_total')
            : 0.0;

        $netCogsMTD = max(0, $cogsMTD - $returnCogsMTD);

        // =========================
        // Purchase / expense / salary
        // =========================
        $purchaseMTD = (float) Purchase::query()
            ->whereBetween('purchase_date', [$from, $to])
            ->whereNotIn('status', ['cancelled'])
            ->sum('total');

        $purchaseReturnMTD = $this->tableExists('purchase_returns')
            ? (float) DB::table('purchase_returns')
                ->where('store_id', $storeId)
                ->whereBetween('return_date', [$from, $to])
                ->whereNotIn('status', ['cancelled'])
                ->sum('total')
            : 0.0;

        $expenseQuery = Expense::query()
            ->whereBetween('expense_date', [$from, $to]);

        if ($this->columnExists('expenses', 'is_active')) {
            $expenseQuery->where('is_active', 1);
        }

        $expenseMTD = (float) $expenseQuery->sum('amount');

        $salaryPaidMTD = 0.0;
        $salaryAdvanceMTD = 0.0;

        if ($this->tableExists('salary_payments')) {
            $salaryPaidMTD = (float) DB::table('salary_payments')
                ->where('store_id', $storeId)
                ->whereBetween('payment_date', [$from, $to])
                ->sum('total_amount');
        } elseif ($this->tableExists('salary_sheet_items') && $this->tableExists('salary_sheets')) {
            $salaryPaidMTD = (float) DB::table('salary_sheet_items as ssi')
                ->join('salary_sheets as ss', 'ssi.salary_sheet_id', '=', 'ss.id')
                ->where('ss.store_id', $storeId)
                ->whereBetween('ss.sheet_date', [$from, $to])
                ->sum('ssi.paid_amount');
        }

        if ($this->tableExists('staff_advances')) {
            $salaryAdvanceMTD = (float) DB::table('staff_advances')
                ->where('store_id', $storeId)
                ->whereBetween('advance_date', [$from, $to])
                ->sum('amount');
        } elseif ($this->tableExists('salary_sheet_items') && $this->tableExists('salary_sheets')) {
            $salaryAdvanceMTD = (float) DB::table('salary_sheet_items as ssi')
                ->join('salary_sheets as ss', 'ssi.salary_sheet_id', '=', 'ss.id')
                ->where('ss.store_id', $storeId)
                ->whereBetween('ss.sheet_date', [$from, $to])
                ->sum('ssi.advance_amount');
        }

        $grossProfitMTD = $netSalesMTD - $netCogsMTD;
        $profitMTD = $grossProfitMTD - $expenseMTD - $salaryPaidMTD;
        $profitMargin = $netSalesMTD > 0 ? (($profitMTD / $netSalesMTD) * 100) : 0.0;

        // =========================
        // Receivable / payable
        // =========================
        $customerOpening = (float) User::forCurrentStore()->sum('opening_balance');

        $salesDueAll = (float) Sale::query()
            ->whereNotIn('status', ['cancelled'])
            ->sum('due_amount');

        $totalReceivable = $customerOpening + $salesDueAll;

        $supplierOpening = (float) Supplier::sum('opening_balance');

        $purchaseTotalAll = (float) Purchase::query()
            ->whereNotIn('status', ['cancelled'])
            ->sum('total');

        $purchaseReturnAll = $this->tableExists('purchase_returns')
            ? (float) DB::table('purchase_returns')
                ->where('store_id', $storeId)
                ->whereNotIn('status', ['cancelled'])
                ->sum('total')
            : 0.0;

        $supplierPaidAll = (float) SupplierPayment::sum('amount');

        $totalPayable = $supplierOpening + $purchaseTotalAll - $purchaseReturnAll - $supplierPaidAll;

        // =========================
        // Stock / inventory
        // Database table name is items.
        // NOTE: Your warehouse_stocks table uses product_id, not item_id.
        // This block is schema-safe: it uses warehouse_stocks only when the required
        // columns exist; otherwise it falls back to items.stock * items.buy_price.
        // =========================
        $threshold = (int) (config('app.low_stock_threshold') ?? 5);

        $totalProducts = 0;
        $activeProducts = 0;
        $totalStockQty = 0.0;
        $inventoryValue = 0.0;
        $lowStockCount = 0;
        $outOfStockCount = 0;
        $lowStockItems = collect();

        if ($this->tableExists('items')) {
            $hasTrackStock = $this->columnExists('items', 'track_stock');
            $hasItemStock = $this->columnExists('items', 'stock');
            $hasItemMinStock = $this->columnExists('items', 'min_stock');
            $hasWarehouseStocks = $this->tableExists('warehouse_stocks')
                && $this->columnExists('warehouse_stocks', 'product_id')
                && $this->columnExists('warehouse_stocks', 'qty');

            $totalProducts = (int) DB::table('items')->where('store_id', $storeId)->count();

            $activeProducts = (int) DB::table('items')
                ->where('store_id', $storeId)
                ->when($this->columnExists('items', 'status'), fn ($q) => $q->where('status', 1))
                ->count();

            if ($hasWarehouseStocks) {
                $itemCostColumns = [];

                if ($this->columnExists('warehouse_stocks', 'avg_cost')) {
                    $itemCostColumns[] = 'NULLIF(ws.avg_cost, 0)';
                }

                if ($this->columnExists('items', 'buy_price')) {
                    $itemCostColumns[] = 'NULLIF(i.buy_price, 0)';
                }

                if ($this->columnExists('items', 'cost_price')) {
                    $itemCostColumns[] = 'NULLIF(i.cost_price, 0)';
                }

                if ($this->columnExists('items', 'price')) {
                    $itemCostColumns[] = 'NULLIF(i.price, 0)';
                }

                $costExpression = count(($itemCostColumns) ?? []) > 0
                    ? 'COALESCE(' . implode(', ', $itemCostColumns) . ', 0)'
                    : '0';

                $totalStockQty = (float) DB::table('items as i')
                    ->leftJoin('warehouse_stocks as ws', 'ws.product_id', '=', 'i.id')
                    ->where('i.store_id', $storeId)
                    ->when($hasTrackStock, fn ($q) => $q->where('i.track_stock', 1))
                    ->selectRaw('COALESCE(SUM(COALESCE(ws.qty, 0)), 0) as qty')
                    ->value('qty');

                $inventoryValue = (float) DB::table('items as i')
                    ->leftJoin('warehouse_stocks as ws', 'ws.product_id', '=', 'i.id')
                    ->where('i.store_id', $storeId)
                    ->when($hasTrackStock, fn ($q) => $q->where('i.track_stock', 1))
                    ->selectRaw("COALESCE(SUM(COALESCE(ws.qty, 0) * {$costExpression}), 0) as value")
                    ->value('value');

                $stockSummaryBase = DB::table('items as i')
                    ->leftJoin('warehouse_stocks as ws', 'ws.product_id', '=', 'i.id')
                    ->where('i.store_id', $storeId)
                    ->when($hasTrackStock, fn ($q) => $q->where('i.track_stock', 1))
                    ->selectRaw('
                        i.id,
                        COALESCE(SUM(COALESCE(ws.qty, 0)), 0) as stock_qty,
                        ' . ($hasItemMinStock ? 'COALESCE(i.min_stock, 0)' : '0') . ' as min_stock_qty
                    ')
                    ->groupBy('i.id')
                    ->when($hasItemMinStock, fn ($q) => $q->groupBy('i.min_stock'));

                $lowStockCondition = 'COALESCE(SUM(COALESCE(ws.qty, 0)), 0) <= CASE WHEN ' .
                    ($hasItemMinStock ? 'COALESCE(i.min_stock, 0)' : '0') .
                    ' > 0 THEN ' .
                    ($hasItemMinStock ? 'COALESCE(i.min_stock, 0)' : '0') .
                    ' ELSE ? END';

                $lowStockCount = (int) (clone $stockSummaryBase)
                    ->havingRaw($lowStockCondition, [$threshold])
                    ->get()
                    ->count();

                $outOfStockCount = (int) (clone $stockSummaryBase)
                    ->havingRaw('COALESCE(SUM(COALESCE(ws.qty, 0)), 0) <= 0')
                    ->get()
                    ->count();

                $lowStockItems = DB::table('items as i')
                    ->leftJoin('warehouse_stocks as ws', 'ws.product_id', '=', 'i.id')
                    ->where('i.store_id', $storeId)
                    ->selectRaw('
                        i.id,
                        i.name,
                        i.sku,
                        i.barcode,
                        COALESCE(SUM(COALESCE(ws.qty, 0)), 0) as stock,
                        ' . ($hasItemMinStock ? 'COALESCE(i.min_stock, 0)' : '0') . ' as min_stock,
                        ' . ($this->columnExists('items', 'buy_price') ? 'i.buy_price' : '0') . ' as buy_price,
                        ' . ($this->columnExists('items', 'price') ? 'i.price' : '0') . ' as price
                    ')
                    ->when($hasTrackStock, fn ($q) => $q->where('i.track_stock', 1))
                    ->groupBy(
                        'i.id',
                        'i.name',
                        'i.sku',
                        'i.barcode'
                    )
                    ->when($hasItemMinStock, fn ($q) => $q->groupBy('i.min_stock'))
                    ->when($this->columnExists('items', 'buy_price'), fn ($q) => $q->groupBy('i.buy_price'))
                    ->when($this->columnExists('items', 'price'), fn ($q) => $q->groupBy('i.price'))
                    ->havingRaw($lowStockCondition, [$threshold])
                    ->orderBy('stock')
                    ->limit(10)
                    ->get();
            } else {
                $stockColumn = $hasItemStock ? 'stock' : '0';
                $minStockColumn = $hasItemMinStock ? 'min_stock' : '0';

                if ($this->columnExists('items', 'buy_price')) {
                    $itemCostColumn = 'buy_price';
                } elseif ($this->columnExists('items', 'cost_price')) {
                    $itemCostColumn = 'cost_price';
                } elseif ($this->columnExists('items', 'price')) {
                    $itemCostColumn = 'price';
                } else {
                    $itemCostColumn = '0';
                }

                $totalStockQty = (float) DB::table('items')
                    ->where('store_id', $storeId)
                    ->when($hasTrackStock, fn ($q) => $q->where('track_stock', 1))
                    ->selectRaw("COALESCE(SUM(COALESCE({$stockColumn}, 0)), 0) as qty")
                    ->value('qty');

                $inventoryValue = (float) DB::table('items')
                    ->where('store_id', $storeId)
                    ->when($hasTrackStock, fn ($q) => $q->where('track_stock', 1))
                    ->selectRaw("COALESCE(SUM(COALESCE({$stockColumn}, 0) * COALESCE({$itemCostColumn}, 0)), 0) as value")
                    ->value('value');

                $lowStockRaw = "COALESCE({$stockColumn}, 0) <= CASE WHEN COALESCE({$minStockColumn}, 0) > 0 THEN COALESCE({$minStockColumn}, 0) ELSE ? END";

                $lowStockCount = (int) DB::table('items')
                    ->where('store_id', $storeId)
                    ->when($hasTrackStock, fn ($q) => $q->where('track_stock', 1))
                    ->whereRaw($lowStockRaw, [$threshold])
                    ->count();

                $outOfStockCount = (int) DB::table('items')
                    ->where('store_id', $storeId)
                    ->when($hasTrackStock, fn ($q) => $q->where('track_stock', 1))
                    ->whereRaw("COALESCE({$stockColumn}, 0) <= 0")
                    ->count();

                $lowStockItems = DB::table('items')
                    ->where('store_id', $storeId)
                    ->selectRaw('
                        id,
                        name,
                        sku,
                        barcode,
                        COALESCE(' . $stockColumn . ', 0) as stock,
                        COALESCE(' . $minStockColumn . ', 0) as min_stock,
                        ' . ($this->columnExists('items', 'buy_price') ? 'buy_price' : '0') . ' as buy_price,
                        ' . ($this->columnExists('items', 'price') ? 'price' : '0') . ' as price
                    ')
                    ->when($hasTrackStock, fn ($q) => $q->where('track_stock', 1))
                    ->whereRaw($lowStockRaw, [$threshold])
                    ->orderBy('stock')
                    ->limit(10)
                    ->get();
            }
        }

        $stockInMTD = $this->tableExists('stock_movements')
            ? (float) DB::table('stock_movements')
                ->where('store_id', $storeId)
                ->whereBetween('date', [$from, $to])
                ->where('type', 'in')
                ->sum('quantity')
            : 0.0;

        $stockOutMTD = $this->tableExists('stock_movements')
            ? (float) DB::table('stock_movements')
                ->where('store_id', $storeId)
                ->whereBetween('date', [$from, $to])
                ->where('type', 'out')
                ->sum('quantity')
            : 0.0;

        // =========================
        // Chart data: sales
        // =========================
        $salesDaily = DB::table('sales')
            ->where('store_id', $storeId)
            ->selectRaw('sale_date as d, COALESCE(SUM(total),0) as sales, COALESCE(SUM(due_amount),0) as due, COUNT(*) as orders')
            ->whereBetween('sale_date', [$chartFrom->toDateString(), $chartTo->toDateString()])
            ->whereNotIn('status', ['cancelled'])
            ->groupBy('sale_date')
            ->get()
            ->keyBy('d');

        $salesChartSales = [];
        $salesChartDue = [];
        $salesChartOrders = [];

        foreach ($chartKeys as $d) {
            $row = $salesDaily->get($d);
            $salesChartSales[] = (float) ($row->sales ?? 0);
            $salesChartDue[] = (float) ($row->due ?? 0);
            $salesChartOrders[] = (int) ($row->orders ?? 0);
        }

        // =========================
        // Chart data: stock in/out
        // =========================
        $stockChartIn = array_fill(0, count(($chartKeys) ?? []), 0);
        $stockChartOut = array_fill(0, count(($chartKeys) ?? []), 0);

        if ($this->tableExists('stock_movements')) {
            $stockDaily = DB::table('stock_movements')
                ->where('store_id', $storeId)
                ->selectRaw("
                    date as d,
                    COALESCE(SUM(CASE WHEN type = 'in' THEN quantity ELSE 0 END),0) as stock_in,
                    COALESCE(SUM(CASE WHEN type = 'out' THEN quantity ELSE 0 END),0) as stock_out
                ")
                ->whereBetween('date', [$chartFrom->toDateString(), $chartTo->toDateString()])
                ->groupBy('date')
                ->get()
                ->keyBy('d');

            $stockChartIn = [];
            $stockChartOut = [];
            foreach ($chartKeys as $d) {
                $row = $stockDaily->get($d);
                $stockChartIn[] = (float) ($row->stock_in ?? 0);
                $stockChartOut[] = (float) ($row->stock_out ?? 0);
            }
        }

        // =========================
        // Accounts: debit / credit / per account balance
        // Account rule: credit increases balance, debit decreases balance.
        // =========================
        $accountBalances = collect();
        $totalAccountBalance = 0.0;
        $accountDebitMTD = 0.0;
        $accountCreditMTD = 0.0;

        if ($this->tableExists('accounts')) {
            $hasAccountTransactions = $this->tableExists('store_account_transactions');

            $paymentAccountIds = Account::query()->paymentTransaction()->pluck('id')->all();
            $accountQuery = DB::table('accounts as a')
                ->leftJoin('payment_methods as pm', 'a.payment_method_id', '=', 'pm.id')
                ->where('a.store_id', $storeId)
                ->whereIn('a.id', $paymentAccountIds ?: [0]);

            if ($hasAccountTransactions) {
                $accountQuery->selectRaw("
                    a.id,
                    a.name,
                    a.account_no,
                    a.provider,
                    a.opening_balance,
                    a.is_active,
                    a.is_primary,
                    COALESCE(pm.name, '-') as method_name,

                    COALESCE((
                        SELECT SUM(t.amount)
                        FROM store_account_transactions t
                        WHERE t.account_id = a.id
                          AND t.store_id = a.store_id
                          AND t.dc = 'credit'
                    ),0) as credit_all,

                    COALESCE((
                        SELECT SUM(t.amount)
                        FROM store_account_transactions t
                        WHERE t.account_id = a.id
                          AND t.store_id = a.store_id
                          AND t.dc = 'debit'
                    ),0) as debit_all,

                    COALESCE((
                        SELECT SUM(t.amount)
                        FROM store_account_transactions t
                        WHERE t.account_id = a.id
                          AND t.store_id = a.store_id
                          AND t.dc = 'credit'
                          AND t.tx_date BETWEEN ? AND ?
                    ),0) as credit_mtd,

                    COALESCE((
                        SELECT SUM(t.amount)
                        FROM store_account_transactions t
                        WHERE t.account_id = a.id
                          AND t.store_id = a.store_id
                          AND t.dc = 'debit'
                          AND t.tx_date BETWEEN ? AND ?
                    ),0) as debit_mtd,

                    (
                        COALESCE(a.opening_balance,0)
                        + COALESCE((
                            SELECT SUM(t.amount)
                            FROM store_account_transactions t
                            WHERE t.account_id = a.id
                              AND t.store_id = a.store_id
                              AND t.dc = 'credit'
                        ),0)
                        - COALESCE((
                            SELECT SUM(t.amount)
                            FROM store_account_transactions t
                            WHERE t.account_id = a.id
                              AND t.store_id = a.store_id
                              AND t.dc = 'debit'
                        ),0)
                    ) as balance
                ", [$from, $to, $from, $to]);
            } else {
                // Graceful first-run fallback before the Store ERP migration is executed.
                $accountQuery->selectRaw("
                    a.id,
                    a.name,
                    a.account_no,
                    a.provider,
                    a.opening_balance,
                    a.is_active,
                    a.is_primary,
                    COALESCE(pm.name, '-') as method_name,
                    0 as credit_all,
                    0 as debit_all,
                    0 as credit_mtd,
                    0 as debit_mtd,
                    COALESCE(a.opening_balance,0) as balance
                ");
            }

            $accountBalances = $accountQuery
                ->orderByDesc('balance')
                ->get();

            $totalAccountBalance = (float) $accountBalances->sum('balance');
            $accountDebitMTD = (float) $accountBalances->sum('debit_mtd');
            $accountCreditMTD = (float) $accountBalances->sum('credit_mtd');
        }

        $accountChartRows = $accountBalances
            ->sortByDesc(fn ($a) => ((float) $a->debit_mtd + (float) $a->credit_mtd))
            ->take(8)
            ->values();

        // =========================
        // Top products / recent activity
        // =========================
        $topSellingProducts = collect();

        if ($this->tableExists('sale_items')) {
            $topSellingProducts = DB::table('sale_items as si')
                ->join('sales as s', 'si.sale_id', '=', 's.id')
                ->where('s.store_id', $storeId)
                ->selectRaw("
                    COALESCE(si.product_name, 'Unknown') as product_name,
                    COALESCE(si.sku, '-') as sku,
                    COALESCE(SUM(si.qty - si.returned_qty),0) as qty,
                    COALESCE(SUM(si.line_total),0) as amount,
                    COALESCE(SUM(si.profit),0) as profit
                ")
                ->whereBetween('s.sale_date', [$from, $to])
                ->whereNotIn('s.status', ['cancelled'])
                ->groupBy('si.product_id', 'si.product_name', 'si.sku')
                ->orderByDesc('amount')
                ->limit(10)
                ->get();
        }

        $latestAccountTransactions = collect();

        if ($this->tableExists('store_account_transactions')) {
            $latestAccountTransactions = DB::table('store_account_transactions as t')
                ->leftJoin('accounts as a', 't.account_id', '=', 'a.id')
                ->where('t.store_id', (int) storeConfigHelper::storeId())
                ->selectRaw("
                    t.id,
                    t.tx_date,
                    t.dc,
                    t.amount,
                    t.type,
                    t.reference_no,
                    t.remark,
                    COALESCE(a.name, '-') as account_name
                ")
                ->orderByDesc('t.tx_date')
                ->orderByDesc('t.id')
                ->limit(8)
                ->get();
        }

        $recentSales = Sale::with('customer')
            ->whereNotIn('status', ['cancelled'])
            ->orderByDesc('sale_date')
            ->orderByDesc('id')
            ->limit(8)
            ->get(['id', 'invoice_no', 'sale_date', 'customer_id', 'total', 'paid_amount', 'due_amount', 'status']);

        $recentPurchases = Purchase::with('supplier')
            ->whereNotIn('status', ['cancelled'])
            ->orderByDesc('purchase_date')
            ->orderByDesc('id')
            ->limit(8)
            ->get(['id', 'po_number', 'purchase_date', 'supplier_id', 'total', 'status']);

        $chartData = [
            'labels' => $chartLabels,
            'sales' => [
                'total' => $salesChartSales,
                'due' => $salesChartDue,
                'orders' => $salesChartOrders,
            ],
            'stock' => [
                'in' => $stockChartIn,
                'out' => $stockChartOut,
            ],
            'accounts' => [
                'labels' => $accountChartRows->pluck('name')->values(),
                'credit' => $accountChartRows->pluck('credit_mtd')->map(fn ($v) => (float) $v)->values(),
                'debit' => $accountChartRows->pluck('debit_mtd')->map(fn ($v) => (float) $v)->values(),
                'balance' => $accountChartRows->pluck('balance')->map(fn ($v) => (float) $v)->values(),
            ],
        ];

        return view('store-panel::home', compact(
            'todaySales',
            'yesterdaySales',
            'salesChangePercent',
            'todayOrders',
            'activeStaff',

            'fromDate',
            'toDate',
            'chartFrom',
            'chartTo',

            'incomeMTD',
            'saleReturnMTD',
            'netSalesMTD',
            'paidMTD',
            'dueMTD',
            'ordersMTD',
            'averageSale',

            'cogsMTD',
            'returnCogsMTD',
            'netCogsMTD',
            'purchaseMTD',
            'purchaseReturnMTD',
            'expenseMTD',
            'salaryPaidMTD',
            'salaryAdvanceMTD',
            'grossProfitMTD',
            'profitMTD',
            'profitMargin',

            'totalReceivable',
            'totalPayable',

            'threshold',
            'totalProducts',
            'activeProducts',
            'totalStockQty',
            'inventoryValue',
            'lowStockCount',
            'outOfStockCount',
            'lowStockItems',
            'stockInMTD',
            'stockOutMTD',

            'accountBalances',
            'totalAccountBalance',
            'accountDebitMTD',
            'accountCreditMTD',
            'latestAccountTransactions',

            'topSellingProducts',
            'recentSales',
            'recentPurchases',
            'chartData'
        ));
    }

    private function tableExists(string $table): bool
    {
        try {
            return Schema::hasTable($table);
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function columnExists(string $table, string $column): bool
    {
        try {
            return Schema::hasColumn($table, $column);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Build daily labels for chart. If range is longer than 45 days,
     * chart uses the latest 45 days while KPI cards still use full selected period.
     */
    private function dateAxis(Carbon $fromDate, Carbon $toDate): array
    {
        $axisFrom = $fromDate->copy()->startOfDay();
        $axisTo   = $toDate->copy()->startOfDay();

        if ($axisFrom->diffInDays($axisTo) > 44) {
            $axisFrom = $axisTo->copy()->subDays(44)->startOfDay();
        }

        $keys = [];
        $labels = [];

        $cursor = $axisFrom->copy();
        while ($cursor->lte($axisTo)) {
            $keys[] = $cursor->format('Y-m-d');
            $labels[] = $cursor->format('M d');
            $cursor->addDay();
        }

        return [$keys, $labels, $axisFrom, $axisTo];
    }
}
