<?php

namespace App\Http\Controllers\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;
use App\Models\StorePanel\Purchase;
use App\Models\StorePanel\Supplier;
use App\Models\StorePanel\SupplierPayment;
use App\Models\StorePanel\Account;
use App\Models\StorePanel\AccountTransaction;
use App\StorePanel\Services\StoreDocumentNumberService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;


class SupplierPaymentController extends Controller
{
    public function index(Request $request)
    {
        $suppliers = Supplier::orderBy('name')->get(['id','name','code','opening_balance']);
        $selectedSupplierId = $request->get('supplier_id');

        return view('store-panel::supplier_payments.index', compact('suppliers', 'selectedSupplierId'));
    }

    // ✅ NEW: accounts list by payment method
    public function accounts(Request $request)
    {
        $pm = (int)$request->get('payment_method_id');
        if (!$pm) return response()->json(['ok'=>true, 'items'=>[]]);

        $items = Account::query()
            ->where('payment_method_id', $pm)
            ->where('is_active', 1)
            ->orderBy('name')
            ->get(['id','name','account_no','provider']);

        return response()->json(['ok'=>true, 'items'=>$items]);
    }

    public function fetch(Request $request)
    {
        $q = trim((string)$request->get('q', ''));
        $supplierId = $request->get('supplier_id');
        $supplierId = $supplierId ? (int)$supplierId : null;

        $base = SupplierPayment::query()
            ->with([
                'supplier:id,name,code,opening_balance',
                'account:id,name',
                'paymentMethod:id,name',
            ])
            ->when($supplierId, fn($qr) => $qr->where('supplier_id', $supplierId))
            ->when($q, function($qr) use ($q){
                $qr->where('payment_no','like',"%{$q}%")
                    ->orWhere('reference','like',"%{$q}%")
                    ->orWhereHas('supplier', fn($s) => $s->where('name','like',"%{$q}%")->orWhere('code','like',"%{$q}%"));
            });

        $totalPaid = (clone $base)->sum('amount');

        $items = (clone $base)
            ->orderByDesc('id')
            ->paginate(10)
            ->appends(['q'=>$q,'supplier_id'=>$supplierId]);

        $bill = 0; $opening = 0; $purchases = 0; $balance = 0;
        if ($supplierId) {
            $sup = Supplier::find($supplierId);
            $opening = (float)($sup->opening_balance ?? 0);
            $purchases = (float) Purchase::where('supplier_id', $supplierId)->sum('total');
            $bill = $opening + $purchases;
            $balance = $bill - (float)$totalPaid;
        }

        return response()->json([
            'ok' => true,
            'rows_html' => view('store-panel::supplier_payments.partials.rows', compact('items'))->render(),
            'pagination_html' => view('store-panel::supplier_payments.partials.pagination', compact('items'))->render(),
            'total' => $items->total(),
            'summary' => [
                'opening' => $opening,
                'purchases' => $purchases,
                'bill' => $bill,
                'paid' => (float)$totalPaid,
                'balance' => (float)$balance,
            ],
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'supplier_id'  => ['required','exists:suppliers,id'],
            'payment_date' => ['required','date'],
            'amount'       => ['required','numeric','min:0.01'],
            'payment_method_id' => ['required','exists:payment_methods,id'],
            'account_id'        => ['required','exists:accounts,id'],
            'reference'    => ['nullable','string','max:120'],
            'notes'        => ['nullable','string','max:255'],
        ]);

        // ✅ ensure account belongs to method
        $accountOk = Account::where('id', $data['account_id'])
            ->where('payment_method_id', $data['payment_method_id'])
            ->exists();

        if (!$accountOk) {
            return response()->json(['ok'=>false, 'message'=>'Invalid account for selected method.'], 422);
        }

        return DB::transaction(function () use ($data) {

            $paymentNo = $this->generatePaymentNo();
            $amount = round((float)$data['amount'], 2);

            $pay = SupplierPayment::create([
                'payment_no'   => $paymentNo,
                'supplier_id'  => $data['supplier_id'],
                'payment_date' => $data['payment_date'],
                'amount'       => $amount,

                'payment_method_id' => $data['payment_method_id'],
                'account_id' => $data['account_id'],

                'reference'    => $data['reference'] ?? null,
                'notes'        => $data['notes'] ?? null,
            ]);

            // ✅ supplier payment = money OUT => DEBIT
            AccountTransaction::create([
                'account_id' => $data['account_id'],
                'dc' => 'debit',
                'amount' => $amount,
                'type' => 'supplier_payment',

                'reference_no' => $paymentNo,
                'reference_id' => $pay->id,
                'reference_table' => 'supplier_payments',

                'tx_date' => $data['payment_date'],
                'remark' => "Supplier payment {$paymentNo}",
                'created_by' => \App\StorePanel\Helpers\storeConfigHelper::actorId(),
            ]);

            return response()->json([
                'ok' => true,
                'message' => 'Supplier payment saved successfully.',
            ]);
        });
    }

    public function update(Request $request, SupplierPayment $supplierPayment)
    {
        $data = $request->validate([
            'supplier_id'  => ['required','exists:suppliers,id'],
            'payment_date' => ['required','date'],
            'amount'       => ['required','numeric','min:0.01'],

            // ✅ NEW
            'payment_method_id' => ['required','exists:payment_methods,id'],
            'account_id'        => ['required','exists:accounts,id'],
            'reference'    => ['nullable','string','max:120'],
            'notes'        => ['nullable','string','max:255'],
        ]);

        $accountOk = Account::where('id', $data['account_id'])
            ->where('payment_method_id', $data['payment_method_id'])
            ->exists();

        if (!$accountOk) {
            return response()->json(['ok'=>false, 'message'=>'Invalid account for selected method.'], 422);
        }

        return DB::transaction(function () use ($data, $supplierPayment) {

            $amount = round((float)$data['amount'], 2);

            $supplierPayment->update([
                'supplier_id'  => $data['supplier_id'],
                'payment_date' => $data['payment_date'],
                'amount'       => $amount,

                'payment_method_id' => $data['payment_method_id'],
                'account_id' => $data['account_id'],

                'reference'    => $data['reference'] ?? null,
                'notes'        => $data['notes'] ?? null,
            ]);

            // ✅ update tx
            $tx = AccountTransaction::where('type','supplier_payment')
                ->where('reference_table','supplier_payments')
                ->where('reference_id', $supplierPayment->id)
                ->first();

            if (!$tx) {
                $tx = new AccountTransaction();
                $tx->type = 'supplier_payment';
                $tx->reference_table = 'supplier_payments';
                $tx->reference_id = $supplierPayment->id;
                $tx->dc = 'debit';
                $tx->created_by = \App\StorePanel\Helpers\storeConfigHelper::actorId();
            }

            $tx->account_id = $data['account_id'];
            $tx->amount = $amount;
            $tx->tx_date = $data['payment_date'];
            $tx->reference_no = $supplierPayment->payment_no;
            $tx->remark = "Supplier payment {$supplierPayment->payment_no}";
            $tx->save();

            return response()->json([
                'ok' => true,
                'message' => 'Supplier payment updated successfully.',
            ]);
        });
    }

    public function destroy(SupplierPayment $supplierPayment)
    {
        return DB::transaction(function () use ($supplierPayment) {

            AccountTransaction::where('type','supplier_payment')
                ->where('reference_table','supplier_payments')
                ->where('reference_id', $supplierPayment->id)
                ->delete();

            $supplierPayment->delete();

            return response()->json([
                'ok' => true,
                'message' => 'Payment deleted successfully.',
            ]);
        });
    }

    private function generatePaymentNo(): string
    {
        return StoreDocumentNumberService::next(
            channel: 'SPAY', targetTable: 'supplier_payments', targetColumn: 'payment_no', storeId: storeConfigHelper::storeId()
        );
    }
}
