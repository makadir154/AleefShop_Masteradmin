<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\CustomerPayment;
use App\Models\StorePanel\Sale;
use App\Models\StorePanel\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class CustomerStatementController extends Controller
{
    private function filters(Request $request): array
    {
        $customerId = $request->get('customer_id');
        $customerId = $customerId ? (int) $customerId : null;

        $from = $request->get('from_date');
        $to   = $request->get('to_date');

        $fromDate = $from ? Carbon::parse($from)->startOfDay() : now()->startOfMonth()->startOfDay();
        $toDate   = $to ? Carbon::parse($to)->endOfDay() : now()->endOfDay();

        return [$customerId, $fromDate, $toDate];
    }

    private function customersWithDue(Carbon $asOfDate)
    {
        $asOf = $asOfDate->toDateString();

        $salesAgg = Sale::query()
            ->selectRaw('customer_id, COALESCE(SUM(total), 0) as sale_total')
            ->whereDate('sale_date', '<=', $asOf)
            ->where('status', '!=', 'cancelled')
            ->whereNotNull('customer_id')
            ->groupBy('customer_id');

        $payAgg = CustomerPayment::query()
            ->selectRaw('customer_id, COALESCE(SUM(amount + discount), 0) as paid_total')
            ->whereDate('payment_date', '<=', $asOf)
            ->groupBy('customer_id');

        return User::forCurrentStore()
            ->leftJoinSub($salesAgg, 's', fn($j) => $j->on('users.id', '=', 's.customer_id'))
            ->leftJoinSub($payAgg, 'p', fn($j) => $j->on('users.id', '=', 'p.customer_id'))
            ->select([
                'users.id',
                'users.name',
                'users.code',
                DB::raw('COALESCE(users.opening_balance, 0) as opening_balance'),
                DB::raw('COALESCE(s.sale_total, 0) as sale_total'),
                DB::raw('COALESCE(p.paid_total, 0) as paid_total'),
                DB::raw('(COALESCE(users.opening_balance, 0) + COALESCE(s.sale_total, 0) - COALESCE(p.paid_total, 0)) as due_amount'),
            ])
            ->where(function ($q) {
                $q->whereNotNull('s.customer_id')
                    ->orWhereNotNull('p.customer_id')
                    ->orWhere('users.opening_balance', '!=', 0);
            })
            ->orderBy('users.name')
            ->get();
    }

    private function openingBeforePeriod(int $customerId, Carbon $fromDate): float
    {
        $cut = $fromDate->toDateString();

        $opening = (float) User::forCurrentStore()->whereKey($customerId)->value('opening_balance');

        $salesBefore = (float) Sale::query()
            ->where('customer_id', $customerId)
            ->where('status', '!=', 'cancelled')
            ->whereDate('sale_date', '<', $cut)
            ->sum('total');

        $paidBefore = (float) CustomerPayment::query()
            ->where('customer_id', $customerId)
            ->whereDate('payment_date', '<', $cut)
            ->selectRaw('COALESCE(SUM(amount + discount), 0) as total_paid')
            ->value('total_paid');

        return $opening + $salesBefore - $paidBefore;
    }

    private function build(Request $request): array
    {
        [$customerId, $fromDate, $toDate] = $this->filters($request);

        $customers = $this->customersWithDue($toDate);
        $customer = $customerId ? User::forCurrentStore()->find($customerId) : null;

        $rows = collect();

        if (! $customer) {
            return compact('customers', 'customer', 'customerId', 'fromDate', 'toDate', 'rows') + [
                'openingBeforePeriod' => 0,
                'totalDebit' => 0,
                'totalCredit' => 0,
                'endingBalance' => 0,
            ];
        }

        $openingBeforePeriod = $this->openingBeforePeriod($customer->id, $fromDate);

        $rows->push((object) [
            'date' => $fromDate->toDateString(),
            'ref'  => 'OPENING',
            'type' => 'opening',
            'description' => 'Opening balance before selected period',
            'debit'  => 0,
            'credit' => 0,
            'balance' => $openingBeforePeriod,
        ]);

        $sales = Sale::query()
            ->where('customer_id', $customer->id)
            ->whereBetween('sale_date', [$fromDate->toDateString(), $toDate->toDateString()])
            ->where('status', '!=', 'cancelled')
            ->get([
                'id',
                'invoice_no',
                'sale_date',
                'total',
                'status',
                'payment_type',
            ])
            ->map(function ($s) {
                $desc = 'Sale (' . $s->status . ')';

                if (! empty($s->payment_type)) {
                    $desc .= ' • ' . strtoupper($s->payment_type);
                }

                return (object) [
                    'date' => $s->sale_date,
                    'ref'  => $s->invoice_no,
                    'type' => 'sale',
                    'description' => $desc,
                    'debit'  => (float) $s->total,
                    'credit' => 0,
                ];
            });

        $payments = CustomerPayment::query()
            ->leftJoin('payment_methods', 'customer_payments.payment_method_id', '=', 'payment_methods.id')
            ->where('customer_payments.customer_id', $customer->id)
            ->whereBetween('customer_payments.payment_date', [$fromDate->toDateString(), $toDate->toDateString()])
            ->get([
                'customer_payments.id',
                'customer_payments.payment_no',
                'customer_payments.payment_date',
                'customer_payments.amount',
                'customer_payments.discount',
                'customer_payments.reference',
                'customer_payments.notes',
                'customer_payments.sale_id',
                'payment_methods.name as payment_method_name',
            ])
            ->map(function ($p) {
                $credit = (float) $p->amount + (float) $p->discount;

                $method = $p->payment_method_name ?: 'Payment';
                $desc = 'Payment (' . strtoupper($method) . ')';

                if (! empty($p->reference)) {
                    $desc .= ' Ref: ' . $p->reference;
                }

                if ((float) $p->discount > 0) {
                    $desc .= ' • Disc: ' . number_format((float) $p->discount, 2);
                }

                if (! empty($p->notes)) {
                    $desc .= ' — ' . $p->notes;
                }

                return (object) [
                    'date' => $p->payment_date,
                    'ref'  => $p->payment_no,
                    'type' => 'payment',
                    'description' => $desc,
                    'debit'  => 0,
                    'credit' => $credit,
                ];
            });

        $rows = $rows
            ->merge($sales)
            ->merge($payments)
            ->sortBy(function ($r) {
                $pri = match ($r->type) {
                    'opening' => 0,
                    'sale' => 1,
                    'payment' => 2,
                    default => 9,
                };

                return $r->date . '-' . $pri . '-' . $r->ref;
            })
            ->values();

        $balance = $openingBeforePeriod;
        $totalDebit = 0;
        $totalCredit = 0;

        $rows = $rows->map(function ($r) use (&$balance, &$totalDebit, &$totalCredit) {
            $debit = (float) ($r->debit ?? 0);
            $credit = (float) ($r->credit ?? 0);

            if (($r->type ?? '') !== 'opening') {
                $totalDebit += $debit;
                $totalCredit += $credit;

                $balance = $balance + $debit - $credit;
                $r->balance = $balance;
            }

            return $r;
        });

        $endingBalance = $balance;

        return compact(
            'customers',
            'customer',
            'customerId',
            'fromDate',
            'toDate',
            'rows',
            'openingBeforePeriod',
            'totalDebit',
            'totalCredit',
            'endingBalance'
        );
    }

    public function index(Request $request)
    {
        $data = $this->build($request);

        return view('store-panel::reports.customer_statement.index', $data);
    }

    public function print(Request $request)
    {
        $data = $this->build($request);
        $data['isPrint'] = true;

        return view('store-panel::reports.customer_statement.print', $data);
    }
}
