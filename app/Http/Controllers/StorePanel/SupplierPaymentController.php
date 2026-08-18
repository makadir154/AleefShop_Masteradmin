<?php

namespace App\Http\Controllers\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;
use App\Models\StorePanel\Purchase;
use App\Models\StorePanel\Supplier;
use App\Models\StorePanel\SupplierPayment;
use App\Models\StorePanel\Account;
use App\Models\StorePanel\AccountTransaction;
use App\Models\StorePanel\PaymentMethod;
use App\StorePanel\Services\StoreDocumentNumberService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;


class SupplierPaymentController extends Controller
{
    public function index(Request $request)
    {
        $suppliers = Supplier::orderBy('name')->get(['id','name','code','opening_balance']);
        $selectedSupplierId = $request->get('supplier_id');
        $paymentMethods = PaymentMethod::where('is_active', 1)->orderBy('name')->get(['id', 'name']);

        return view('store-panel::supplier_payments.index', compact('suppliers', 'selectedSupplierId', 'paymentMethods'));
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

        $totalPaid = $supplierId ? (float) SupplierPayment::where('supplier_id', $supplierId)->sum('amount') : 0.0;

        $items = (clone $base)
            ->orderByDesc('id')
            ->paginate(10)
            ->appends(['q'=>$q,'supplier_id'=>$supplierId]);

        $bill = 0; $opening = 0; $purchases = 0; $balance = 0;
        if ($supplierId) {
            $sup = Supplier::find($supplierId);
            $opening = (float)($sup->opening_balance ?? 0);
            $purchases = (float) Purchase::where('supplier_id', $supplierId)->where('status', '!=', 'cancelled')->sum('total');
            $returns = (float) DB::table('purchase_returns')->where('store_id', storeConfigHelper::storeId())->where('supplier_id', $supplierId)->where('status', '!=', 'cancelled')->sum('total');
            $bill = $opening + $purchases - $returns;
            $balance = max(0, $bill - (float)$totalPaid);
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
            'supplier_id'  => ['required', Supplier::existsRuleForCurrentStore()],
            'payment_date' => ['required','date'],
            'amount'       => ['required','numeric','min:0.01'],
            'payment_method_id' => ['required','exists:payment_methods,id'],
            'account_id'        => ['required', Account::existsRuleForCurrentStore()],
            'reference'    => ['nullable','string','max:120'],
            'notes'        => ['nullable','string','max:255'],
        ]);

        // ✅ ensure account belongs to method
        $accountOk = Account::where('id', $data['account_id'])
            ->where('payment_method_id', $data['payment_method_id'])
            ->exists();

        if (!$accountOk) {
            throw ValidationException::withMessages(['account_id' => 'Invalid account for selected payment method.']);
        }

        $outstanding = $this->supplierOutstanding((int) $data['supplier_id']);
        if (round((float) $data['amount'], 2) > round($outstanding, 2)) {
            throw ValidationException::withMessages(['amount' => 'Payment exceeds supplier outstanding balance of ' . number_format($outstanding, 2) . '.']);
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
            'supplier_id'  => ['required', Supplier::existsRuleForCurrentStore()],
            'payment_date' => ['required','date'],
            'amount'       => ['required','numeric','min:0.01'],

            // ✅ NEW
            'payment_method_id' => ['required','exists:payment_methods,id'],
            'account_id'        => ['required', Account::existsRuleForCurrentStore()],
            'reference'    => ['nullable','string','max:120'],
            'notes'        => ['nullable','string','max:255'],
        ]);

        $accountOk = Account::where('id', $data['account_id'])
            ->where('payment_method_id', $data['payment_method_id'])
            ->exists();

        if (!$accountOk) {
            throw ValidationException::withMessages(['account_id' => 'Invalid account for selected payment method.']);
        }

        $outstanding = $this->supplierOutstanding((int) $data['supplier_id'], (int) $supplierPayment->id);
        if (round((float) $data['amount'], 2) > round($outstanding, 2)) {
            throw ValidationException::withMessages(['amount' => 'Payment exceeds supplier outstanding balance of ' . number_format($outstanding, 2) . '.']);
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

    private function supplierOutstanding(int $supplierId, ?int $ignorePaymentId = null): float
    {
        $supplier = Supplier::findOrFail($supplierId);
        $opening = (float) ($supplier->opening_balance ?? 0);
        $purchases = (float) Purchase::where('supplier_id', $supplierId)
            ->where('status', '!=', 'cancelled')
            ->sum('total');
        $returns = (float) DB::table('purchase_returns')
            ->where('store_id', storeConfigHelper::storeId())
            ->where('supplier_id', $supplierId)
            ->where('status', '!=', 'cancelled')
            ->sum('total');
        $paid = (float) SupplierPayment::where('supplier_id', $supplierId)
            ->when($ignorePaymentId, fn ($q) => $q->where('id', '!=', $ignorePaymentId))
            ->sum('amount');

        return max(0, round($opening + $purchases - $returns - $paid, 2));
    }

    private function generatePaymentNo(): string
    {
        return StoreDocumentNumberService::next(
            channel: 'SPAY', targetTable: 'supplier_payments', targetColumn: 'payment_no', storeId: storeConfigHelper::storeId()
        );
    }
}
