<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $required = ['suppliers', 'store_purchases', 'supplier_payments', 'supplier_payment_allocations'];
        foreach ($required as $table) {
            if (! Schema::hasTable($table)) {
                return;
            }
        }

        $suppliers = DB::table('suppliers')->orderBy('id')->get(['id', 'store_id', 'opening_balance']);
        foreach ($suppliers as $supplier) {
            $openingAllocated = (float) DB::table('supplier_payment_allocations')
                ->where('supplier_id', $supplier->id)
                ->where('kind', 'opening')
                ->sum('amount');
            $openingLeft = max(0, (float) ($supplier->opening_balance ?? 0) - $openingAllocated);

            $purchaseLeft = [];
            $purchases = DB::table('store_purchases')
                ->where('store_id', $supplier->store_id)
                ->where('supplier_id', $supplier->id)
                ->where('status', '<>', 'cancelled')
                ->orderBy('purchase_date')
                ->orderBy('id')
                ->get(['id', 'total']);

            foreach ($purchases as $purchase) {
                $allocated = (float) DB::table('supplier_payment_allocations')
                    ->where('supplier_id', $supplier->id)
                    ->where('kind', 'purchase')
                    ->where('purchase_id', $purchase->id)
                    ->sum('amount');
                $purchaseLeft[(int) $purchase->id] = max(0, (float) $purchase->total - $allocated);
            }

            $payments = DB::table('supplier_payments')
                ->where('store_id', $supplier->store_id)
                ->where('supplier_id', $supplier->id)
                ->orderBy('payment_date')
                ->orderBy('id')
                ->get();

            foreach ($payments as $payment) {
                $allocated = (float) DB::table('supplier_payment_allocations')
                    ->where('supplier_payment_id', $payment->id)
                    ->sum('amount');
                $remaining = max(0, (float) $payment->amount - $allocated);

                if ($remaining > 0 && $openingLeft > 0) {
                    $amount = min($remaining, $openingLeft);
                    $this->insertAllocation($payment, $supplier->id, 'opening', null, $amount);
                    $openingLeft -= $amount;
                    $remaining -= $amount;
                }

                foreach ($purchaseLeft as $purchaseId => &$left) {
                    if ($remaining <= 0) {
                        break;
                    }
                    if ($left <= 0) {
                        continue;
                    }
                    $amount = min($remaining, $left);
                    $this->insertAllocation($payment, $supplier->id, 'purchase', $purchaseId, $amount);
                    $left -= $amount;
                    $remaining -= $amount;
                }
                unset($left);

                DB::table('supplier_payments')->where('id', $payment->id)->update([
                    'advance_amount' => round($remaining, 2),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    private function insertAllocation(object $payment, int $supplierId, string $kind, ?int $purchaseId, float $amount): void
    {
        DB::table('supplier_payment_allocations')->insert([
            'supplier_payment_id' => $payment->id,
            'supplier_id' => $supplierId,
            'kind' => $kind,
            'purchase_id' => $purchaseId,
            'amount' => round($amount, 2),
            'alloc_date' => $payment->payment_date,
            'note' => 'Idempotent legacy FIFO reconciliation',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        // Financial allocations are retained on rollback.
    }
};
