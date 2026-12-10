<?php

namespace App\StorePanel\Services;

use App\Models\StorePanel\Account;
use App\Models\StorePanel\AccountTransaction;
use App\Models\StorePanel\Product;
use App\Models\StorePanel\ProductBatch;
use App\Models\StorePanel\ProductVariant;
use App\Models\StorePanel\RegisterCashTransaction;
use App\Models\StorePanel\Sale;
use App\Models\StorePanel\SaleItem;
use App\Models\StorePanel\SalePayment;
use App\Models\StorePanel\SaleReturn;
use App\Models\StorePanel\SaleReturnItem;
use App\Models\StorePanel\SaleReturnPayment;
use App\Models\StorePanel\User;
use App\StorePanel\Helpers\storeConfigHelper;
use App\Services\OrderRewardSettlementService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SaleReturnService
{
    public function process(array $data, ?int $userId = null): array
    {
        return DB::transaction(function () use ($data, $userId) {
            $storeId = (int) storeConfigHelper::storeId();
            $mode = (string) ($data['mode'] ?? 'refund');
            $warehouseId = (int) ($data['warehouse_id'] ?? InventoryService::defaultWarehouseId($storeId));
            $sale = null;

            if (! empty($data['sale_id'])) {
                $sale = Sale::query()->where('store_id', $storeId)->whereKey((int) $data['sale_id'])->lockForUpdate()->first();
                if (! $sale || $sale->status === 'cancelled') {
                    throw ValidationException::withMessages(['sale_id' => 'The selected sale is not available for return.']);
                }
            }

            [$returnSubtotal, $returnDiscount, $returnVat, $returnTotal, $preparedReturnItems, $loyaltyEarnedReverse, $loyaltyRedeemedRestore, $loyaltyRedeemedValueRestore] =
                $this->prepareReturnItems($data['return_items'] ?? [], $sale, $warehouseId, $storeId);

            if ($returnTotal <= 0) {
                throw ValidationException::withMessages(['return_items' => 'Return total must be greater than zero.']);
            }

            $dueReduction = $sale ? round(min(max(0, (float) $sale->due_amount), $returnTotal), 2) : 0.0;
            $usableReturnCredit = round(max(0, $returnTotal - $dueReduction - $loyaltyRedeemedValueRestore), 2);

            [$exchangeTotal, $preparedExchangeItems, $exchangeEarnedPoints] = $mode === 'exchange'
                ? $this->prepareExchangeItems($data['exchange_items'] ?? [], $warehouseId, $storeId)
                : [0.0, [], 0.0];

            if ($mode === 'exchange' && ! $preparedExchangeItems) {
                throw ValidationException::withMessages(['exchange_items' => 'Exchange mode requires at least one exchange product.']);
            }

            $difference = round($exchangeTotal - $usableReturnCredit, 2);
            $direction = 'none';
            $settlementAmount = 0.0;
            $refundAmount = 0.0;
            $creditAmount = 0.0;

            if ($mode === 'refund') {
                $direction = $usableReturnCredit > 0 ? 'out' : 'none';
                $settlementAmount = $usableReturnCredit;
                $refundAmount = $usableReturnCredit;
            } elseif ($mode === 'adjustment') {
                $direction = $usableReturnCredit > 0 ? 'credit' : 'none';
                $settlementAmount = $usableReturnCredit;
                $creditAmount = $usableReturnCredit;
                if ($creditAmount > 0 && empty($data['customer_id'])) {
                    throw ValidationException::withMessages(['customer_id' => 'Customer is required for store credit adjustment.']);
                }
            } elseif ($mode === 'exchange') {
                if ($difference > 0.009) {
                    $direction = 'in';
                    $settlementAmount = abs($difference);
                } elseif ($difference < -0.009) {
                    $direction = 'out';
                    $settlementAmount = abs($difference);
                    $refundAmount = abs($difference);
                }
            }

            $payments = collect($data['refund_payments'] ?? [])->filter(fn ($p) => (float) ($p['amount'] ?? 0) > 0)->values()->all();
            $paymentTotal = round(collect($payments)->sum(fn ($p) => (float) $p['amount']), 2);
            if (in_array($direction, ['in', 'out'], true)) {
                if ($settlementAmount <= 0 || abs($paymentTotal - $settlementAmount) > 0.01) {
                    throw ValidationException::withMessages(['refund_payments' => 'Settlement payments must exactly equal ' . storeConfigHelper::currencySymbol() . number_format($settlementAmount, 2) . '.']);
                }
            } elseif ($paymentTotal > 0.009) {
                throw ValidationException::withMessages(['refund_payments' => 'No cash/bank settlement is required for this return.']);
            }

            if ($sale && $dueReduction > 0) {
                $sale->forceFill(['due_amount' => round(max(0, (float) $sale->due_amount - $dueReduction), 2)])->save();
            }

            $now = now();
            $sr = new SaleReturn();
            $sr->forceFill($this->onlyExistingColumns('sale_returns', [
                'store_id' => $storeId,
                'return_no' => SaleInvoiceService::nextReturn($storeId),
                'return_date' => Carbon::parse($now)->toDateString(),
                'return_time' => Carbon::parse($now)->format('H:i:s'),
                'returned_at' => $now,
                'sale_id' => $sale?->id,
                'customer_id' => $data['customer_id'] ?? $sale?->customer_id,
                'pos_register_id' => $data['pos_register_id'] ?? null,
                'pos_register_session_id' => $data['pos_register_session_id'] ?? null,
                'warehouse_id' => $warehouseId,
                'user_id' => $userId,
                'authorized_by' => $data['authorized_by'] ?? null,
                'authorized_by_type' => $data['authorized_by_type'] ?? null,
                'mode' => $mode,
                'subtotal' => $returnSubtotal,
                'discount' => $returnDiscount,
                'vat' => $returnVat,
                'total' => $returnTotal,
                'refund_amount' => $refundAmount,
                'due_reduction_amount' => $dueReduction,
                'adjustment_amount' => $creditAmount,
                'customer_credit_amount' => $creditAmount,
                'settlement_direction' => $direction,
                'settlement_amount' => $settlementAmount,
                'loyalty_earned_reversed' => $loyaltyEarnedReverse,
                'loyalty_redeemed_restored' => $loyaltyRedeemedRestore,
                'loyalty_redeemed_value_restored' => $loyaltyRedeemedValueRestore,
                'exchange_sale_total' => $exchangeTotal,
                'reason' => $data['reason'] ?? null,
                'note' => $data['note'] ?? null,
                'status' => 'confirmed',
            ]));
            $sr->save();

            foreach ($preparedReturnItems as $row) {
                $item = new SaleReturnItem();
                $item->forceFill($this->onlyExistingColumns('sale_return_items', $row + ['sale_return_id' => $sr->id]));
                $item->save();

                if (! empty($row['sale_item_id'])) {
                    $sourceItem = SaleItem::query()->whereKey((int) $row['sale_item_id'])->lockForUpdate()->first();
                    if ($sourceItem) {
                        $sourceItem->forceFill([
                            'returned_qty' => round((float) $sourceItem->returned_qty + (float) $row['qty'], 3),
                            'returned_qty_base' => round((float) $sourceItem->returned_qty_base + (float) $row['qty'], 6),
                        ])->save();
                    }
                }

                if (($row['disposition'] ?? 'restock') === 'restock') {
                    InventoryService::move([
                        'warehouse_id' => $warehouseId,
                        'store_id' => $storeId,
                        'product_id' => $row['product_id'],
                        'product_variant_id' => $row['product_variant_id'] ?? null,
                        'movement_type' => 'return',
                        'qty' => $row['qty'],
                        'cost' => $row['buy_price'] ?? null,
                        'date' => $sr->return_date->toDateString(),
                        'source' => 'sale_return',
                        'source_id' => $sr->id,
                        'reference_type' => SaleReturnItem::class,
                        'reference_id' => $item->id,
                        'user_id' => $userId,
                        'note' => 'Sale return restock: ' . $sr->return_no,
                    ]);
                    $this->increaseReturnBatch($row, (float) $row['qty']);
                }
            }

            $pendingSourceRewards = false;
            if ($sale) {
                $pendingSourceRewards = app(OrderRewardSettlementService::class)->applyPosSaleReturn(
                    $sale,
                    $sr,
                    (float) $loyaltyEarnedReverse
                );
            }

            if ($sale && $sr->customer_id) {
                // A pending earned-point entry was never credited to the customer,
                // so only restore redeemed points. Legacy/released sales retain
                // the existing wallet reversal behavior.
                $this->applyReturnLoyalty(
                    $sr,
                    $sale,
                    (float) $loyaltyEarnedReverse,
                    (float) $loyaltyRedeemedRestore,
                    ! $pendingSourceRewards
                );
            }

            if ($creditAmount > 0) {
                $this->creditCustomerWallet((int) $sr->customer_id, $creditAmount, $sr->return_no, 'sale_return_credit');
            }

            $exchangeSale = null;
            if ($mode === 'exchange') {
                $exchangeSale = $this->createExchangeSale($sr, $preparedExchangeItems, $exchangeTotal, $direction === 'in' ? $settlementAmount : 0.0, $exchangeEarnedPoints, $payments, $userId);
                $sr->forceFill(['exchange_sale_id' => $exchangeSale->id])->save();
            }

            if ($direction === 'out') {
                foreach ($payments as $payment) {
                    $this->recordReturnSettlement($sr, $payment, 'out', $userId);
                }
            } elseif ($direction === 'in') {
                foreach ($payments as $payment) {
                    $this->recordReturnSettlement($sr, $payment, 'in', $userId, $exchangeSale);
                }
            }

            return [
                'ok' => true,
                'message' => 'Return saved successfully.',
                'sale_return_id' => $sr->id,
                'print_url' => route('store-panel.pos_return.print', $sr),
                'settlement_direction' => $direction,
                'settlement_amount' => $settlementAmount,
                'due_reduction_amount' => $dueReduction,
            ];
        }, 3);
    }

    public function void(SaleReturn $saleReturn, string $reason, ?int $userId = null, ?string $userType = null): array
    {
        return DB::transaction(function () use ($saleReturn, $reason, $userId, $userType) {
            $sr = SaleReturn::withoutStore()->whereKey($saleReturn->id)->lockForUpdate()->firstOrFail();
            if ($sr->status !== 'confirmed') {
                throw ValidationException::withMessages(['return' => 'Only a confirmed return can be voided.']);
            }

            $storeId = (int) $sr->store_id;
            $sr->load(['items', 'payments', 'sale', 'exchangeSale.items']);

            InventoryService::reverseSource('sale_return', $sr->id, $storeId);
            foreach ($sr->items as $item) {
                if ($item->sale_item_id) {
                    $sourceItem = SaleItem::query()->whereKey((int) $item->sale_item_id)->lockForUpdate()->first();
                    if ($sourceItem) {
                        $sourceItem->forceFill([
                            'returned_qty' => round(max(0, (float) $sourceItem->returned_qty - (float) $item->qty), 3),
                            'returned_qty_base' => round(max(0, (float) $sourceItem->returned_qty_base - (float) $item->qty), 6),
                        ])->save();
                    }
                }
                if ($item->disposition === 'restock' && $item->product_batch_id) {
                    $batch = ProductBatch::whereKey($item->product_batch_id)->lockForUpdate()->first();
                    if ($batch) $batch->update(['qty' => max(0, (float) $batch->qty - (float) $item->qty)]);
                }
            }

            if ($sr->sale_id && (float) ($sr->due_reduction_amount ?? 0) > 0) {
                $sale = Sale::withoutStore()->whereKey($sr->sale_id)->lockForUpdate()->first();
                if ($sale) $sale->forceFill(['due_amount' => round((float) $sale->due_amount + (float) $sr->due_reduction_amount, 2)])->save();
            }

            if ((float) ($sr->customer_credit_amount ?? 0) > 0 && $sr->customer_id) {
                $this->debitCustomerWallet((int) $sr->customer_id, (float) $sr->customer_credit_amount, $sr->return_no, 'sale_return_credit_void');
            }

            $settlements = app(OrderRewardSettlementService::class);
            $sourceRewardsReleased = ! $sr->sale_id
                || ! $settlements->hasSettlement('pos_sale', (int) $sr->sale_id)
                || $settlements->isReleased('pos_sale', (int) $sr->sale_id);

            if ($sr->sale_id && ! $sourceRewardsReleased) {
                $settlements->reversePosSaleReturn((int) $sr->sale_id, (int) $sr->id);
            }

            if ($sr->customer_id) {
                $this->reverseReturnLoyalty($sr, $sourceRewardsReleased);
            }

            if ($sr->exchangeSale) {
                $exchange = Sale::withoutStore()->whereKey($sr->exchangeSale->id)->lockForUpdate()->first();
                if ($exchange && $exchange->status !== 'cancelled') {
                    InventoryService::reverseSource('sale_exchange', $exchange->id, $storeId);
                    foreach ($exchange->items as $item) {
                        if (! empty($item->product_batch_id)) {
                            $batch = ProductBatch::whereKey($item->product_batch_id)->lockForUpdate()->first();
                            if ($batch) $batch->update(['qty' => (float) $batch->qty + (float) $item->qty]);
                        }
                    }
                    $exchangeRewardsReleased = ! $settlements->hasSettlement('pos_sale', (int) $exchange->id)
                        || $settlements->isReleased('pos_sale', (int) $exchange->id);
                    if (! $exchangeRewardsReleased) {
                        $settlements->reverse('pos_sale', (int) $exchange->id, 'vendor', (int) ($userId ?: storeConfigHelper::actorId()), 'Exchange sale voided with parent return ' . $sr->return_no);
                    }
                    $this->reverseExchangeLoyalty($exchange, $sr->customer_id, $exchangeRewardsReleased);
                    $exchange->forceFill(['status' => 'cancelled', 'remark' => trim(($exchange->remark ?? '') . ' | Voided with return ' . $sr->return_no)])->save();
                }
            }

            $this->reverseSettlementLedgers($sr, $userId);

            $sr->forceFill($this->onlyExistingColumns('sale_returns', [
                'status' => 'cancelled',
                'voided_at' => now(),
                'voided_by' => $userId,
                'voided_by_type' => $userType,
                'void_reason' => $reason,
            ]))->save();

            return ['ok' => true, 'message' => 'Sale return voided and all stock, payment, due, wallet and loyalty effects were reversed.'];
        }, 3);
    }

    private function prepareReturnItems(array $rows, ?Sale $sale, int $warehouseId, int $storeId): array
    {
        if (! $rows) throw ValidationException::withMessages(['return_items' => 'Return cart is empty.']);
        $subtotal = $discount = $vat = $total = 0.0;
        $prepared = [];
        $earnedReverse = $redeemedRestore = $redeemedValueRestore = 0.0;

        $saleItems = collect();
        $alreadyReturned = collect();
        $saleGross = 0.0;
        $headerDiscount = $headerVat = 0.0;
        if ($sale) {
            $saleItems = SaleItem::query()->where('sale_id', $sale->id)->lockForUpdate()->get()->keyBy('id');
            $saleGross = (float) ($sale->subtotal ?: $saleItems->sum(fn ($i) => (float) $i->unit_price * (float) $i->qty));
            $headerDiscount = max(0, (float) $sale->discount);
            $headerVat = max(0, (float) $sale->vat);
            $existing = DB::table('sale_return_items as sri')->join('sale_returns as sr', 'sr.id', '=', 'sri.sale_return_id')
                ->where('sr.status', 'confirmed')->where('sr.sale_id', $sale->id)->whereNotNull('sri.sale_item_id')
                ->get(['sri.sale_item_id','sri.qty']);
            $alreadyReturned = $existing->groupBy('sale_item_id')->map(fn ($g) => (float) $g->sum('qty'));
        }

        foreach ($rows as $row) {
            $qty = round((float) ($row['qty'] ?? 0), 3);
            if ($qty <= 0) continue;
            $saleItem = null;
            $productId = (int) ($row['product_id'] ?? 0);
            $variantId = ! empty($row['product_variant_id']) ? (int) $row['product_variant_id'] : null;
            $grossUnit = $discountUnit = $vatUnit = $netUnit = 0.0;
            $buy = 0.0;

            if ($sale) {
                $saleItemId = (int) ($row['sale_item_id'] ?? 0);
                $saleItem = $saleItems->get($saleItemId);
                if (! $saleItem || (int) $saleItem->product_id !== $productId) throw ValidationException::withMessages(['return_items' => 'Invalid invoice item selected.']);
                $sold = (float) $saleItem->qty;
                $avail = max(0, $sold - (float) ($alreadyReturned[$saleItemId] ?? 0));
                if ($qty > $avail + 0.0001) throw ValidationException::withMessages(['return_items' => "Return quantity exceeds available quantity ({$avail})."]);
                $variantId = $saleItem->variant_id ? (int) $saleItem->variant_id : null;
                $grossUnit = (float) $saleItem->unit_price;
                $lineGross = max(0, $grossUnit * $sold);
                $share = $saleGross > 0 ? $lineGross / $saleGross : 0;
                $discountUnit = $sold > 0 ? ($headerDiscount * $share) / $sold : 0;
                $vatUnit = $sold > 0 ? ($headerVat * $share) / $sold : 0;
                $netUnit = max(0, $grossUnit - $discountUnit + $vatUnit);
                $buy = (float) $saleItem->buy_price;
                $earnedReverse += $sold > 0 ? ((float) ($saleItem->earned_point ?? 0) * ($qty / $sold)) : 0;
            } else {
                $product = Product::query()->where('store_id', $storeId)->whereKey($productId)->lockForUpdate()->firstOrFail();
                $variant = $variantId ? ProductVariant::where('product_id', $productId)->whereKey($variantId)->lockForUpdate()->first() : null;
                if ($variantId && ! $variant) throw ValidationException::withMessages(['return_items' => 'Invalid product variation selected.']);
                $grossUnit = $variant ? (float) $variant->sell_price : (float) $product->price;
                $netUnit = $grossUnit;
                $buy = $variant ? (float) $variant->buy_price : (float) $product->buy_price;
            }

            $batch = $this->validatedBatch($row['product_batch_id'] ?? null, $warehouseId, $productId, $variantId, false);
            if (! $batch && $this->hasBatchTracking($warehouseId, $productId, $variantId)) {
                throw ValidationException::withMessages(['return_items' => 'Select the batch / lot for batch-managed returned products.']);
            }
            $lineGrossReturn = round($grossUnit * $qty, 2);
            $lineDiscount = round($discountUnit * $qty, 2);
            $lineVat = round($vatUnit * $qty, 2);
            $lineTotal = round(max(0, $lineGrossReturn - $lineDiscount + $lineVat), 2);
            $disposition = in_array(($row['disposition'] ?? 'restock'), ['restock','damaged','expired','scrap','quarantine'], true) ? $row['disposition'] : 'restock';
            // Returns are accepted for every product/batch condition.
            // If an expired or blocked batch is returned with Restock disposition,
            // its original batch status is preserved by increaseReturnBatch(), so
            // batch-aware selling/exchange logic can still keep it restricted.

            $prepared[] = [
                'sale_item_id' => $saleItem?->id,
                'product_id' => $productId,
                'product_variant_id' => $variantId,
                'warehouse_id' => $warehouseId,
                'product_batch_id' => $batch?->id,
                'disposition' => $disposition,
                'qty' => $qty,
                'unit_price' => round($netUnit, 2),
                'original_unit_price' => round($grossUnit, 2),
                'allocated_discount' => $lineDiscount,
                'allocated_vat' => $lineVat,
                'net_unit_price' => round($netUnit, 4),
                'line_total' => $lineTotal,
                'buy_price' => round($buy, 2),
                'buy_total' => round($buy * $qty, 2),
                'batch_no' => $batch?->batch_no,
                'lot_no' => $batch?->lot_no,
                'mfg_date' => $batch?->mfg_date?->toDateString(),
                'expiry_date' => $batch?->expiry_date?->toDateString(),
                'note' => null,
            ];
            $subtotal += $lineGrossReturn; $discount += $lineDiscount; $vat += $lineVat; $total += $lineTotal;
        }

        if ($sale && $sale->customer_id) {
            $priorEarned = (float) SaleReturn::withoutStore()->where('sale_id', $sale->id)->where('status', 'confirmed')->sum('loyalty_earned_reversed');
            $priorRedeemed = (float) SaleReturn::withoutStore()->where('sale_id', $sale->id)->where('status', 'confirmed')->sum('loyalty_redeemed_restored');
            $priorRedeemedValue = (float) SaleReturn::withoutStore()->where('sale_id', $sale->id)->where('status', 'confirmed')->sum('loyalty_redeemed_value_restored');
            $earnedReverse = min(max(0, (float) $sale->point_earned - $priorEarned), max(0, $earnedReverse));
            $returnableGoodsValue = max(0.01, (float) $sale->subtotal - (float) $sale->discount + (float) $sale->vat);
            $ratio = min(1, $total / $returnableGoodsValue);
            $redeemedRestore = min(max(0, (float) $sale->point_redeemed - $priorRedeemed), max(0, (float) $sale->point_redeemed * $ratio));
            $redeemedValueRestore = min(max(0, (float) $sale->point_discount_amount - $priorRedeemedValue), max(0, (float) $sale->point_discount_amount * $ratio));
        }

        return [round($subtotal,2), round($discount,2), round($vat,2), round($total,2), $prepared, round($earnedReverse,3), round($redeemedRestore,3), round($redeemedValueRestore,2)];
    }

    private function prepareExchangeItems(array $rows, int $warehouseId, int $storeId): array
    {
        $total = 0.0; $earned = 0.0; $prepared = [];
        foreach ($rows as $row) {
            $pid = (int) ($row['product_id'] ?? 0); $qty = round((float) ($row['qty'] ?? 0), 3);
            $variantId = ! empty($row['product_variant_id']) ? (int) $row['product_variant_id'] : null;
            if (! $pid || $qty <= 0) continue;
            $product = Product::query()->where('store_id', $storeId)->whereKey($pid)->lockForUpdate()->firstOrFail();
            $variant = $variantId ? ProductVariant::where('product_id', $pid)->whereKey($variantId)->lockForUpdate()->first() : null;
            if ($variantId && ! $variant) throw ValidationException::withMessages(['exchange_items' => 'Invalid exchange variation selected.']);
            $available = InventoryService::availableQty($warehouseId, $pid, $variantId);
            if ($qty > $available + 0.0001) throw ValidationException::withMessages(['exchange_items' => "Insufficient stock for {$product->name}. Available: {$available}"]);
            $defaultPrice = $variant ? (float) $variant->sell_price : (float) $product->price;
            $price = array_key_exists('unit_price', $row) ? round((float) $row['unit_price'], 2) : round($defaultPrice, 2);
            if ($price <= 0) throw ValidationException::withMessages(['exchange_items' => 'Exchange price must be greater than zero.']);
            $buy = $variant ? (float) $variant->buy_price : (float) $product->buy_price;
            $batch = $this->validatedBatch($row['product_batch_id'] ?? null, $warehouseId, $pid, $variantId, true);
            if (! $batch && $this->hasBatchTracking($warehouseId, $pid, $variantId)) {
                throw ValidationException::withMessages(['exchange_items' => 'Select an active batch / lot for batch-managed exchange products.']);
            }
            if ($batch && $qty > (float) $batch->qty + 0.0001) throw ValidationException::withMessages(['exchange_items' => 'Selected batch does not have enough quantity.']);
            $line = round($price * $qty, 2);
            $unitPoint = $variant && (float) ($variant->buyer_earning_point ?? 0) > 0 ? (float) $variant->buyer_earning_point : LoyaltyPointService::productUnitPoints($product, $price, $storeId);
            $linePoint = round($unitPoint * $qty, 3);
            $earned += $linePoint; $total += $line;
            $prepared[] = compact('product','variant','batch','pid','variantId','qty','price','buy','line','unitPoint','linePoint') + ['warehouseId' => $warehouseId];
        }
        return [round($total,2), $prepared, LoyaltyPointService::capEarned($earned, $storeId)];
    }

    private function createExchangeSale(SaleReturn $sr, array $rows, float $total, float $cashIn, float $earnedPoints, array $payments, ?int $userId): Sale
    {
        $sale = new Sale();
        $sale->forceFill($this->onlyExistingColumns('sales', [
            'store_id' => $sr->store_id, 'invoice_no' => SaleInvoiceService::next('EX', (int)$sr->store_id),
            'sale_date' => now()->toDateString(), 'sale_time' => now()->format('H:i:s'), 'sold_at' => now(), 'is_pos' => 1,
            'customer_id' => $sr->customer_id, 'payment_type' => 'mixed',
            'pos_register_id' => $sr->pos_register_id, 'pos_register_session_id' => $sr->pos_register_session_id,
            'user_id' => $userId, 'subtotal' => $total, 'discount' => 0, 'vat' => 0, 'rounding' => 0,
            'total' => $total, 'paid_amount' => $total, 'due_amount' => 0, 'change_amount' => 0,
            'point_earned' => $earnedPoints, 'point_redeemed' => 0, 'point_discount_amount' => 0,
            'points_awarded_at' => $earnedPoints > 0 ? now() : null, 'status' => 'confirmed',
            'remark' => 'Exchange against return ' . $sr->return_no, 'source' => 'sale_return_exchange',
        ]));
        $sale->save();

        foreach ($rows as $r) {
            $item = new SaleItem();
            $item->forceFill($this->onlyExistingColumns('sale_items', [
                'sale_id' => $sale->id, 'product_id' => $r['pid'], 'variant_id' => $r['variantId'], 'warehouse_id' => $r['warehouseId'],
                'product_batch_id' => $r['batch']?->id, 'product_unit_id' => $r['product']->unit_id,
                'product_name' => $r['product']->name, 'sku' => $r['variant']?->sku ?: $r['product']->sku,
                'barcode' => $r['variant']?->barcode ?: $r['product']->barcode, 'product_code' => $r['product']->product_code,
                'qty' => $r['qty'], 'qty_base' => $r['qty'], 'unit_price' => $r['price'], 'unit_price_base' => $r['price'],
                'line_subtotal' => $r['line'], 'line_total' => $r['line'], 'buy_price' => $r['buy'], 'buy_price_base' => $r['buy'],
                'buy_total' => round($r['buy']*$r['qty'],2), 'coin_per_unit' => $r['unitPoint'], 'earned_point' => $r['linePoint'],
            ]));
            $item->save();
            InventoryService::move([
                'warehouse_id' => $r['warehouseId'], 'store_id' => $sr->store_id, 'product_id' => $r['pid'],
                'product_variant_id' => $r['variantId'], 'movement_type' => 'sale', 'qty' => $r['qty'], 'cost' => $r['buy'],
                'source' => 'sale_exchange', 'source_id' => $sale->id, 'reference_type' => SaleItem::class, 'reference_id' => $item->id,
                'user_id' => $userId, 'note' => 'Exchange sale for ' . $sr->return_no,
            ]);
            if ($r['batch']) $r['batch']->update(['qty' => max(0, (float)$r['batch']->qty - $r['qty'])]);
        }

        if ($sr->customer_id && $earnedPoints > 0) {
            $result = LoyaltyPointService::creditFromStore((int)$sr->customer_id, $earnedPoints, $sale->invoice_no, 'sale_return_exchange_earn', ['sale_id'=>$sale->id,'sale_return_id'=>$sr->id], 'order_place', (int)$sr->store_id);
            $sale->forceFill(['point_earned' => (float)$result['granted'], 'points_awarded_at' => (float)$result['granted'] > 0 ? now() : null])->save();
        }

        return $sale;
    }

    private function recordReturnSettlement(SaleReturn $sr, array $payment, string $direction, ?int $userId, ?Sale $exchangeSale = null): void
    {
        $account = Account::query()->paymentTransaction()->with('method:id,name,code,type')->whereKey((int)$payment['account_id'])->lockForUpdate()->first();
        if (! $account) throw ValidationException::withMessages(['refund_payments' => 'Select a valid cash, bank or mobile bank account.']);
        $amount = round((float)$payment['amount'],2);

        $tx = AccountTransaction::create($this->onlyExistingColumns('store_account_transactions', [
            'account_id' => $account->id, 'pos_register_session_id' => $sr->pos_register_session_id,
            'dc' => $direction === 'out' ? 'debit' : 'credit', 'amount' => $amount,
            'type' => 'sale_return',
            'reference_no' => $sr->return_no, 'reference_id' => $sr->id, 'reference_table' => 'sale_returns',
            'tx_date' => now()->toDateString(), 'remark' => $direction === 'out' ? 'POS Sale Return Refund' : 'POS Exchange Difference Collected',
            'group_uuid' => 'sale-return-'.$sr->id, 'created_by' => $userId,
        ]));

        SaleReturnPayment::create($this->onlyExistingColumns('sale_return_payments', [
            'store_id' => $sr->store_id, 'sale_return_id' => $sr->id, 'payment_method_id' => $account->payment_method_id,
            'direction' => $direction, 'amount' => $amount, 'reference' => $payment['reference'] ?? null,
            'account_id' => $account->id, 'transaction_id' => $tx->id,
        ]));

        if ($direction === 'in' && $exchangeSale) {
            SalePayment::create($this->onlyExistingColumns('sale_payments', [
                'store_id' => $sr->store_id, 'sale_id' => $exchangeSale->id, 'payment_method_id' => $account->payment_method_id,
                'account_id' => $account->id, 'amount' => $amount, 'reference' => $payment['reference'] ?? $sr->return_no,
                'source_type' => 'sale_return', 'source_id' => $sr->id,
            ]));
        }

        $isCash = in_array((string)($account->type ?? ''), ['cash'], true) || (string)($account->method?->type ?? '') === 'cash';
        if ($isCash) {
            if (! $sr->pos_register_session_id) throw ValidationException::withMessages(['pos_register_session_id' => 'An open POS register session is required for cash return settlement.']);
            RegisterCashTransaction::create([
                'pos_register_session_id' => $sr->pos_register_session_id, 'type' => $direction,
                'amount' => $amount, 'reason' => $direction === 'out' ? 'sale_return_refund' : 'sale_return_exchange_collection',
                'reference' => $sr->return_no, 'note' => 'Sale return settlement ' . $sr->return_no,
                'created_by' => $userId ?: storeConfigHelper::actorId(), 'at' => now(),
            ]);
        }
    }

    private function applyReturnLoyalty(SaleReturn $sr, Sale $sale, float $earnedReverse, float $redeemedRestore, bool $reverseEarnedFromWallet = true): void
    {
        $customer = User::forStore((int)$sr->store_id)->whereKey((int)$sr->customer_id)->lockForUpdate()->first();
        if (! $customer) return;
        if ($redeemedRestore > 0) LoyaltyPointService::credit($customer, $redeemedRestore, $sr->return_no, 'sale_return_redeem_restore', ['sale_id'=>$sale->id,'sale_return_id'=>$sr->id], 'admin_adjustment');
        if ($earnedReverse > 0 && $reverseEarnedFromWallet) {
            if (LoyaltyPointService::balance($customer) + 0.0005 < $earnedReverse) throw ValidationException::withMessages(['customer_id' => 'Return cannot be completed because the customer has already spent points earned from this sale.']);
            LoyaltyPointService::debit($customer, $earnedReverse, $sr->return_no, 'sale_return_earned_reverse', ['sale_id'=>$sale->id,'sale_return_id'=>$sr->id], 'admin_adjustment');
            LoyaltyPointService::refundToStore($earnedReverse, $sr->return_no, 'sale_return_store_refund', ['sale_id'=>$sale->id,'sale_return_id'=>$sr->id], (int)$sr->store_id, (int)$customer->id);
        }
    }

    private function reverseReturnLoyalty(SaleReturn $sr, bool $sourceRewardsReleased = true): void
    {
        $customer = User::forStore((int)$sr->store_id)->whereKey((int)$sr->customer_id)->lockForUpdate()->first(); if (! $customer) return;
        $earned = (float)($sr->loyalty_earned_reversed ?? 0); $redeemed = (float)($sr->loyalty_redeemed_restored ?? 0);
        if ($earned > 0 && $sourceRewardsReleased) {
            $result = LoyaltyPointService::creditFromStore($customer, $earned, $sr->return_no, 'sale_return_void_earned_restore', ['sale_return_id'=>$sr->id], 'order_place', (int)$sr->store_id);
            if (abs((float)$result['granted'] - $earned) > 0.0005) throw ValidationException::withMessages(['return'=>'Unable to restore loyalty points because the store point wallet is insufficient.']);
        }
        if ($redeemed > 0) {
            if (LoyaltyPointService::balance($customer) + 0.0005 < $redeemed) throw ValidationException::withMessages(['return'=>'Unable to void: restored redeemed points have already been spent.']);
            LoyaltyPointService::debit($customer, $redeemed, $sr->return_no, 'sale_return_void_redeem_reverse', ['sale_return_id'=>$sr->id], 'admin_adjustment');
        }
    }

    private function reverseExchangeLoyalty(Sale $sale, ?int $customerId, bool $sourceRewardsReleased = true): void
    {
        $earned = (float)($sale->point_earned ?? 0); if (! $customerId || $earned <= 0 || ! $sourceRewardsReleased) return;
        $customer = User::forStore((int)$sale->store_id)->whereKey((int)$customerId)->lockForUpdate()->first(); if (! $customer) return;
        if (LoyaltyPointService::balance($customer) + 0.0005 < $earned) throw ValidationException::withMessages(['return'=>'Exchange sale points have already been spent; return cannot be voided.']);
        LoyaltyPointService::debit($customer, $earned, $sale->invoice_no, 'sale_return_exchange_void', ['sale_id'=>$sale->id], 'admin_adjustment');
        LoyaltyPointService::refundToStore($earned, $sale->invoice_no, 'sale_return_exchange_void_store', ['sale_id'=>$sale->id], (int)$sale->store_id, (int)$customer->id);
    }

    private function creditCustomerWallet(int $userId, float $amount, string $reference, string $type): void { $this->walletMove($userId, $amount, 0, $reference, $type); }
    private function debitCustomerWallet(int $userId, float $amount, string $reference, string $type): void { $this->walletMove($userId, 0, $amount, $reference, $type); }
    private function walletMove(int $userId, float $credit, float $debit, string $reference, string $type): void
    {
        $user = DB::table('users')->where('id',$userId)->lockForUpdate()->first(); if (! $user) throw ValidationException::withMessages(['customer_id'=>'Customer not found.']);
        $before = (float)($user->wallet_balance ?? 0); if ($debit > $before + 0.0001) throw ValidationException::withMessages(['return'=>'Customer store credit has already been used and cannot be reversed.']);
        $after = round($before + $credit - $debit, 3);
        DB::table('users')->where('id',$userId)->update(['wallet_balance'=>$after,'updated_at'=>now()]);
        if (Schema::hasTable('wallet_transactions')) DB::table('wallet_transactions')->insert($this->onlyExistingColumns('wallet_transactions', [
            'user_id'=>$userId,'transaction_id'=>(string)Str::uuid(),'credit'=>$credit,'debit'=>$debit,'admin_bonus'=>0,'balance'=>$after,'transaction_type'=>$type,'reference'=>$reference,'created_at'=>now(),'updated_at'=>now(),
        ]));
    }

    private function increaseReturnBatch(array $row, float $qty): void
    {
        if (empty($row['product_batch_id'])) return;
        $batch = ProductBatch::whereKey($row['product_batch_id'])->lockForUpdate()->first(); if (! $batch) return;
        $status = $batch->status === 'blocked' ? 'blocked' : (($batch->expiry_date && $batch->expiry_date->isPast()) ? 'expired' : 'active');
        $batch->update(['qty'=>(float)$batch->qty+$qty,'status'=>$status]);
    }

    private function hasBatchTracking(int $warehouseId, int $productId, ?int $variantId): bool
    {
        return ProductBatch::query()
            ->where('warehouse_id', $warehouseId)
            ->where('product_id', $productId)
            ->when($variantId, fn ($q) => $q->where('product_variant_id', $variantId), fn ($q) => $q->whereNull('product_variant_id'))
            ->exists();
    }

    private function validatedBatch($batchId, int $warehouseId, int $productId, ?int $variantId, bool $forSale): ?ProductBatch
    {
        if (! $batchId) return null;
        $q = ProductBatch::query()->whereKey((int)$batchId)->where('warehouse_id',$warehouseId)->where('product_id',$productId);
        $variantId ? $q->where('product_variant_id',$variantId) : $q->whereNull('product_variant_id');
        $batch = $q->lockForUpdate()->first();
        if (! $batch) throw ValidationException::withMessages(['batch'=>'Selected batch does not match the product/warehouse.']);
        if ($forSale && ($batch->status !== 'active' || ($batch->expiry_date && $batch->expiry_date->isPast()))) throw ValidationException::withMessages(['batch'=>'Expired or blocked batch cannot be issued for exchange.']);
        return $batch;
    }

    private function reverseSettlementLedgers(SaleReturn $sr, ?int $userId): void
    {
        $txs = AccountTransaction::withoutStore()->where('store_id',$sr->store_id)->where('reference_table','sale_returns')->where('reference_id',$sr->id)->where('group_uuid','sale-return-'.$sr->id)->lockForUpdate()->get();
        foreach ($txs as $tx) AccountTransaction::create($this->onlyExistingColumns('store_account_transactions', [
            'store_id'=>$sr->store_id,'account_id'=>$tx->account_id,'pos_register_session_id'=>$sr->pos_register_session_id,
            'dc'=>$tx->dc==='credit'?'debit':'credit','amount'=>$tx->amount,'type'=>'sale_return','reference_no'=>$sr->return_no,
            'reference_id'=>$sr->id,'reference_table'=>'sale_returns','tx_date'=>now()->toDateString(),'remark'=>'Void reversal of '.$tx->type,
            'group_uuid'=>'sale-return-void-'.$sr->id,'created_by'=>$userId,
        ]));
        $cash = RegisterCashTransaction::query()->where('pos_register_session_id',$sr->pos_register_session_id)->where('reference',$sr->return_no)->whereIn('reason',['sale_return_refund','sale_return_exchange_collection'])->lockForUpdate()->get();
        foreach ($cash as $c) RegisterCashTransaction::create(['pos_register_session_id'=>$c->pos_register_session_id,'type'=>$c->type==='in'?'out':'in','amount'=>$c->amount,'reason'=>'sale_return_void','reference'=>$sr->return_no,'note'=>'Void reversal: '.$sr->return_no,'created_by'=>$userId ?: storeConfigHelper::actorId(),'at'=>now()]);
    }

    private function onlyExistingColumns(string $table, array $data): array
    {
        if (! Schema::hasTable($table)) return [];
        $columns = array_flip(Schema::getColumnListing($table));
        return array_intersect_key($data, $columns);
    }
}
