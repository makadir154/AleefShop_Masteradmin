<?php

namespace App\Http\Controllers\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;
use App\Models\StorePanel\User;
use App\Models\StorePanel\Sale;
use App\Models\StorePanel\SalePayment;
use App\Models\StorePanel\CustomerPayment;
use App\Models\StorePanel\CustomerPaymentAllocation;
use App\Models\StorePanel\Account;
use App\Models\StorePanel\AccountTransaction;
use App\Models\StorePanel\PaymentMethod;
use App\StorePanel\Services\StoreDocumentNumberService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Schema;

class CustomerPaymentController extends Controller
{
    public function index(Request $request)
    {
        $customers = User::forCurrentStore()->orderBy('name')->get([
            'id',
            'name',
            'phone',
            'email',
            'address',
            'opening_balance',
        ]);

        $selectedCustomerId = $request->get('customer_id');
        $paymentMethods = PaymentMethod::where('is_active', 1)->orderBy('name')->get(['id', 'name']);

        return view('store-panel::customer_payments.index', compact('customers', 'selectedCustomerId', 'paymentMethods'));
    }

    /**
     * Sales list for manual invoice selection
     * Due = total - sale_payments sum(amount)
     */
    public function sales(Request $request)
    {
        $customerId = (int) $request->get('customer_id');

        if (!$customerId) {
            return response()->json(['ok' => true, 'items' => []]);
        }

        $items = Sale::query()
            ->where('customer_id', $customerId)
            ->where('status', '!=', 'cancelled')
            ->withSum('salePayments as sale_paid', 'amount')
            ->withSum('customerPaymentAllocations as allocated_discount', 'discount')
            ->orderBy('sale_date')
            ->orderBy('id')
            ->get(['id', 'invoice_no', 'sale_date', 'total'])
            ->filter(function ($sale) {
                return ((float) $sale->total - (float) ($sale->sale_paid ?? 0) - (float) ($sale->allocated_discount ?? 0)) > 0;
            })
            ->map(function ($sale) {
                $paid = (float) ($sale->sale_paid ?? 0);
                $discount = (float) ($sale->allocated_discount ?? 0);
                $due  = max(0, (float) $sale->total - $paid - $discount);

                return [
                    'id' => $sale->id,
                    'invoice_no' => $sale->invoice_no,
                    'sale_date' => $sale->sale_date ? \Carbon\Carbon::parse($sale->sale_date)->format('Y-m-d') : '',
                    'total' => round((float) $sale->total, 2),
                    'paid' => round($paid, 2),
                    'due' => round($due, 2),
                ];
            })
            ->values();

        return response()->json(['ok' => true, 'items' => $items]);
    }

    public function accounts(Request $request)
    {
        $pm = (int) $request->get('payment_method_id');

        if (!$pm) {
            return response()->json(['ok' => true, 'items' => []]);
        }

        $items = Account::query()
            ->where('payment_method_id', $pm)
            ->where('is_active', 1)
            ->orderBy('name')
            ->get(['id', 'name', 'account_no', 'provider']);

        return response()->json(['ok' => true, 'items' => $items]);
    }

    public function fetch(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        $customerId = $request->get('customer_id');
        $customerId = $customerId ? (int) $customerId : null;

        $base = CustomerPayment::query()
            ->with([
                'customer:id,name,phone,email,address,opening_balance',
                'sale:id,invoice_no,sale_date,total,customer_id',
                'account:id,name',
                'paymentMethod:id,name',
                'allocations:id,customer_payment_id,kind,sale_id,amount,discount',
            ])
            ->when($customerId, fn($qr) => $qr->where('customer_id', $customerId))
            ->when($q, function ($qr) use ($q) {
                $qr->where(function ($w) use ($q) {
                    $w->where('payment_no', 'like', "%{$q}%")
                        ->orWhere('reference', 'like', "%{$q}%")
                        ->orWhereHas('customer', fn($c) => $c->where('name', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%"))
                        ->orWhereHas('sale', fn($s) => $s->where('invoice_no', 'like', "%{$q}%"));
                });
            });

        $items = (clone $base)
            ->orderByDesc('id')
            ->paginate(10)
            ->appends([
                'q' => $q,
                'customer_id' => $customerId,
            ]);

        $salesTotal = 0;
        $openingTotal = 0;
        $salePaidTotal = 0;
        $openingPaidTotal = 0;
        $totalDiscount = 0;
        $bill = 0;
        $paid = 0;
        $payable = 0;
        $balance = 0;

        if ($customerId) {
            $customer = User::forCurrentStore()->find($customerId);

            $openingTotal = (float) ($customer->opening_balance ?? 0);

            $salesQuery = Sale::query()
                ->where('customer_id', $customerId)
                ->where('status', '!=', 'cancelled');

            $salesTotal = (float) $salesQuery->sum('total');

            $saleIds = (clone $salesQuery)->pluck('id');

            // Paid against invoices
            $salePaidTotal = (float) SalePayment::query()
                ->whereIn('sale_id', $saleIds)
                ->sum('amount');

            // Paid against opening balance
            $openingPaidTotal = (float) CustomerPaymentAllocation::query()
                ->where('customer_id', $customerId)
                ->where('kind', 'opening')
                ->selectRaw('COALESCE(SUM(amount),0) as total')
                ->value('total');

            // All discounts
            $totalDiscount = (float) CustomerPayment::query()
                ->where('customer_id', $customerId)
                ->sum('discount');

            $bill = round($openingTotal + $salesTotal, 2);

            // total paid = opening paid + sale paid
            $paid = round($openingPaidTotal + $salePaidTotal, 2);

            $payable = max(0, round($bill - $totalDiscount, 2));
            $balance = max(0, round($payable - $paid, 2));
        }

        return response()->json([
            'ok' => true,
            'rows_html' => view('store-panel::customer_payments.partials.rows', compact('items'))->render(),
            'pagination_html' => view('store-panel::customer_payments.partials.pagination', compact('items'))->render(),
            'total' => $items->total(),
            'summary' => [
                'opening'      => round($openingTotal, 2),
                'sales'        => round($salesTotal, 2),
                'bill'         => round($bill, 2),
                'discount'     => round($totalDiscount, 2),
                'payable'      => round($payable, 2),
                'sale_paid'    => round($salePaidTotal, 2),
                'opening_paid' => round($openingPaidTotal, 2),
                'paid'         => round($paid, 2),
                'balance'      => round($balance, 2),
                'due'          => round($balance, 2),
            ],
        ]);
    }
    /**
     * Save customer payment
     * 1) save customer_payments
     * 2) save allocations
     * 3) save allocated sale amounts into sale_payments
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'customer_id'        => ['required', User::existsRuleForCurrentStore()],
            'apply_mode'         => ['required', Rule::in(['invoice', 'fifo'])],
            'sale_id'            => ['nullable', Sale::existsRuleForCurrentStore()],
            'payment_date'       => ['required', 'date'],
            'amount'             => ['required', 'numeric', 'min:0.01'],
            'discount'           => ['nullable', 'numeric', 'min:0'],
            'payment_method_id'  => ['required', 'exists:payment_methods,id'],
            'account_id'         => ['required', Account::existsRuleForCurrentStore()],
            'reference'          => ['nullable', 'string', 'max:120'],
            'notes'              => ['nullable', 'string', 'max:255'],
        ]);

        return DB::transaction(function () use ($data) {
            $customer = User::forCurrentStore()->findOrFail($data['customer_id']);
            
            $accountOk = Account::where('id', $data['account_id'])
                ->where('payment_method_id', $data['payment_method_id'])
                ->exists();

            if (!$accountOk) {
                throw ValidationException::withMessages(['account_id' => 'Invalid account for selected payment method.']);
            }

            if ($data['apply_mode'] === 'invoice') {
                if (empty($data['sale_id'])) {
                    throw ValidationException::withMessages(['sale_id' => 'Invoice is required in invoice mode.']);
                }

                $sale = Sale::query()
                    ->where('id', $data['sale_id'])
                    ->where('customer_id', $data['customer_id'])
                    ->where('status', '!=', 'cancelled')
                    ->first();

                if (!$sale) {
                    throw ValidationException::withMessages(['sale_id' => 'Invalid invoice for this customer.']);
                }

                $salePaid = (float) SalePayment::where('sale_id', $sale->id)->sum('amount');
                $saleDiscount = (float) CustomerPaymentAllocation::where('sale_id', $sale->id)->where('kind', 'sale')->sum('discount');
                $saleDue  = max(0, round((float) $sale->total - $salePaid - $saleDiscount, 2));

                if ($saleDue <= 0) {
                    throw ValidationException::withMessages(['sale_id' => 'Selected invoice has no due.']);
                }
            }

            $amount   = round((float) $data['amount'], 2);
            $discount = round((float) ($data['discount'] ?? 0), 2);

            if ($amount <= 0 && $discount <= 0) {
                throw ValidationException::withMessages(['amount' => 'Amount or discount must be greater than zero.']);
            }

            $paymentNo = $this->generatePaymentNo();

            $customerPayment = CustomerPayment::create([
                'payment_no'         => $paymentNo,
                'customer_id'        => $data['customer_id'],
                'sale_id'            => $data['apply_mode'] === 'invoice' ? $data['sale_id'] : null,
                'apply_mode'         => $data['apply_mode'],
                'payment_date'       => $data['payment_date'],
                'amount'             => $amount,
                'discount'           => $discount,
                'payment_method_id'  => $data['payment_method_id'],
                'account_id'         => $data['account_id'],
                'reference'          => $data['reference'] ?? null,
                'notes'              => $data['notes'] ?? null,
            ]);

            [$allocatedAmount, $allocatedDiscount] = $this->allocatePayment(
                $customerPayment,
                $customer,
                $amount,
                $discount,
                $data
            );

            if ($allocatedAmount <= 0 && $allocatedDiscount <= 0) {
                throw ValidationException::withMessages(['amount' => 'No due found to allocate this payment.']);
            }

            $customerPayment->update([
                'amount'   => $allocatedAmount,
                'discount' => $allocatedDiscount,
            ]);

            $this->syncSalePaymentsFromCustomerPayment($customerPayment);

            if ($allocatedAmount > 0) {
                AccountTransaction::create([
                    'account_id'       => $data['account_id'],
                    'dc'               => 'credit',
                    'amount'           => $allocatedAmount,
                    'type'             => 'customer_payment',
                    'reference_no'     => $paymentNo,
                    'reference_id'     => $customerPayment->id,
                    'reference_table'  => 'customer_payments',
                    'tx_date'          => $data['payment_date'],
                    'remark'           => "Customer payment {$paymentNo}",
                    'created_by'       => \App\StorePanel\Helpers\storeConfigHelper::actorId(),
                ]);
            }

            return response()->json([
                'ok' => true,
                'message' => 'Customer payment saved successfully.',
                'print_url' => route('store-panel.customer_payments.print', $customerPayment),
            ]);
        });
    }

    /**
     * Update payment
     * remove old allocations + related sale_payments
     * then reallocate and reinsert sale_payments
     */
    public function update(Request $request, CustomerPayment $customerPayment)
    {
        $data = $request->validate([
            'customer_id'        => ['required', User::existsRuleForCurrentStore()],
            'apply_mode'         => ['required', Rule::in(['invoice', 'fifo'])],
            'sale_id'            => ['nullable', Sale::existsRuleForCurrentStore()],
            'payment_date'       => ['required', 'date'],
            'amount'             => ['required', 'numeric', 'min:0.01'],
            'discount'           => ['nullable', 'numeric', 'min:0'],
            'payment_method_id'  => ['required', 'exists:payment_methods,id'],
            'account_id'         => ['required', Account::existsRuleForCurrentStore()],
            'reference'          => ['nullable', 'string', 'max:120'],
            'notes'              => ['nullable', 'string', 'max:255'],
        ]);

        return DB::transaction(function () use ($data, $customerPayment) {
            $customer = User::forCurrentStore()->findOrFail($data['customer_id']);

            $accountOk = Account::where('id', $data['account_id'])
                ->where('payment_method_id', $data['payment_method_id'])
                ->exists();

            if (!$accountOk) {
                throw ValidationException::withMessages(['account_id' => 'Invalid account for selected payment method.']);
            }

            if ($data['apply_mode'] === 'invoice') {
                if (empty($data['sale_id'])) {
                    throw ValidationException::withMessages(['sale_id' => 'Invoice is required in invoice mode.']);
                }

                $validSale = Sale::query()
                    ->where('id', $data['sale_id'])
                    ->where('customer_id', $data['customer_id'])
                    ->where('status', '!=', 'cancelled')
                    ->exists();

                if (!$validSale) {
                    throw ValidationException::withMessages(['sale_id' => 'Invalid invoice for this customer.']);
                }
            }

            // delete old mirrored sale_payments for this customer payment
            $this->deleteMirroredSalePayments($customerPayment);

            // delete old allocations
            CustomerPaymentAllocation::where('customer_payment_id', $customerPayment->id)->delete();

            $amount   = round((float) $data['amount'], 2);
            $discount = round((float) ($data['discount'] ?? 0), 2);

            $customerPayment->update([
                'customer_id'       => $data['customer_id'],
                'sale_id'           => $data['apply_mode'] === 'invoice' ? $data['sale_id'] : null,
                'apply_mode'        => $data['apply_mode'],
                'payment_date'      => $data['payment_date'],
                'amount'            => $amount,
                'discount'          => $discount,
                'payment_method_id' => $data['payment_method_id'],
                'account_id'        => $data['account_id'],
                'reference'         => $data['reference'] ?? null,
                'notes'             => $data['notes'] ?? null,
            ]);

            [$allocatedAmount, $allocatedDiscount] = $this->allocatePayment(
                $customerPayment,
                $customer,
                $amount,
                $discount,
                $data
            );

            if ($allocatedAmount <= 0 && $allocatedDiscount <= 0) {
                throw ValidationException::withMessages(['amount' => 'No due found to allocate this payment.']);
            }

            $customerPayment->update([
                'amount'   => $allocatedAmount,
                'discount' => $allocatedDiscount,
            ]);

            // sync sale_payments from fresh allocations
            $this->syncSalePaymentsFromCustomerPayment($customerPayment);

            $tx = AccountTransaction::where('type', 'customer_payment')
                ->where('reference_table', 'customer_payments')
                ->where('reference_id', $customerPayment->id)
                ->first();

            if ($allocatedAmount <= 0) {
                if ($tx) {
                    $tx->delete();
                }
            } else {
                if (!$tx) {
                    $tx = new AccountTransaction();
                    $tx->type = 'customer_payment';
                    $tx->reference_table = 'customer_payments';
                    $tx->reference_id = $customerPayment->id;
                    $tx->dc = 'credit';
                    $tx->created_by = \App\StorePanel\Helpers\storeConfigHelper::actorId();
                }

                $tx->account_id = $data['account_id'];
                $tx->amount = $allocatedAmount;
                $tx->tx_date = $data['payment_date'];
                $tx->reference_no = $customerPayment->payment_no;
                $tx->remark = "Customer payment {$customerPayment->payment_no}";
                $tx->save();
            }

            return response()->json([
                'ok' => true,
                'message' => 'Customer payment updated successfully.',
                'print_url' => route('store-panel.customer_payments.print', $customerPayment),
            ]);
        });
    }

    public function destroy(CustomerPayment $customerPayment)
    {
        return DB::transaction(function () use ($customerPayment) {
            AccountTransaction::where('type', 'customer_payment')
                ->where('reference_table', 'customer_payments')
                ->where('reference_id', $customerPayment->id)
                ->delete();

            $this->deleteMirroredSalePayments($customerPayment);

            CustomerPaymentAllocation::where('customer_payment_id', $customerPayment->id)->delete();

            $customerPayment->delete();

            return response()->json([
                'ok' => true,
                'message' => 'Payment deleted successfully.',
            ]);
        });
    }

    public function print(CustomerPayment $customerPayment)
    {
        $customerPayment->load(['customer', 'sale', 'allocations.sale', 'account', 'paymentMethod']);

        $customer = $customerPayment->customer;

        $salesTotal = (float) Sale::query()
            ->where('customer_id', $customer->id)
            ->where('status', '!=', 'cancelled')
            ->sum('total');

        $opening = (float) ($customer->opening_balance ?? 0);

        $saleIds = Sale::query()
            ->where('customer_id', $customer->id)
            ->where('status', '!=', 'cancelled')
            ->pluck('id');

        $salePaidSum = (float) SalePayment::query()
            ->whereIn('sale_id', $saleIds)
            ->sum('amount');

        $paidSum = (float) CustomerPayment::where('customer_id', $customer->id)->sum('amount');
        $discSum = (float) CustomerPayment::where('customer_id', $customer->id)->sum('discount');
        $openingPaid = (float) CustomerPaymentAllocation::where('customer_id', $customer->id)
            ->where('kind', 'opening')->sum('amount');

        $bill = $salesTotal + $opening;
        $due = max(0, $bill - $salePaidSum - $openingPaid - $discSum);

        return view('store-panel::customer_payments.print', compact(
            'customerPayment',
            'paidSum',
            'discSum',
            'due',
            'bill',
            'opening',
            'salePaidSum'
        ));
    }

    private function allocatePayment(
        CustomerPayment $payment,
        User $customer,
        float $amount,
        float $discount,
        array $data
    ): array {
        $remainingAmount = $amount;
        $remainingDiscount = $discount;

        $allocatedAmount = 0;
        $allocatedDiscount = 0;

        // FIFO opening balance first
        $openingBalance = (float) ($customer->opening_balance ?? 0);

        $openingPaid = (float) CustomerPaymentAllocation::query()
            ->where('customer_id', $customer->id)
            ->where('kind', 'opening')
            ->sum('amount');

        $openingDisc = (float) CustomerPaymentAllocation::query()
            ->where('customer_id', $customer->id)
            ->where('kind', 'opening')
            ->sum('discount');

        $openingDue = max(0, $openingBalance - ($openingPaid + $openingDisc));

        if ($openingDue > 0 && $data['apply_mode'] === 'fifo') {
            $discPart = min($remainingDiscount, $openingDue);
            $openingDueAfterDisc = max(0, $openingDue - $discPart);
            $amountPart = min($remainingAmount, $openingDueAfterDisc);

            if ($discPart > 0 || $amountPart > 0) {
                CustomerPaymentAllocation::create([
                    'customer_payment_id' => $payment->id,
                    'customer_id'         => $customer->id,
                    'kind'                => 'opening',
                    'sale_id'             => null,
                    'amount'              => $amountPart,
                    'discount'            => $discPart,
                    'alloc_date'          => $payment->payment_date,
                    'note'                => 'Allocated to opening balance',
                ]);

                $allocatedAmount += $amountPart;
                $allocatedDiscount += $discPart;
                $remainingAmount -= $amountPart;
                $remainingDiscount -= $discPart;
            }
        }

        $sales = Sale::query()
            ->where('customer_id', $customer->id)
            ->where('status', '!=', 'cancelled')
            ->when(
                $data['apply_mode'] === 'invoice' && !empty($data['sale_id']),
                fn($q) => $q->where('id', $data['sale_id'])
            )
            ->orderBy('sale_date')
            ->orderBy('id')
            ->get(['id', 'invoice_no', 'sale_date', 'total']);

        foreach ($sales as $sale) {
            if ($remainingAmount <= 0 && $remainingDiscount <= 0) {
                break;
            }

            $salePaid = (float) SalePayment::query()
                ->where('sale_id', $sale->id)
                ->sum('amount');
            $saleDiscount = (float) CustomerPaymentAllocation::query()
                ->where('sale_id', $sale->id)
                ->where('kind', 'sale')
                ->sum('discount');

            $due = max(0, (float) $sale->total - $salePaid - $saleDiscount);

            if ($due <= 0) {
                continue;
            }

            // invoice mode এ discount practically apply না করাই better
            $discPart = 0;
            if ($data['apply_mode'] === 'fifo') {
                $discPart = min($remainingDiscount, $due);
            }

            $dueAfterDisc = max(0, $due - $discPart);
            $amountPart = min($remainingAmount, $dueAfterDisc);

            if ($discPart <= 0 && $amountPart <= 0) {
                continue;
            }

            CustomerPaymentAllocation::create([
                'customer_payment_id' => $payment->id,
                'customer_id'         => $customer->id,
                'kind'                => 'sale',
                'sale_id'             => $sale->id,
                'amount'              => $amountPart,
                'discount'            => $discPart,
                'alloc_date'          => $payment->payment_date,
                'note'                => $data['apply_mode'] === 'invoice'
                    ? 'Manual invoice allocation'
                    : 'FIFO allocation',
            ]);

            $allocatedAmount += $amountPart;
            $allocatedDiscount += $discPart;
            $remainingAmount -= $amountPart;
            $remainingDiscount -= $discPart;
        }

        return [
            round($allocatedAmount, 2),
            round($allocatedDiscount, 2),
        ];
    }

    /**
     * Mirror sale allocations into sale_payments
     */
    private function syncSalePaymentsFromCustomerPayment(CustomerPayment $customerPayment): void
    {
        $customerPayment->loadMissing('allocations');

        foreach ($customerPayment->allocations as $alloc) {
            if ($alloc->kind !== 'sale' || !$alloc->sale_id) {
                continue;
            }

            if ((float) $alloc->amount <= 0) {
                continue;
            }

            SalePayment::create([
                'sale_id'           => $alloc->sale_id,
                'payment_method_id' => $customerPayment->payment_method_id,
                'account_id'        => $customerPayment->account_id,
                'amount'            => (float) $alloc->amount,
                'reference'         => $customerPayment->reference ?: $customerPayment->payment_no,
                'source_type'       => Schema::hasColumn('sale_payments', 'source_type') ? 'customer_payment' : null,
                'source_id'         => Schema::hasColumn('sale_payments', 'source_id') ? $customerPayment->id : null,
            ]);
        }
    }

    /**
     * Remove sale_payments created from this customer payment
     */
    private function deleteMirroredSalePayments(CustomerPayment $customerPayment): void
    {
        $query = SalePayment::query();

        $saleIds = CustomerPaymentAllocation::query()
            ->where('customer_payment_id', $customerPayment->id)
            ->where('kind', 'sale')
            ->whereNotNull('sale_id')
            ->pluck('sale_id');

        if (Schema::hasColumn('sale_payments', 'source_type') && Schema::hasColumn('sale_payments', 'source_id')) {
            SalePayment::query()
                ->where('source_type', 'customer_payment')
                ->where('source_id', $customerPayment->id)
                ->delete();

            // Remove untagged mirror rows created before source tagging was introduced.
            if ($saleIds->isNotEmpty()) {
                SalePayment::query()
                    ->whereNull('source_type')
                    ->where('payment_method_id', $customerPayment->payment_method_id)
                    ->where('account_id', $customerPayment->account_id)
                    ->where('reference', $customerPayment->reference ?: $customerPayment->payment_no)
                    ->whereIn('sale_id', $saleIds)
                    ->delete();
            }

            return;
        }

        // Legacy fallback for databases before source tagging was introduced.
        if ($saleIds->isNotEmpty()) {
            $query->where('payment_method_id', $customerPayment->payment_method_id)
                ->where('account_id', $customerPayment->account_id)
                ->where('reference', $customerPayment->reference ?: $customerPayment->payment_no)
                ->whereIn('sale_id', $saleIds)
                ->delete();
        }
    }

    private function generatePaymentNo(): string
    {
        return StoreDocumentNumberService::next(
            channel: 'CPAY', targetTable: 'customer_payments', targetColumn: 'payment_no', storeId: storeConfigHelper::storeId()
        );
    }
}
