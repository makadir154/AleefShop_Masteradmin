<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\Purchase;
use App\Models\StorePanel\Supplier;
use App\Models\StorePanel\SupplierPayment;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class SupplierStatementController extends Controller
{
    private function filters(Request $request): array
    {
        $supplierId = $request->get('supplier_id');
        $supplierId = $supplierId ? (int) $supplierId : null;

        $from = $request->get('from_date');
        $to   = $request->get('to_date');

        $fromDate = $from ? Carbon::parse($from)->startOfDay() : now()->startOfMonth()->startOfDay();
        $toDate   = $to ? Carbon::parse($to)->endOfDay() : now()->endOfDay();

        return [$supplierId, $fromDate, $toDate];
    }

    private function build(Request $request): array
    {
        [$supplierId, $fromDate, $toDate] = $this->filters($request);

        // ✅ supplier dropdown (show "current due" up to toDate)
        $suppliers = Supplier::query()
            ->orderBy('name')
            ->select(['id', 'name', 'code', 'opening_balance'])
            ->get()
            ->map(function ($s) use ($toDate) {
                $opening = (float) ($s->opening_balance ?? 0);

                $purchTo = (float) Purchase::where('supplier_id', $s->id)
                    ->where('status', '!=', 'cancelled')
                    ->whereDate('purchase_date', '<=', $toDate->toDateString())
                    ->sum('total');

                $retTo = (float) \DB::table('purchase_returns')
                    ->where('supplier_id', $s->id)
                    ->where('status', '!=', 'cancelled')
                    ->whereDate('return_date', '<=', $toDate->toDateString())
                    ->sum('total');

                $payTo = (float) SupplierPayment::where('supplier_id', $s->id)
                    ->whereDate('payment_date', '<=', $toDate->toDateString())
                    ->sum('amount');

                // due = opening + purchases - returns - payments
                $s->due_amount = $opening + $purchTo - $retTo - $payTo;
                return $s;
            });

        $supplier = $supplierId ? Supplier::find($supplierId) : null;

        $rows = collect();
        $openingBalance = 0.0;

        if (!$supplier) {
            return compact('suppliers', 'supplier', 'supplierId', 'fromDate', 'toDate', 'rows', 'openingBalance')
                + ['totalDebit' => 0, 'totalCredit' => 0, 'endingBalance' => 0];
        }

        // ✅ Opening before from date (real statement opening)
        $opening = (float) ($supplier->opening_balance ?? 0);

        $purchBefore = (float) Purchase::where('supplier_id', $supplier->id)
            ->where('status', '!=', 'cancelled')
            ->whereDate('purchase_date', '<', $fromDate->toDateString())
            ->sum('total');

        $retBefore = (float) \DB::table('purchase_returns')
            ->where('supplier_id', $supplier->id)
            ->where('status', '!=', 'cancelled')
            ->whereDate('return_date', '<', $fromDate->toDateString())
            ->sum('total');

        $payBefore = (float) SupplierPayment::where('supplier_id', $supplier->id)
            ->whereDate('payment_date', '<', $fromDate->toDateString())
            ->sum('amount');

        $openingBalance = $opening + $purchBefore - $retBefore - $payBefore;

        // Opening row
        $rows->push((object) [
            'date' => $fromDate->toDateString(),
            'ref'  => 'OPENING',
            'type' => 'opening',
            'description' => 'Opening Balance (Before period)',
            'debit'  => max(0, $openingBalance),
            'credit' => max(0, -$openingBalance), // if negative opening, show credit
        ]);

        // Purchases (Debit)
        $purchases = Purchase::query()
            ->where('supplier_id', $supplier->id)
            ->where('status', '!=', 'cancelled')
            ->whereBetween('purchase_date', [$fromDate->toDateString(), $toDate->toDateString()])
            ->get(['id', 'po_number', 'purchase_date', 'total', 'status', 'notes'])
            ->map(function ($p) {
                return (object) [
                    'date' => $p->purchase_date,
                    'ref'  => $p->po_number,
                    'type' => 'purchase',
                    'description' => 'Purchase (' . $p->status . ')' . (!empty($p->notes) ? ' — ' . $p->notes : ''),
                    'debit'  => (float) $p->total,
                    'credit' => 0,
                ];
            });

        // Purchase Returns (Credit)
        $returns = \DB::table('purchase_returns')
            ->where('supplier_id', $supplier->id)
            ->where('status', '!=', 'cancelled')
            ->whereBetween('return_date', [$fromDate->toDateString(), $toDate->toDateString()])
            ->get(['id', 'return_no', 'return_date', 'total', 'status', 'notes'])
            ->map(function ($r) {
                return (object) [
                    'date' => $r->return_date,
                    'ref'  => $r->return_no,
                    'type' => 'purchase_return',
                    'description' => 'Purchase Return (' . $r->status . ')' . (!empty($r->notes) ? ' — ' . $r->notes : ''),
                    'debit'  => 0,
                    'credit' => (float) $r->total,
                ];
            });

        // Payments (Credit)
        $payments = SupplierPayment::query()
            ->where('supplier_id', $supplier->id)
            ->whereBetween('payment_date', [$fromDate->toDateString(), $toDate->toDateString()])
            ->get(['id', 'payment_no', 'payment_date', 'amount', 'reference', 'notes'])
            ->map(function ($pay) {
                $desc = 'Payment';
                if (!empty($pay->reference)) $desc .= ' Ref: ' . $pay->reference;
                if (!empty($pay->notes)) $desc .= ' — ' . $pay->notes;

                return (object) [
                    'date' => $pay->payment_date,
                    'ref'  => $pay->payment_no,
                    'type' => 'payment',
                    'description' => $desc,
                    'debit'  => 0,
                    'credit' => (float) $pay->amount,
                ];
            });

        $rows = $rows
            ->merge($purchases)
            ->merge($returns)
            ->merge($payments)
            ->sortBy(fn ($r) => $r->date . '-' . $r->ref)
            ->values();

        $balance = 0;
        $totalDebit = 0;
        $totalCredit = 0;

        $rows = $rows->map(function ($r) use (&$balance, &$totalDebit, &$totalCredit) {
            $d = (float) ($r->debit ?? 0);
            $c = (float) ($r->credit ?? 0);

            $totalDebit += $d;
            $totalCredit += $c;

            $balance = $balance + $d - $c;
            $r->balance = $balance;

            return $r;
        });

        $endingBalance = $balance;

        return compact(
            'suppliers',
            'supplier',
            'supplierId',
            'fromDate',
            'toDate',
            'rows',
            'openingBalance',
            'totalDebit',
            'totalCredit',
            'endingBalance'
        );
    }

    public function index(Request $request)
    {
        $data = $this->build($request);
        return view('store-panel::reports.supplier_statement.index', $data);
    }

    public function print(Request $request)
    {
        $data = $this->build($request);
        $data['isPrint'] = true;
        return view('store-panel::reports.supplier_statement.print', $data);
    }
}
