<?php

namespace App\Http\Controllers\StorePanel;


use App\Models\StorePanel\Sale;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use App\Models\StorePanel\User;
use App\StorePanel\Support\DateRangeFilter;

class SaleReportController extends Controller
{
    private function filters(Request $request): array
    {
        $range = DateRangeFilter::from($request);
        $fromDate = $range['from'];
        $toDate = $range['to'];
        $customerId  = $request->filled('customer_id') ? (int) $request->get('customer_id') : null;
        $paymentType = $request->get('payment_type'); // cash | credit | mixed | null
        if (!in_array($paymentType, [null, '', 'cash', 'credit', 'mixed'], true)) $paymentType = null;
        $status = $request->get('status'); // draft | confirmed | cancelled | null
        if (!in_array($status, [null, '', 'draft', 'confirmed', 'cancelled'], true)) $status = null;

        $q = trim((string) $request->get('q', ''));

        return [$fromDate, $toDate, $customerId, $paymentType ?: null, $status ?: null, $q, $range];
    }

    /** Only filters (no select/addSelect) so we can reuse it safely for totals */
    private function filteredQuery(
        Carbon $fromDate,
        Carbon $toDate,
        ?int $customerId,
        ?string $paymentType,
        ?string $status,
        string $q
    ) {
        return Sale::query()
            ->whereBetween('sale_date', [$fromDate->toDateString(), $toDate->toDateString()])
            ->when($customerId, fn($qr) => $qr->where('customer_id', $customerId))
            ->when($paymentType, fn($qr) => $qr->where('payment_type', $paymentType))
            ->when($status, fn($qr) => $qr->where('status', $status))
            ->when($q, function ($qr) use ($q) {
                $qr->where(function ($qq) use ($q) {
                    $qq->where('invoice_no', 'like', "%{$q}%")
                        ->orWhere('remark', 'like', "%{$q}%")
                        ->orWhere('reference_no', 'like', "%{$q}%");
                });
            });
    }

    /** Rows query. CustomerPayment cash is mirrored into sale_payments; only
     * sale_payments is counted as cash paid. Allocation discounts reduce due but
     * are not cash and therefore are tracked separately.
     */
    private function rowsQuery($filtered)
    {
        $salePaymentsSub = DB::table('sale_payments')
            ->selectRaw('COALESCE(SUM(amount),0)')
            ->whereColumn('sale_payments.sale_id', 'sales.id');

        $discountSub = DB::table('customer_payment_allocations')
            ->selectRaw('COALESCE(SUM(discount),0)')
            ->where('kind', 'sale')
            ->whereColumn('customer_payment_allocations.sale_id', 'sales.id');

        return $filtered
            ->with(['customer:id,name,code,phone'])
            ->select('sales.*')
            ->selectSub($salePaymentsSub, 'paid_sale_payments')
            ->selectSub($discountSub, 'allocated_discount')
            ->selectRaw('COALESCE((SELECT SUM(amount) FROM sale_payments sp WHERE sp.sale_id = sales.id),0) as paid_calc')
            ->selectRaw("\n                GREATEST(\n                    COALESCE(sales.total,0)\n                    - COALESCE((SELECT SUM(amount) FROM sale_payments sp WHERE sp.sale_id = sales.id),0)\n                    - COALESCE((SELECT SUM(discount) FROM customer_payment_allocations cpa WHERE cpa.sale_id = sales.id AND cpa.kind = 'sale'),0),\n                    0\n                ) as due_calc\n            ")
            ->orderByDesc('sale_date')
            ->orderByDesc('id');
    }

    private function totals(
        Carbon $fromDate,
        Carbon $toDate,
        ?int $customerId,
        ?string $paymentType,
        ?string $status,
        string $q
    ): array {
        $salesBase = $this->filteredQuery($fromDate, $toDate, $customerId, $paymentType, $status, $q);

        $sp = DB::table('sale_payments')
            ->selectRaw('sale_id, SUM(amount) as paid')
            ->groupBy('sale_id');

        $disc = DB::table('customer_payment_allocations')
            ->where('kind', 'sale')
            ->selectRaw('sale_id, SUM(discount) as discount')
            ->groupBy('sale_id');

        $row = (clone $salesBase)
            ->from('sales')
            ->leftJoinSub($sp, 'sp', fn($j) => $j->on('sp.sale_id', '=', 'sales.id'))
            ->leftJoinSub($disc, 'disc', fn($j) => $j->on('disc.sale_id', '=', 'sales.id'))
            ->reorder()
            ->selectRaw(''
                . 'COALESCE(SUM(sales.subtotal),0) as totalSub, '
                . 'COALESCE(SUM(sales.total),0) as totalSales, '
                . 'COUNT(*) as countSales, '
                . 'COALESCE(SUM(COALESCE(sp.paid,0)),0) as totalPaid, '
                . 'COALESCE(SUM(GREATEST(sales.total - COALESCE(sp.paid,0) - COALESCE(disc.discount,0), 0)),0) as totalDue'
            )
            ->first();

        return [
            'totalSales' => (float) ($row->totalSales ?? 0),
            'totalPaid'  => (float) ($row->totalPaid ?? 0),
            'totalDue'   => (float) ($row->totalDue ?? 0),
            'totalSub'   => (float) ($row->totalSub ?? 0),
            'countSales' => (int) ($row->countSales ?? 0),
        ];
    }

    public function index(Request $request)
    {
        [$fromDate, $toDate, $customerId, $paymentType, $status, $q, $range] = $this->filters($request);

        $customers = User::forCurrentStore()->orderBy('name')->get(['id', 'name', 'code']);

        $filtered = $this->filteredQuery($fromDate, $toDate, $customerId, $paymentType, $status, $q);
        $query    = $this->rowsQuery($filtered);

        $rows = (clone $query)->paginate(30)->withQueryString();

        $totals = $this->totals($fromDate, $toDate, $customerId, $paymentType, $status, $q);

        return view('store-panel::reports.sales.index', array_merge([
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'customers' => $customers,
            'customerId' => $customerId,
            'paymentType' => $paymentType,
            'status' => $status,
            'q' => $q,
            'rows' => $rows,
            'range' => $range,
            'dateModes' => DateRangeFilter::modes(),
        ], $totals));
    }

    public function print(Request $request)
    {
        [$fromDate, $toDate, $customerId, $paymentType, $status, $q, $range] = $this->filters($request);

        $customers = User::forCurrentStore()->orderBy('name')->get(['id', 'name', 'code']);

        $filtered = $this->filteredQuery($fromDate, $toDate, $customerId, $paymentType, $status, $q);
        $query    = $this->rowsQuery($filtered);

        $rows   = (clone $query)->get();
        $totals = $this->totals($fromDate, $toDate, $customerId, $paymentType, $status, $q);

        return view('store-panel::reports.sales.print', array_merge([
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'customers' => $customers,
            'customerId' => $customerId,
            'paymentType' => $paymentType,
            'status' => $status,
            'q' => $q,
            'rows' => $rows,
            'range' => $range,
            'dateModes' => DateRangeFilter::modes(),
        ], $totals));
    }

    
}
