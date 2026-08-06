<?php

namespace App\Http\Controllers\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;
use App\Models\StorePanel\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class CustomerProfitReportController extends Controller
{
    private function filters(Request $request): array
    {
        $from = $request->get('from_date');
        $to   = $request->get('to_date');

        $fromDate = $from ? Carbon::parse($from)->startOfDay() : now()->startOfMonth();
        $toDate   = $to ? Carbon::parse($to)->endOfDay() : now()->endOfDay();

        $customerId = $request->get('customer_id'); // optional filter

        return [$fromDate, $toDate, $customerId];
    }

    private function prevPeriod(Carbon $fromDate, Carbon $toDate): array
    {
        $days = $fromDate->diffInDays($toDate) + 1;
        $prevTo = $fromDate->copy()->subDay()->endOfDay();
        $prevFrom = $prevTo->copy()->subDays($days - 1)->startOfDay();
        return [$prevFrom, $prevTo];
    }

    /**
     * Customer-wise Gross Profit only:
     * Sales = SUM(sales.total)
     * COGS  = SUM(sale_items.buy_total)
     * Gross Profit = Sales - COGS
     */
    private function rows(Carbon $fromDate, Carbon $toDate, $customerId = null)
    {
        // sales grouped by customer
        $storeId = storeConfigHelper::storeId();

        $salesSub = DB::table('sales')
            ->where('store_id', $storeId)
            ->whereBetween('sale_date', [$fromDate->toDateString(), $toDate->toDateString()])
            ->whereNotIn('status', ['cancelled'])
            ->when($customerId, fn($q) => $q->where('customer_id', $customerId))
            ->selectRaw('customer_id, COUNT(*) as invoices, SUM(total) as sales_total')
            ->groupBy('customer_id');

        // cogs grouped by customer (from sale_items.buy_total)
        $cogsSub = DB::table('sale_items')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->where('sales.store_id', $storeId)
            ->whereBetween('sales.sale_date', [$fromDate->toDateString(), $toDate->toDateString()])
            ->whereNotIn('sales.status', ['cancelled'])
            ->when($customerId, fn($q) => $q->where('sales.customer_id', $customerId))
            ->selectRaw('sales.customer_id as customer_id, SUM(sale_items.buy_total) as cogs_total')
            ->groupBy('sales.customer_id');

        $rows = DB::table('users')
            ->where(function ($query) use ($storeId) {
                $query->where('users.store_id', $storeId)->orWhereNull('users.store_id');
            })
            ->leftJoinSub($salesSub, 'ss', fn($j) => $j->on('users.id', '=', 'ss.customer_id'))
            ->leftJoinSub($cogsSub, 'cc', fn($j) => $j->on('users.id', '=', 'cc.customer_id'))
            ->when($customerId, fn($q) => $q->where('users.id', $customerId))
            ->selectRaw('
                users.id,
                users.name,
                users.phone,
                COALESCE(ss.invoices, 0) as invoices,
                COALESCE(ss.sales_total, 0) as sales,
                COALESCE(cc.cogs_total, 0) as cogs,
                (COALESCE(ss.sales_total, 0) - COALESCE(cc.cogs_total, 0)) as gross_profit
            ')
            ->orderByDesc('gross_profit')
            ->get();

        // add margin
        $rows = $rows->map(function ($r) {
            $sales = (float)($r->sales ?? 0);
            $gp    = (float)($r->gross_profit ?? 0);
            $r->gross_margin = $sales > 0 ? ($gp / $sales) * 100 : 0;
            return $r;
        });

        return $rows;
    }

    private function summary($rows): array
    {
        $sales = (float)$rows->sum('sales');
        $cogs  = (float)$rows->sum('cogs');
        $gp    = (float)$rows->sum('gross_profit');
        $gm    = $sales > 0 ? ($gp / $sales) * 100 : 0;

        return [
            'customers'    => (int)$rows->count(),
            'sales'        => $sales,
            'cogs'         => $cogs,
            'grossProfit'  => $gp,
            'grossMargin'  => $gm,
            'invoices'     => (int)$rows->sum('invoices'),
        ];
    }

    private function calcGrowth(float $current, float $prev): float
    {
        if (abs($prev) > 0.000001) {
            return (($current - $prev) / abs($prev)) * 100;
        }
        return $current != 0 ? 100 : 0;
    }

    public function index(Request $request)
    {
        [$fromDate, $toDate, $customerId] = $this->filters($request);

        $customers = User::forCurrentStore()->orderBy('name')->get(['id','name','phone']);

        $rows = $this->rows($fromDate, $toDate, $customerId);
        $summary = $this->summary($rows);

        // previous period growth based on total gross profit
        [$pFrom, $pTo] = $this->prevPeriod($fromDate, $toDate);
        $prevRows = $this->rows($pFrom, $pTo, $customerId);
        $prevSummary = $this->summary($prevRows);

        $growth = $this->calcGrowth((float)$summary['grossProfit'], (float)$prevSummary['grossProfit']);

        return view('store-panel::reports.customer_profit.index', compact(
            'fromDate','toDate','customerId','customers','rows','summary','growth'
        ));
    }

    public function print(Request $request)
    {
        [$fromDate, $toDate, $customerId] = $this->filters($request);

        $customers = User::forCurrentStore()->orderBy('name')->get(['id','name','phone']);

        $rows = $this->rows($fromDate, $toDate, $customerId);
        $summary = $this->summary($rows);

        [$pFrom, $pTo] = $this->prevPeriod($fromDate, $toDate);
        $prevRows = $this->rows($pFrom, $pTo, $customerId);
        $prevSummary = $this->summary($prevRows);

        $growth = $this->calcGrowth((float)$summary['grossProfit'], (float)$prevSummary['grossProfit']);

        $selectedCustomer = null;
        if ($customerId) {
            $selectedCustomer = $customers->firstWhere('id', (int)$customerId);
        }

        return view('store-panel::reports.customer_profit.print', compact(
            'fromDate','toDate','customerId','rows','summary','growth','selectedCustomer'
        ));
    }
}
