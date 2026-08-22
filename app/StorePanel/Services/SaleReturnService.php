<?php

namespace App\StorePanel\Services;

use App\StorePanel\Helpers\storeConfigHelper;
use App\Models\StorePanel\Product;
use App\Models\StorePanel\Sale;
use App\Models\StorePanel\SaleItem;
use App\Models\StorePanel\SaleReturn;
use App\Models\StorePanel\SaleReturnItem;
use App\Models\StorePanel\SaleReturnPayment;
use App\Models\StorePanel\StockMovement;
use App\Models\StorePanel\RegisterCashTransaction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SaleReturnService
{
    public function process(array $data, ?int $userId = null): array
    {
        return DB::transaction(function () use ($data, $userId) {

            $mode  = $data['mode'] ?? 'refund';
            $saleId = $data['sale_id'] ?? null;

            // -----------------------------
            // 1) Validate invoice limits (if sale_id present)
            // -----------------------------
            if ($saleId) {
                $this->validateInvoiceReturnQty($saleId, $data['return_items'] ?? []);
            }

            // -----------------------------
            // 2) Prepare return totals + cost
            // -----------------------------
            [$returnSubtotal, $preparedReturnItems] = $this->prepareReturnItems($data['return_items'] ?? []);

            $discount = (float)($data['discount'] ?? 0);
            $vat      = (float)($data['vat'] ?? 0);
            $returnTotal = max(0, round($returnSubtotal - $discount + $vat, 2));
            $currencySymbol = storeConfigHelper::currencySymbol();

            // -----------------------------
            // 3) Exchange sale (optional)
            // -----------------------------
            $exchangeSale  = null;
            $exchangeTotal = 0;

            if ($mode === 'exchange') {
                $exItems = $data['exchange_items'] ?? [];
                if (empty($exItems)) {
                    return ['ok' => false, 'message' => 'Exchange mode requires exchange items.'];
                }

                [$exchangeTotal, $exchangeSale] = $this->createExchangeSale(
                    saleId: $saleId,
                    customerId: $data['customer_id'] ?? null,
                    exItems: $exItems,
                    userId: $userId
                );
            }

            // Difference (exchange - return)
            // diff > 0  => customer must PAY extra
            // diff < 0  => refund to customer
            $diff = round($exchangeTotal - $returnTotal, 2);

            // -----------------------------
            // 4) Settlement calculation
            // -----------------------------
            $refundAmount = 0;
            $adjustAmount = 0;

            if ($mode === 'adjustment') {
                $adjustAmount = $returnTotal;
            } else {
                if ($diff < 0) $refundAmount = abs($diff);
                if ($diff > 0) $refundAmount = 0;
            }

            // validate payments vs expected
            $payments = $data['refund_payments'] ?? [];
            $sumPay = collect($payments)
                ->map(fn ($p) => round((float)($p['amount'] ?? 0), 2))
                ->sum();

            if ($mode === 'refund') {
                $expected = $returnTotal;
                if ($sumPay > 0 && abs($sumPay - $expected) > 0.01) {
                    return ['ok' => false, 'message' => "Refund payments must equal Return Total ({$currencySymbol}{$expected})."];
                }
                $refundAmount = $expected;
            }

            if ($mode === 'exchange') {
                $expected = abs($diff);
                if ($expected > 0 && abs($sumPay - $expected) > 0.01) {
                    return ['ok' => false, 'message' => "Settlement payments must equal Difference ({$currencySymbol}{$expected})."];
                }
                $refundAmount = ($diff < 0) ? $expected : 0;
            }

            if ($mode === 'adjustment' && $sumPay > 0) {
                return ['ok' => false, 'message' => "Adjustment mode: no cash/bank payments allowed."];
            }

            // -----------------------------
            // 5) Create sale_return
            // -----------------------------
            $now = now();

            $sr = SaleReturn::create([
                'return_no'   => SaleInvoiceService::nextReturn(storeConfigHelper::storeId()),
                'return_date' => Carbon::parse($now)->toDateString(),
                'return_time' => Carbon::parse($now)->format('H:i:s'),
                'returned_at' => $now,

                'sale_id' => $saleId,
                'customer_id' => $data['customer_id'] ?? null,

                // NOTE: sale_returns table এ pos_register_id থাকলে রাখবেন, না থাকলে remove করবেন
                'pos_register_id' => $data['pos_register_id'] ?? null,

                'pos_register_session_id' => $data['pos_register_session_id'] ?? null,
                'user_id' => $userId,

                'mode' => $mode,

                'subtotal' => round($returnSubtotal, 2),
                'discount' => round($discount, 2),
                'vat'      => round($vat, 2),
                'total'    => round($returnTotal, 2),

                'refund_amount'     => round($refundAmount, 2),
                'adjustment_amount' => round($adjustAmount, 2),

                'exchange_sale_total' => round($exchangeTotal, 2),
                'exchange_sale_id'    => $exchangeSale?->id,

                'reason' => $data['reason'] ?? null,
                'note'   => $data['note'] ?? null,

                'status' => 'confirmed',
            ]);

            // -----------------------------
            // 6) Create return items + stock IN
            // -----------------------------
            foreach ($preparedReturnItems as $it) {
                $it['sale_return_id'] = $sr->id;
                SaleReturnItem::create($it);
            }

            $this->applyStockInForReturn($sr->id);

            // -----------------------------
            // 7) Save payments + register cash transaction
            // -----------------------------
            if ($mode === 'refund' || $mode === 'exchange') {

                foreach ($payments as $p) {
                    SaleReturnPayment::create([
                        'sale_return_id' => $sr->id,
                        'payment_method_id' => $p['payment_method_id'],
                        'amount' => round((float)$p['amount'], 2),
                        'reference' => $p['reference'] ?? null,
                        'account_id' => $p['account_id'] ?? null,
                    ]);
                }

                // Determine IN/OUT in register_cash_transactions
                $direction = 'out';
                $amount = 0;

                if ($mode === 'refund') {
                    $direction = 'out';
                    $amount = $returnTotal;
                } else { // exchange
                    if ($diff < 0) { $direction = 'out'; $amount = abs($diff); }
                    if ($diff > 0) { $direction = 'in';  $amount = abs($diff); }
                }

                if ($amount > 0) {
                    // ✅ UPDATED CALL (matches your migration)
                    $this->createRegisterCashTxn(
                        sessionId: $data['pos_register_session_id'] ?? null,
                        direction: $direction,
                        amount: $amount,
                        note: "Sale Return settlement: {$sr->return_no}",
                        userId: $userId,
                        reason: 'sale_return',
                        reference: $sr->return_no
                    );
                }
            }

            // -----------------------------
            // 8) Auto print
            // -----------------------------
            return [
                'ok' => true,
                'message' => 'Return saved successfully.',
                'sale_return_id' => $sr->id,
                'print_url' => route('store-panel.pos_return.print', $sr),
            ];
        });
    }

    // -----------------------------
    // Helpers
    // -----------------------------

    private function validateInvoiceReturnQty(int $saleId, array $returnItems): void
    {
        $sale = Sale::with(['items:id,sale_id,product_id,qty,unit_price'])->findOrFail($saleId);

        $returnedMap = DB::table('sale_return_items')
            ->join('sale_returns', 'sale_returns.id', '=', 'sale_return_items.sale_return_id')
            ->where('sale_returns.status', 'confirmed')
            ->whereNotNull('sale_return_items.sale_item_id')
            ->whereIn('sale_return_items.sale_item_id', $sale->items->pluck('id'))
            ->groupBy('sale_return_items.sale_item_id')
            ->selectRaw('sale_return_items.sale_item_id, SUM(sale_return_items.qty) as returned_qty')
            ->pluck('returned_qty', 'sale_item_id');

        foreach ($returnItems as $r) {
            $sid = $r['sale_item_id'] ?? null;
            if (!$sid) continue;

            $saleItem = $sale->items->firstWhere('id', (int)$sid);
            if (!$saleItem) {
                abort(response()->json(['ok' => false, 'message' => 'Invalid sale item for this invoice.'], 422));
            }

            $sold    = (float)$saleItem->qty;
            $already = (float)($returnedMap[$saleItem->id] ?? 0);
            $avail   = max(0, $sold - $already);

            $qty = (float)$r['qty'];
            if ($qty > $avail + 0.0001) {
                abort(response()->json([
                    'ok' => false,
                    'message' => "Return qty exceeds available qty for invoice line #{$saleItem->id}.",
                ], 422));
            }
        }
    }

    private function prepareReturnItems(array $returnItems): array
    {
        $subtotal = 0;
        $prepared = [];

        $productIds = collect($returnItems)->pluck('product_id')->unique()->values();
        $buyMap = Product::whereIn('id', $productIds)->pluck('buy_price', 'id');

        foreach ($returnItems as $r) {
            $pid = (int)$r['product_id'];
            $qty = (float)$r['qty'];
            $price = (float)$r['price'];

            $line = round($qty * $price, 2);
            $subtotal += $line;

            $buy = (float)($buyMap[$pid] ?? 0);
            $buyTotal = round($buy * $qty, 2);

            $prepared[] = [
                'sale_item_id' => $r['sale_item_id'] ?? null,
                'product_id' => $pid,
                'qty' => $qty,
                'unit_price' => round($price, 2),
                'line_total' => $line,
                'buy_price' => round($buy, 2),
                'buy_total' => $buyTotal,
                'note' => null,
            ];
        }

        return [round($subtotal, 2), $prepared];
    }

    private function createExchangeSale(?int $saleId, ?int $customerId, array $exItems, ?int $userId): array
    {
        $total = 0;
        $prepared = [];

        foreach ($exItems as $x) {
            $qty = (float)$x['qty'];
            $price = (float)$x['price'];
            $line = round($qty * $price, 2);
            $total += $line;

            $prepared[] = [
                'product_id' => (int)$x['product_id'],
                'product_unit_id' => null,
                'unit_price' => round($price, 2),
                'qty' => $qty,
                'qty_base' => $qty,
                'unit_price_base' => round($price, 2),
                'buy_price' => 0,
                'buy_price_base' => 0,
                'buy_total' => 0,
                'line_total' => $line,
            ];
        }

        $sale = Sale::create([
            'invoice_no'   => SaleInvoiceService::next('EX', storeConfigHelper::storeId()),
            'sale_date'    => now()->toDateString(),
            'customer_id'  => $customerId,
            'payment_type' => 'cash',
            'subtotal'     => round($total, 2),
            'total'        => round($total, 2),
            'paid_amount'  => 0,
            'due_amount'   => round($total, 2),
            'status'       => 'confirmed',
            'remark'       => $saleId ? "Exchange for Sale #{$saleId}" : "Exchange (no invoice)",
        ]);

        foreach ($prepared as $it) {
            $sale->items()->create($it);
        }

        $this->applyStockOutForSale($sale->id);

        return [round($total, 2), $sale];
    }

    private function applyStockInForReturn(int $saleReturnId): void
    {
        StockMovement::where('source', 'sale_return')->where('source_id', $saleReturnId)->delete();

        $sr = SaleReturn::select('id', 'return_date')->findOrFail($saleReturnId);
        $items = SaleReturnItem::where('sale_return_id', $saleReturnId)->get(['product_id', 'qty']);

        foreach ($items as $it) {
            StockMovement::create([
                'product_id' => (int)$it->product_id,
                'date' => $sr->return_date,
                'type' => 'in',
                'quantity' => (float)$it->qty,
                'source' => 'sale_return',
                'source_id' => (int)$sr->id,
                'note' => 'Sale return stock in',
            ]);
        }
    }

    private function applyStockOutForSale(int $saleId): void
    {
        StockMovement::where('source', 'sale_exchange')->where('source_id', $saleId)->delete();

        $sale = Sale::select('id', 'sale_date')->findOrFail($saleId);
        $items = SaleItem::where('sale_id', $saleId)->get(['product_id', 'qty_base']);

        foreach ($items as $it) {
            StockMovement::create([
                'product_id' => (int)$it->product_id,
                'date' => $sale->sale_date,
                'type' => 'out',
                'quantity' => (float)($it->qty_base ?? $it->qty),
                'source' => 'sale_exchange',
                'source_id' => (int)$saleId,
                'note' => 'Exchange sale stock out',
            ]);
        }
    }

    /**
     * ✅ MUST match register_cash_transactions migration
     * columns: pos_register_session_id, type, amount, reason, reference, note, created_by, at
     */
    private function createRegisterCashTxn(
        ?int $sessionId,
        string $direction,
        float $amount,
        string $note,
        ?int $userId = null,
        ?string $reason = null,
        ?string $reference = null
    ): void {
        if (!$sessionId) return;

        $uid = $userId ?? \App\StorePanel\Helpers\storeConfigHelper::actorId();
        if (!$uid) $uid = 1;

        RegisterCashTransaction::create([
            'pos_register_session_id' => $sessionId,
            'type' => $direction,                // 'in' or 'out'
            'amount' => round($amount, 2),
            'reason' => $reason,
            'reference' => $reference,
            'note' => $note,
            'created_by' => $uid,
            'at' => now(),                       // required
        ]);
    }
}
