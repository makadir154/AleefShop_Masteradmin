<?php

namespace App\StorePanel\Services\Accounting;

use App\Models\StorePanel\Account;
use App\Models\StorePanel\AccountTransaction;
use App\Models\StorePanel\CourierPayment;
use App\Models\StorePanel\CourierShipment;
use App\Models\StorePanel\CustomerPayment;
use App\Models\StorePanel\EcommerceOrder;
use App\Models\StorePanel\EcommerceOrderRefund;
use App\Models\StorePanel\Expense;
use App\Models\StorePanel\Product;
use App\Models\StorePanel\Purchase;
use App\Models\StorePanel\PurchaseReturn;
use App\Models\StorePanel\RestaurantOrder;
use App\Models\StorePanel\SalaryPayment;
use App\Models\StorePanel\Sale;
use App\Models\StorePanel\SaleReturn;
use App\Models\StorePanel\StaffAdvance;
use App\Models\StorePanel\StockAdjustment;
use App\Models\StorePanel\StoreJournal;
use App\Models\StorePanel\StoreJournalEntry;
use App\Models\StorePanel\SupplierPayment;
use App\StorePanel\Helpers\storeConfigHelper;
use App\StorePanel\Services\StoreDocumentNumberService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class AccountingJournalService
{
    public function __construct(private readonly ChartOfAccountsService $coa)
    {
    }

    public function post(array $header, array $lines): ?StoreJournal
    {
        $storeId = (int) ($header['store_id'] ?? storeConfigHelper::storeId());
        if (! $storeId) {
            return null;
        }

        $lines = collect($lines)
            ->map(function (array $line): array {
                $line['debit'] = round(max(0, (float) ($line['debit'] ?? 0)), 2);
                $line['credit'] = round(max(0, (float) ($line['credit'] ?? 0)), 2);
                return $line;
            })
            ->filter(fn (array $line) => $line['debit'] > 0 || $line['credit'] > 0)
            ->values()
            ->all();

        if (count($lines) < 2) {
            return null;
        }

        $totalDebit = round(array_sum(array_column($lines, 'debit')), 2);
        $totalCredit = round(array_sum(array_column($lines, 'credit')), 2);
        if (abs($totalDebit - $totalCredit) > 0.01) {
            throw new RuntimeException("Unbalanced journal: debit {$totalDebit}, credit {$totalCredit}");
        }

        return DB::transaction(function () use ($storeId, $header, $lines, $totalDebit, $totalCredit): StoreJournal {
            $this->coa->ensureDefaults($storeId);

            $sourceType = (string) ($header['source_type'] ?? 'manual');
            $sourceId = isset($header['source_id']) ? (int) $header['source_id'] : null;
            $sourceEvent = (string) ($header['source_event'] ?? 'posted');

            $query = StoreJournal::withoutStore()->where('store_id', $storeId)
                ->where('source_type', $sourceType)
                ->where('source_event', $sourceEvent);
            $sourceId === null ? $query->whereNull('source_id') : $query->where('source_id', $sourceId);
            $journal = $query->lockForUpdate()->first();

            $oldAccountIds = [];
            if ($journal) {
                $oldAccountIds = StoreJournalEntry::withoutStore()
                    ->where('store_id', $storeId)
                    ->where('journal_id', $journal->id)
                    ->pluck('account_id')->all();
                StoreJournalEntry::withoutStore()->where('store_id', $storeId)->where('journal_id', $journal->id)->delete();
            } else {
                $journal = new StoreJournal();
                $journal->store_id = $storeId;
                $journal->journal_no = $header['journal_no'] ?? $this->nextNumber($storeId, $header['journal_type'] ?? 'system');
            }

            $journal->fill([
                'journal_date' => Carbon::parse($header['journal_date'] ?? now())->toDateString(),
                'journal_type' => $header['journal_type'] ?? 'system',
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'source_event' => $sourceEvent,
                'source_no' => $header['source_no'] ?? null,
                'status' => $header['status'] ?? 'posted',
                'description' => Str::limit((string) ($header['description'] ?? ''), 255, ''),
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
                'created_by' => $header['created_by'] ?? auth('vendor')->id() ?? auth()->id(),
                'created_by_type' => $header['created_by_type'] ?? 'store',
                'metadata' => $header['metadata'] ?? null,
            ]);
            $journal->save();

            $newAccountIds = [];
            foreach ($lines as $line) {
                $accountId = (int) ($line['account_id'] ?? 0);
                $account = Account::withoutStore()
                    ->where('store_id', $storeId)
                    ->whereKey($accountId)
                    ->where('allow_posting', 1)
                    ->first();
                if (! $account) {
                    throw new RuntimeException("Invalid posting account: {$accountId}");
                }
                $newAccountIds[] = $accountId;
                StoreJournalEntry::withoutStore()->create([
                    'store_id' => $storeId,
                    'journal_id' => $journal->id,
                    'account_id' => $accountId,
                    'debit' => $line['debit'],
                    'credit' => $line['credit'],
                    'narration' => Str::limit((string) ($line['narration'] ?? $journal->description), 255, ''),
                    'party_type' => $line['party_type'] ?? null,
                    'party_id' => $line['party_id'] ?? null,
                    'payment_method_id' => $line['payment_method_id'] ?? null,
                ]);
            }

            $this->recomputeBalances($storeId, array_values(array_unique(array_merge($oldAccountIds, $newAccountIds))));
            return $journal->fresh('entries.account');
        });
    }

    public function void(string $sourceType, int $sourceId, string $sourceEvent = 'posted', ?int $storeId = null): void
    {
        $storeId ??= (int) storeConfigHelper::storeId();
        DB::transaction(function () use ($sourceType, $sourceId, $sourceEvent, $storeId): void {
            $journal = StoreJournal::withoutStore()->where('store_id', $storeId)
                ->where('source_type', $sourceType)->where('source_id', $sourceId)
                ->where('source_event', $sourceEvent)->lockForUpdate()->first();
            if (! $journal) {
                return;
            }
            $accountIds = StoreJournalEntry::withoutStore()->where('journal_id', $journal->id)->pluck('account_id')->all();
            StoreJournalEntry::withoutStore()->where('journal_id', $journal->id)->delete();
            $journal->delete();
            $this->recomputeBalances($storeId, $accountIds);
        });
    }


    public function recalculateBalances(?int $storeId = null): void
    {
        $storeId ??= (int) storeConfigHelper::storeId();
        $this->recomputeBalances($storeId, Account::withoutStore()->where('store_id',$storeId)->pluck('id')->all());
    }

    private function nextNumber(int $storeId, string $type): string
    {
        $prefix = match ($type) {
            'receipt' => 'RV', 'payment' => 'PV', 'contra' => 'CV', 'manual' => 'JV', default => 'SV',
        };

        return StoreDocumentNumberService::next(
            $prefix,
            'store_journals',
            'journal_no',
            $storeId,
            now(),
            6
        );
    }

    private function recomputeBalances(int $storeId, array $accountIds): void
    {
        if (! $accountIds) {
            return;
        }
        $accounts = Account::withoutStore()->where('store_id', $storeId)->whereIn('id', $accountIds)->get();
        foreach ($accounts as $account) {
            $totals = StoreJournalEntry::withoutStore()->where('store_id', $storeId)->where('account_id', $account->id)
                ->selectRaw('COALESCE(SUM(debit),0) debit_total, COALESCE(SUM(credit),0) credit_total')->first();
            $opening = (float) $account->journal_opening_balance;
            $balance = $account->normalSide() === 'debit'
                ? $opening + (float) $totals->debit_total - (float) $totals->credit_total
                : $opening + (float) $totals->credit_total - (float) $totals->debit_total;
            $account->forceFill(['current_balance' => round($balance, 2)])->saveQuietly();
        }
    }

    private function account(string $code): Account
    {
        $account = $this->coa->byCode($code);
        if (! $account) {
            throw new RuntimeException("Chart of Accounts code missing: {$code}");
        }
        return $account;
    }

    private function paymentAccount(?int $accountId = null, ?string $method = null): Account
    {
        if ($accountId) {
            $account = Account::query()->whereKey($accountId)->where('allow_posting', 1)->first();
            if ($account) {
                return $account;
            }
        }
        $method = strtolower(trim((string) $method));
        return match (true) {
            str_contains($method, 'bank') => $this->account('BANK-MAIN'),
            str_contains($method, 'card') => $this->account('CARD-CLEARING'),
            str_contains($method, 'mobile'), str_contains($method, 'bkash'), str_contains($method, 'nagad'), str_contains($method, 'rocket') => $this->account('MOBILE-MAIN'),
            str_contains($method, 'online'), str_contains($method, 'gateway') => $this->account('ONLINE-CLEARING'),
            default => $this->account('CASH-PETTY'),
        };
    }

    private function saleRevenueCode(Sale $sale): string
    {
        $source = strtolower((string) $sale->source);
        if (str_contains($source, 'pharmacy')) return 'SALES-PHARMACY';
        if (str_contains($source, 'online') || str_contains($source, 'ecommerce')) return 'SALES-ECOMMERCE';
        return 'SALES-GROCERY';
    }

    public function syncSale(Sale $sale): ?StoreJournal
    {
        // A POS record created from an existing online/e-commerce order is an
        // operational mirror only. The e-commerce order remains the authoritative
        // financial document, otherwise revenue, VAT and COGS would be posted twice.
        if ($sale->online_order_id) {
            $this->void('sale', (int) $sale->id);
            return null;
        }

        if (in_array($sale->status, ['cancelled', 'void'], true) || $sale->is_hold) {
            $this->void('sale', $sale->id);
            return null;
        }
        $sale->loadMissing(['items', 'payments']);
        $total = max(0, (float) $sale->total);
        if ($total <= 0) return null;
        $vat = max(0, min($total, (float) $sale->vat));
        $revenue = max(0, $total - $vat);
        $points = max(0, min($total, (float) $sale->point_discount_amount));
        $remaining = $total;
        $lines = [];
        foreach ($sale->payments as $payment) {
            // CustomerPayment creates allocation mirror rows in sale_payments. Those are
            // journaled by syncCustomerPayment(), so exclude them here to avoid double cash/AR.
            if (($payment->source_type ?? null) === 'customer_payment') continue;
            $amount = min($remaining, max(0, (float) $payment->amount));
            if ($amount <= 0) continue;
            $payAcc = $this->paymentAccount($payment->account_id, $payment->paymentMethod?->code ?? $sale->payment_type);
            $lines[] = ['account_id' => $payAcc->id, 'debit' => $amount, 'narration' => 'Sale payment', 'payment_method_id' => $payment->payment_method_id, 'party_type' => 'customer', 'party_id' => $sale->customer_id];
            $remaining -= $amount;
        }
        if ($sale->online_order_id && $remaining > 0 && DB::getSchemaBuilder()->hasTable('orders')) {
            $online = DB::table('orders')->where('id', (int) $sale->online_order_id)
                ->where('store_id', (int) $sale->store_id)->first(['payment_status','order_amount']);
            if ($online && $online->payment_status === 'paid') {
                $amount = min($remaining, max(0, (float) $online->order_amount));
                if ($amount > 0) {
                    $lines[] = ['account_id' => $this->account('ONLINE-CLEARING')->id, 'debit' => $amount, 'narration' => 'Prepaid online order'];
                    $remaining -= $amount;
                }
            }
        }
        if ($points > 0 && $remaining > 0) {
            $amount = min($remaining, $points);
            $lines[] = ['account_id' => $this->account('LOYALTY-EXPENSE')->id, 'debit' => $amount, 'narration' => 'Point redemption'];
            $remaining -= $amount;
        }
        if ($remaining > 0.009) {
            $lines[] = ['account_id' => $this->account('AR-CUSTOMER')->id, 'debit' => $remaining, 'narration' => 'Customer receivable', 'party_type' => 'customer', 'party_id' => $sale->customer_id];
        }
        if ($revenue > 0) $lines[] = ['account_id' => $this->account($this->saleRevenueCode($sale))->id, 'credit' => $revenue, 'narration' => 'Sales revenue'];
        if ($vat > 0) $lines[] = ['account_id' => $this->account('TAX-COLLECTED')->id, 'credit' => $vat, 'narration' => 'Output tax'];
        $cogs = round((float) $sale->items->sum(fn ($i) => (float) $i->buy_total), 2);
        if ($cogs > 0) {
            $lines[] = ['account_id' => $this->account('COGS')->id, 'debit' => $cogs, 'narration' => 'Cost of goods sold'];
            $lines[] = ['account_id' => $this->account('INVENTORY-RESALE')->id, 'credit' => $cogs, 'narration' => 'Inventory issued'];
        }
        return $this->post(['journal_date' => $sale->sale_date ?? $sale->sold_at ?? now(), 'source_type' => 'sale', 'source_id' => $sale->id, 'source_no' => $sale->invoice_no, 'description' => 'Sale '.$sale->invoice_no], $lines);
    }

    public function syncSaleReturn(SaleReturn $return): ?StoreJournal
    {
        if ($return->status !== 'confirmed') { $this->void('sale_return', $return->id); return null; }
        $return->loadMissing(['items', 'payments']);
        $total = max(0, (float) $return->total ?: (float) $return->refund_amount);
        if ($total <= 0) return null;
        $vat = max(0, min($total, (float) $return->vat));
        $net = $total - $vat;
        $lines = [];
        if ($net > 0) $lines[] = ['account_id' => $this->account('SALES-RETURN')->id, 'debit' => $net, 'narration' => 'Sales return'];
        if ($vat > 0) $lines[] = ['account_id' => $this->account('TAX-COLLECTED')->id, 'debit' => $vat, 'narration' => 'Output tax reversal'];
        $remaining = $total;
        foreach ($return->payments as $payment) {
            $amount = min($remaining, max(0, (float) $payment->amount)); if ($amount <= 0) continue;
            $payAcc = $this->paymentAccount($payment->account_id, $payment->method?->code);
            $lines[] = ['account_id' => $payAcc->id, 'credit' => $amount, 'narration' => 'Customer refund', 'party_type' => 'customer', 'party_id' => $return->customer_id, 'payment_method_id' => $payment->payment_method_id];
            $remaining -= $amount;
        }
        if ($remaining > 0.009) $lines[] = ['account_id' => $this->account('AR-CUSTOMER')->id, 'credit' => $remaining, 'narration' => 'Receivable adjusted', 'party_type' => 'customer', 'party_id' => $return->customer_id];
        $cost = round((float) $return->items->sum(fn ($i) => (float) $i->buy_total), 2);
        if ($cost > 0) {
            $lines[] = ['account_id' => $this->account('INVENTORY-RESALE')->id, 'debit' => $cost, 'narration' => 'Returned inventory'];
            $lines[] = ['account_id' => $this->account('COGS')->id, 'credit' => $cost, 'narration' => 'COGS reversal'];
        }
        return $this->post(['journal_date' => $return->return_date ?? now(), 'source_type' => 'sale_return', 'source_id' => $return->id, 'source_no' => $return->return_no, 'description' => 'Sales return '.$return->return_no], $lines);
    }

    public function syncPurchase(Purchase $purchase): ?StoreJournal
    {
        if ($purchase->status !== 'received') { $this->void('purchase', $purchase->id); return null; }
        $total = max(0, (float) $purchase->total); if ($total <= 0) return null;
        $vat = max(0, min($total, (float) $purchase->vat));
        $inventory = $total - $vat;
        $lines = [
            ['account_id' => $this->account('INVENTORY-RESALE')->id, 'debit' => $inventory, 'narration' => 'Inventory purchase'],
            ['account_id' => $this->account('AP-SUPPLIER')->id, 'credit' => $total, 'narration' => 'Supplier payable', 'party_type' => 'supplier', 'party_id' => $purchase->supplier_id],
        ];
        if ($vat > 0) $lines[] = ['account_id' => $this->account('TAX-INPUT')->id, 'debit' => $vat, 'narration' => 'Input tax'];
        return $this->post(['journal_date' => $purchase->purchase_date ?? now(), 'source_type' => 'purchase', 'source_id' => $purchase->id, 'source_no' => $purchase->po_number, 'description' => 'Purchase '.$purchase->po_number], $lines);
    }

    public function syncPurchaseReturn(PurchaseReturn $return): ?StoreJournal
    {
        if ($return->status !== 'returned') {
            $this->void('purchase_return', $return->id);
            return null;
        }

        $subtotal = max(0, (float) $return->subtotal);
        $discount = min($subtotal, max(0, (float) ($return->discount ?? 0)));
        $inventoryCredit = round(max(0, $subtotal - $discount), 2);
        $inputVatReversal = min(
            max(0, (float) ($return->vat ?? 0)),
            max(0, (float) $return->total - $inventoryCredit)
        );
        $total = round($inventoryCredit + $inputVatReversal, 2);
        if ($total <= 0) return null;

        $lines = [
            [
                'account_id' => $this->account('AP-SUPPLIER')->id,
                'debit' => $total,
                'narration' => 'Supplier payable reduced',
                'party_type' => 'supplier',
                'party_id' => $return->supplier_id,
            ],
            [
                'account_id' => $this->account('INVENTORY-RESALE')->id,
                'credit' => $inventoryCredit,
                'narration' => 'Inventory returned at net cost',
            ],
        ];

        if ($inputVatReversal > 0) {
            $lines[] = [
                'account_id' => $this->account('TAX-INPUT')->id,
                'credit' => $inputVatReversal,
                'narration' => 'Reverse supplier input VAT on returned goods',
            ];
        }

        return $this->post([
            'journal_date' => $return->return_date ?? now(),
            'source_type' => 'purchase_return',
            'source_id' => $return->id,
            'source_no' => $return->return_no,
            'description' => 'Purchase return '.$return->return_no,
        ], $lines);
    }

    public function syncExpense(Expense $expense): ?StoreJournal
    {
        if (! $expense->is_active) { $this->void('expense', $expense->id); return null; }
        $amount = max(0, (float) $expense->amount); if ($amount <= 0) return null;
        $pay = $this->paymentAccount($expense->account_id, $expense->payment_method);
        $ledger = $expense->ledger_account_id
            ? Account::query()->whereKey((int) $expense->ledger_account_id)->where('type', 'expense')->where('allow_posting', 1)->first()
            : null;
        $ledger ??= $this->account('EXPENSE-GENERAL');
        return $this->post(['journal_date' => $expense->expense_date ?? $expense->created_at ?? now(), 'journal_type' => 'payment', 'source_type' => 'expense', 'source_id' => $expense->id, 'source_no' => $expense->reference_no, 'description' => $expense->description ?: 'Expense'], [
            ['account_id' => $ledger->id, 'debit' => $amount, 'narration' => $expense->description ?: 'Expense'],
            ['account_id' => $pay->id, 'credit' => $amount, 'narration' => 'Expense payment'],
        ]);
    }

    public function syncSupplierPayment(SupplierPayment $payment): ?StoreJournal
    {
        $amount = max(0, (float) $payment->amount); if ($amount <= 0) return null;
        $advance = min($amount, max(0, (float) ($payment->advance_amount ?? 0)));
        $applied = max(0, $amount - $advance);
        $pay = $this->paymentAccount($payment->account_id, $payment->paymentMethod?->code);
        $lines = [];
        if ($applied > 0) $lines[] = ['account_id' => $this->account('AP-SUPPLIER')->id, 'debit' => $applied, 'narration' => 'Supplier payable settled', 'party_type' => 'supplier', 'party_id' => $payment->supplier_id];
        if ($advance > 0) $lines[] = ['account_id' => $this->account('SUPPLIER-ADVANCE')->id, 'debit' => $advance, 'narration' => 'Supplier advance / deposit', 'party_type' => 'supplier', 'party_id' => $payment->supplier_id];
        $lines[] = ['account_id' => $pay->id, 'credit' => $amount, 'narration' => 'Supplier payment', 'payment_method_id' => $payment->payment_method_id];
        return $this->post(['journal_date' => $payment->payment_date ?? now(), 'journal_type' => 'payment', 'source_type' => 'supplier_payment', 'source_id' => $payment->id, 'source_no' => $payment->payment_no, 'description' => 'Supplier payment '.$payment->payment_no], $lines);
    }

    public function syncCustomerPayment(CustomerPayment $payment): ?StoreJournal
    {
        $amount = max(0, (float) $payment->amount); $discount = max(0, (float) $payment->discount); if ($amount + $discount <= 0) return null;
        $advance = min($amount, max(0, (float) ($payment->advance_amount ?? 0)));
        $appliedCash = max(0, $amount - $advance);
        $lines = [];
        if ($amount > 0) {
            $pay = $this->paymentAccount($payment->account_id, $payment->paymentMethod?->code);
            $lines[] = ['account_id' => $pay->id, 'debit' => $amount, 'narration' => 'Customer collection', 'payment_method_id' => $payment->payment_method_id];
        }
        if ($discount > 0) $lines[] = ['account_id' => $this->account('EXPENSE-GENERAL')->id, 'debit' => $discount, 'narration' => 'Customer settlement discount'];
        if ($appliedCash + $discount > 0) $lines[] = ['account_id' => $this->account('AR-CUSTOMER')->id, 'credit' => $appliedCash + $discount, 'narration' => 'Customer receivable settled', 'party_type' => 'customer', 'party_id' => $payment->customer_id];
        if ($advance > 0) $lines[] = ['account_id' => $this->account('CUSTOMER-ADVANCE')->id, 'credit' => $advance, 'narration' => 'Customer advance / deposit', 'party_type' => 'customer', 'party_id' => $payment->customer_id];
        return $this->post(['journal_date' => $payment->payment_date ?? now(), 'journal_type' => 'receipt', 'source_type' => 'customer_payment', 'source_id' => $payment->id, 'source_no' => $payment->payment_no, 'description' => 'Customer payment '.$payment->payment_no], $lines);
    }

    public function syncCourierShipment(CourierShipment $shipment): ?StoreJournal
    {
        if (in_array($shipment->status, ['cancelled', 'returned'], true)) { $this->void('courier_shipment', $shipment->id); return null; }
        $charge = max(0, (float) $shipment->total_charge); if ($charge <= 0) return null;
        // Shipment establishes the receivable/revenue. Collections are journaled by
        // CourierPayment, including the payment created at booking time.
        $pointDiscount = min($charge, max(0, (float) $shipment->point_discount_amount));
        $receivable = max(0, $charge - $pointDiscount); $lines = [];
        if ($receivable > 0) $lines[] = ['account_id' => $this->account('COURIER-RECEIVABLE')->id, 'debit' => $receivable, 'narration' => 'Courier receivable', 'party_type' => 'sender', 'party_id' => $shipment->sender_user_id];
        if ($pointDiscount > 0) $lines[] = ['account_id' => $this->account('LOYALTY-EXPENSE')->id, 'debit' => $pointDiscount, 'narration' => 'Courier point redemption'];
        $lines[] = ['account_id' => $this->account('COURIER-REVENUE')->id, 'credit' => $charge, 'narration' => 'Courier service revenue'];
        return $this->post(['journal_date' => $shipment->booking_date ?? now(), 'source_type' => 'courier_shipment', 'source_id' => $shipment->id, 'source_no' => $shipment->tracking_no, 'description' => 'Courier shipment '.$shipment->tracking_no], $lines);
    }

    public function syncCourierPayment(CourierPayment $payment): ?StoreJournal
    {
        $amount = max(0, (float) $payment->amount); $discount = max(0, (float) $payment->discount); if ($amount + $discount <= 0) return null;
        $lines = [];
        if ($amount > 0) $lines[] = ['account_id' => $this->paymentAccount($payment->account_id, $payment->payment_method)->id, 'debit' => $amount, 'narration' => 'Courier payment collection'];
        if ($discount > 0) $lines[] = ['account_id' => $this->account('COURIER-EXPENSE')->id, 'debit' => $discount, 'narration' => 'Courier discount'];
        $lines[] = ['account_id' => $this->account('COURIER-RECEIVABLE')->id, 'credit' => $amount + $discount, 'narration' => 'Courier receivable settled', 'party_type' => 'sender', 'party_id' => $payment->sender_id];
        return $this->post(['journal_date' => $payment->payment_date ?? now(), 'journal_type' => 'receipt', 'source_type' => 'courier_payment', 'source_id' => $payment->id, 'source_no' => $payment->payment_no, 'description' => 'Courier payment '.$payment->payment_no], $lines);
    }


    private function ecommerceRevenueCode(EcommerceOrder $order): string
    {
        $moduleType = strtolower((string) DB::table('stores as s')
            ->leftJoin('modules as m', 'm.id', '=', 's.module_id')
            ->where('s.id', (int) $order->store_id)
            ->value('m.module_type'));

        return self::ecommerceRevenueCodeForModuleType($moduleType);
    }

    /**
     * Module-to-revenue mapping uses existing chart-of-account codes only.
     * New module types deliberately fall back to the E-commerce revenue account
     * until Finance configures a dedicated existing account code.
     */
    public static function ecommerceRevenueCodeForModuleType(string $moduleType): string
    {
        $moduleType = strtolower(trim($moduleType));

        if (in_array($moduleType, ['pharmacy'], true)) {
            return 'SALES-PHARMACY';
        }
        if (in_array($moduleType, ['food', 'restaurant'], true)) {
            return 'SALES-RESTAURANT';
        }
        if (in_array($moduleType, ['grocery', 'fish_seafood', 'meat', 'vegetables_fruits'], true)) {
            return 'SALES-GROCERY';
        }

        return 'SALES-ECOMMERCE';
    }

    public function syncEcommerceOrder(EcommerceOrder $order): ?StoreJournal
    {
        if (in_array($order->order_status, ['canceled', 'cancelled', 'returned', 'refunded'], true) || $order->payment_status === 'refunded') { $this->void('ecommerce_order', $order->id); return null; }
        if (! in_array($order->order_status, ['pending', 'confirmed', 'processing', 'packed', 'handover', 'shipped', 'picked_up', 'failed', 'delivered'], true)) return null;
        $order->loadMissing('payments');
        $total = max(0, (float) $order->total); if ($total <= 0) return null;
        $vat = max(0, min($total, (float) $order->vat)); $revenue = $total - $vat; $remaining = $total; $lines = [];
        foreach ($order->payments as $payment) {
            if ((string) $payment->payment_status !== 'paid') continue;
            $netAmount = max(0, (float) $payment->amount - (float) ($payment->refunded_amount ?? 0));
            $amount = min($remaining, $netAmount); if ($amount <= 0) continue;
            $lines[] = ['account_id' => $this->paymentAccount($payment->account_id ?? null, $payment->payment_method)->id, 'debit' => $amount, 'narration' => 'E-commerce payment'];
            $remaining -= $amount;
        }

        // Legacy website gateway orders can be marked paid/partially paid without
        // child order_payments rows. Reconstruct that tender from the order snapshot
        // so a paid legacy order is not posted entirely to Accounts Receivable.
        if ($order->payments->where('payment_status', 'paid')->isEmpty() && $remaining > 0.009) {
            $pointSnapshot = max(0, (float) ($order->point_discount_amount ?? 0));
            $legacyPaid = (string) $order->payment_status === 'paid'
                ? max(0, $total - $pointSnapshot)
                : max(0, (float) ($order->partially_paid_amount ?? 0) - $pointSnapshot);
            $legacyCash = min($remaining, $legacyPaid);
            if ($legacyCash > 0.009) {
                $lines[] = ['account_id' => $this->paymentAccount(null, $order->payment_method)->id, 'debit' => $legacyCash, 'narration' => 'Legacy e-commerce payment'];
                $remaining -= $legacyCash;
            }
        }

        $pointDiscount = min($remaining, max(0, (float) ($order->point_discount_amount ?? 0)));
        if ($pointDiscount > 0) {
            $lines[] = ['account_id' => $this->account('LOYALTY-EXPENSE')->id, 'debit' => $pointDiscount, 'narration' => 'E-commerce point redemption'];
            $remaining -= $pointDiscount;
        }
        if ($remaining > 0.009) $lines[] = ['account_id' => $this->account('AR-CUSTOMER')->id, 'debit' => $remaining, 'narration' => 'E-commerce receivable', 'party_type' => 'customer', 'party_id' => $order->customer_id];
        if ($revenue > 0) $lines[] = ['account_id' => $this->account($this->ecommerceRevenueCode($order))->id, 'credit' => $revenue, 'narration' => 'Online Store sales'];
        if ($vat > 0) $lines[] = ['account_id' => $this->account('TAX-COLLECTED')->id, 'credit' => $vat, 'narration' => 'Output tax'];
        $order->loadMissing('items');
        $productCosts = Product::query()->whereIn('id', $order->items->pluck('product_id')->filter())->get()->keyBy('id');
        $cogs = round((float) $order->items->sum(function ($i) use ($productCosts) {
            $snap = (float) ($i->buy_total ?? 0);
            if ($snap > 0) return $snap;
            $unitCost = (float) ($i->buy_price ?? 0);
            if ($unitCost <= 0) $unitCost = (float) ($productCosts->get($i->product_id)?->buy_price ?? $productCosts->get($i->product_id)?->cost_price ?? 0);
            return $unitCost * (float) $i->qty;
        }), 2);
        if ($cogs > 0) {
            $lines[] = ['account_id' => $this->account('COGS')->id, 'debit' => $cogs, 'narration' => 'E-commerce COGS'];
            $lines[] = ['account_id' => $this->account('INVENTORY-RESALE')->id, 'credit' => $cogs, 'narration' => 'E-commerce inventory issued'];
        }
        return $this->post(['journal_date' => $order->order_date ?? now(), 'source_type' => 'ecommerce_order', 'source_id' => $order->id, 'source_no' => $order->order_no, 'description' => 'E-commerce order '.$order->order_no], $lines);
    }

    public function syncEcommerceRefund(EcommerceOrderRefund $refund): ?StoreJournal
    {
        $refund->loadMissing('order.payments');
        $order = $refund->order;
        $amount = max(0, (float) $refund->amount);
        if (! $order || $amount <= 0.009) {
            $this->void('ecommerce_refund_transfer', (int) $refund->id, 'posted', (int) $refund->store_id);
            return null;
        }

        $refundAccount = $this->paymentAccount($refund->account_id, $refund->payment_method);
        $remaining = $amount;
        $lines = [];
        $paidRows = $order->payments->where('payment_status', 'paid');

        foreach ($paidRows as $payment) {
            if ($remaining <= 0.009) break;
            $source = $this->paymentAccount($payment->account_id ?? null, $payment->payment_method);
            $available = max(0, (float) $payment->amount);
            $part = min($remaining, $available);
            if ($part <= 0.009) continue;
            if ((int) $source->id !== (int) $refundAccount->id) {
                $lines[] = ['account_id' => $source->id, 'debit' => $part, 'narration' => 'Original E-commerce tender retained'];
                $lines[] = ['account_id' => $refundAccount->id, 'credit' => $part, 'narration' => 'E-commerce refund paid'];
            }
            $remaining -= $part;
        }

        if ($remaining > 0.009) {
            $source = $this->paymentAccount(null, $order->payment_method);
            if ((int) $source->id !== (int) $refundAccount->id) {
                $lines[] = ['account_id' => $source->id, 'debit' => $remaining, 'narration' => 'Legacy E-commerce tender retained'];
                $lines[] = ['account_id' => $refundAccount->id, 'credit' => $remaining, 'narration' => 'E-commerce refund paid'];
            }
            $remaining = 0;
        }

        if ($lines === []) {
            $this->void('ecommerce_refund_transfer', (int) $refund->id, 'posted', (int) $refund->store_id);
            return null;
        }

        return $this->post([
            'store_id' => (int) $refund->store_id,
            'journal_date' => $refund->created_at ?? now(),
            'journal_type' => 'transfer',
            'source_type' => 'ecommerce_refund_transfer',
            'source_id' => (int) $refund->id,
            'source_no' => $refund->reference ?: ('EC-REF-' . $refund->id),
            'description' => 'E-commerce refund account settlement for ' . $order->order_no,
        ], $lines);
    }

    public function syncRestaurantOrder(RestaurantOrder $order, ?int $accountId = null): ?StoreJournal
    {
        if ($order->status === 'cancelled') { $this->void('restaurant_order', $order->id); return null; }
        if ($order->status !== 'paid') return null;
        $order->loadMissing('items.product');
        $total = max(0, (float) $order->total); if ($total <= 0) return null;
        $vat = max(0, min($total, (float) $order->vat)); $revenue = $total - $vat;
        $points = min($total, max(0, (float) $order->point_discount_amount));
        $paidTotal = min($total, max(0, (float) $order->paid_amount));
        $cashTarget = max(0, $paidTotal - $points); $lines = []; $cashPosted = 0.0;

        // Restaurant POS supports multiple partial payments. Rebuild the tender
        // split from its cash ledger rows so a final paid order is not assigned
        // entirely to the last selected account.
        $paymentRows = AccountTransaction::withoutStore()
            ->where('store_id', (int) $order->store_id)
            ->where('reference_table', 'restaurant_orders')
            ->where('reference_id', (int) $order->id)
            ->where('type', 'sale')->where('dc', 'credit')
            ->selectRaw('account_id, SUM(amount) amount')->groupBy('account_id')->get();
        foreach ($paymentRows as $row) {
            if ($cashPosted >= $cashTarget - 0.009) break;
            $amount = min($cashTarget - $cashPosted, max(0, (float) $row->amount));
            if ($amount <= 0) continue;
            $pay = $this->paymentAccount((int) $row->account_id, $order->payment_method);
            $lines[] = ['account_id' => $pay->id, 'debit' => $amount, 'narration' => 'Restaurant payment'];
            $cashPosted += $amount;
        }
        if ($cashPosted < $cashTarget - 0.009) {
            $fallback = $cashTarget - $cashPosted;
            $lines[] = ['account_id' => $this->paymentAccount($accountId ?: ($order->payment_account_id ?? null), $order->payment_method)->id, 'debit' => $fallback, 'narration' => 'Restaurant payment'];
            $cashPosted += $fallback;
        }
        if ($points > 0) $lines[] = ['account_id' => $this->account('LOYALTY-EXPENSE')->id, 'debit' => $points, 'narration' => 'Restaurant point redemption'];
        $due = max(0, $total - $cashPosted - $points);
        if ($due > 0) $lines[] = ['account_id' => $this->account('AR-CUSTOMER')->id, 'debit' => $due, 'narration' => 'Restaurant receivable', 'party_type' => 'customer', 'party_id' => $order->customer_id];
        if ($revenue > 0) $lines[] = ['account_id' => $this->account('SALES-RESTAURANT')->id, 'credit' => $revenue, 'narration' => 'Restaurant sales'];
        if ($vat > 0) $lines[] = ['account_id' => $this->account('TAX-COLLECTED')->id, 'credit' => $vat, 'narration' => 'Output tax'];
        $cogs = round((float) $order->items->sum(function ($i) {
            $snap = (float) ($i->buy_total ?? 0);
            if ($snap > 0) return $snap;
            $unitCost = (float) ($i->buy_price ?? 0);
            if ($unitCost <= 0) $unitCost = (float) ($i->product?->buy_price ?? $i->product?->cost_price ?? 0);
            return $unitCost * (float) $i->qty;
        }), 2);
        if ($cogs > 0) {
            $lines[] = ['account_id' => $this->account('COGS')->id, 'debit' => $cogs, 'narration' => 'Restaurant COGS'];
            $lines[] = ['account_id' => $this->account('INVENTORY-RESALE')->id, 'credit' => $cogs, 'narration' => 'Restaurant inventory issued'];
        }
        return $this->post(['journal_date' => $order->paid_at ?? $order->created_at ?? now(), 'source_type' => 'restaurant_order', 'source_id' => $order->id, 'source_no' => $order->order_no, 'description' => 'Restaurant order '.$order->order_no], $lines);
    }

    public function syncSalaryPayment(SalaryPayment $payment): ?StoreJournal
    {
        $amount = max(0, (float) $payment->total_amount); if ($amount <= 0) return null;
        return $this->post(['journal_date' => $payment->payment_date ?? now(), 'journal_type' => 'payment', 'source_type' => 'salary_payment', 'source_id' => $payment->id, 'source_no' => $payment->payment_no, 'description' => 'Salary payment '.$payment->payment_no], [
            ['account_id' => $this->account('SALARY-EXPENSE')->id, 'debit' => $amount, 'narration' => 'Salary expense'],
            ['account_id' => $this->paymentAccount($payment->account_id)->id, 'credit' => $amount, 'narration' => 'Salary paid'],
        ]);
    }

    public function syncStaffAdvance(StaffAdvance $advance): ?StoreJournal
    {
        $amount = max(0, (float) $advance->amount); if ($amount <= 0) return null;
        return $this->post(['journal_date' => $advance->advance_date ?? now(), 'journal_type' => 'payment', 'source_type' => 'staff_advance', 'source_id' => $advance->id, 'description' => 'Staff advance'], [
            ['account_id' => $this->account('STAFF-ADVANCE')->id, 'debit' => $amount, 'narration' => 'Staff advance receivable', 'party_type' => 'staff', 'party_id' => $advance->staff_id],
            ['account_id' => $this->paymentAccount($advance->account_id)->id, 'credit' => $amount, 'narration' => 'Staff advance paid'],
        ]);
    }


    public function syncStockAdjustment(StockAdjustment $adjustment): ?StoreJournal
    {
        $adjustment->loadMissing('items');
        $in = round((float) $adjustment->items->where('direction','in')->sum('line_total'), 2);
        $out = round((float) $adjustment->items->where('direction','out')->sum('line_total'), 2);
        $lines = [];
        if ($in > 0) {
            $lines[] = ['account_id'=>$this->account('INVENTORY-RESALE')->id,'debit'=>$in,'narration'=>'Stock adjustment in'];
            $lines[] = ['account_id'=>$this->account('STOCK-ADJUSTMENT')->id,'credit'=>$in,'narration'=>'Stock gain adjustment'];
        }
        if ($out > 0) {
            $lines[] = ['account_id'=>$this->account('STOCK-ADJUSTMENT')->id,'debit'=>$out,'narration'=>'Stock loss adjustment'];
            $lines[] = ['account_id'=>$this->account('INVENTORY-RESALE')->id,'credit'=>$out,'narration'=>'Stock adjustment out'];
        }
        if (!$lines) return null;
        return $this->post(['journal_date'=>$adjustment->adjustment_date??now(),'source_type'=>'stock_adjustment','source_id'=>$adjustment->id,'source_no'=>$adjustment->adjustment_no,'description'=>'Stock adjustment '.$adjustment->adjustment_no],$lines);
    }


    public function syncAccountCashTransaction(AccountTransaction $tx): ?StoreJournal
    {
        if (!in_array($tx->type, ['cash_deposit','cash_deposit_source','cash_withdraw','cash_withdraw_destination','transfer'], true)) return null;
        if (in_array($tx->type, ['cash_withdraw','cash_withdraw_destination'], true)) {
            $source = $tx->type === 'cash_withdraw' ? $tx : AccountTransaction::query()->where('group_uuid',$tx->group_uuid)->where('type','cash_withdraw')->first();
            if (!$source) return null;
            $sourceAccount = Account::query()->find($source->account_id); if (!$sourceAccount) return null;
            $destinationTx = $source->group_uuid ? AccountTransaction::query()->where('group_uuid',$source->group_uuid)->where('type','cash_withdraw_destination')->first() : null;
            $destinationAccount = $destinationTx ? Account::query()->find($destinationTx->account_id) : null;
            return $this->postAccountCash('cash_withdraw', (int)$source->id, $source->tx_date?->toDateString() ?? now()->toDateString(), $sourceAccount, (float)$source->amount, 'out', $destinationAccount, $source->reference_no);
        }
        if (in_array($tx->type, ['cash_deposit','cash_deposit_source'], true)) {
            $target = $tx->type === 'cash_deposit' ? $tx : AccountTransaction::query()->where('group_uuid',$tx->group_uuid)->where('type','cash_deposit')->first();
            if (!$target) return null;
            $targetAccount = Account::query()->find($target->account_id); if (!$targetAccount) return null;
            $sourceTx = $target->group_uuid ? AccountTransaction::query()->where('group_uuid',$target->group_uuid)->where('type','cash_deposit_source')->first() : null;
            $sourceAccount = $sourceTx ? Account::query()->find($sourceTx->account_id) : null;
            return $this->postAccountCash('cash_deposit', (int)$target->id, $target->tx_date?->toDateString() ?? now()->toDateString(), $targetAccount, (float)$target->amount, 'in', $sourceAccount, $target->reference_no);
        }
        $debit = AccountTransaction::query()->where('group_uuid',$tx->group_uuid)->where('type','transfer')->where('dc','debit')->first();
        $credit = AccountTransaction::query()->where('group_uuid',$tx->group_uuid)->where('type','transfer')->where('dc','credit')->first();
        if (!$debit || !$credit) return null;
        $from = Account::query()->find($debit->account_id); $to = Account::query()->find($credit->account_id); if (!$from || !$to) return null;
        return $this->post([
            'journal_date'=>$debit->tx_date??now(),'journal_type'=>'contra','source_type'=>'cash_transfer','source_id'=>$debit->id,'source_no'=>$debit->reference_no,'description'=>'Account transfer'
        ], [
            ['account_id'=>$to->id,'debit'=>(float)$debit->amount,'narration'=>'Transfer from '.$from->name],
            ['account_id'=>$from->id,'credit'=>(float)$debit->amount,'narration'=>'Transfer to '.$to->name],
        ]);
    }

    public function postAccountCash(string $sourceType, int $sourceId, string $date, Account $account, float $amount, string $direction, ?Account $counterAccount = null, ?string $reference = null): ?StoreJournal
    {
        $amount = round(max(0, $amount), 2); if ($amount <= 0) return null;
        $equity = $this->account('OWNERS-EQUITY');
        if ($direction === 'in') {
            $lines = [['account_id' => $account->id, 'debit' => $amount, 'narration' => 'Cash/bank inflow'], ['account_id' => ($counterAccount?->id ?? $equity->id), 'credit' => $amount, 'narration' => 'Funding/counter account']];
        } else {
            $lines = [['account_id' => ($counterAccount?->id ?? $equity->id), 'debit' => $amount, 'narration' => 'Withdrawal/counter account'], ['account_id' => $account->id, 'credit' => $amount, 'narration' => 'Cash/bank outflow']];
        }
        return $this->post(['journal_date' => $date, 'journal_type' => 'contra', 'source_type' => $sourceType, 'source_id' => $sourceId, 'source_no' => $reference, 'description' => ucfirst(str_replace('_', ' ', $sourceType))], $lines);
    }

    public function postManual(string $date, string $description, array $lines, string $type = 'manual', ?string $reference = null): ?StoreJournal
    {
        return $this->post(['journal_date' => $date, 'journal_type' => $type, 'source_type' => 'manual', 'source_id' => null, 'source_event' => 'manual-'.Str::uuid(), 'source_no' => $reference, 'description' => $description], $lines);
    }
}
