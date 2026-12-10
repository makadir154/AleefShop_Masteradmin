<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class OrderCommissionAssessmentService
{
    public function assess(string $sourceType, object $source, int $settlementId): int
    {
        if (! in_array($sourceType, ['order', 'pos_sale'], true)
            || ! Schema::hasTable('aleefshop_commercial_agreement_charges')
            || ! Schema::hasTable('aleefshop_commercial_agreements')
            || ! Schema::hasTable('aleefshop_order_reward_entries')) {
            return 0;
        }

        $storeId = (int) ($source->store_id ?? 0);
        if ($storeId <= 0) {
            return 0;
        }

        try {
            $resolved = app(CommercialAgreementResolver::class)->resolveForStore($storeId);
        } catch (\RuntimeException $exception) {
            // An order without a configured commercial agreement is valid.
            // The order settlement must not be blocked by the optional fee engine.
            return 0;
        }
        $agreements = $resolved['agreements']->keyBy('id');
        $charges = $resolved['charges'];
        $details = $this->lineItems($sourceType, (int) $source->id);
        $total = (float) ($sourceType === 'order' ? ($source->order_amount ?? 0) : ($source->total ?? 0));
        $currency = strtoupper(substr((string) ($source->currency_code ?? ''), 0, 3));
        if ($currency === '') {
            $currency = strtoupper(substr((string) DB::table('stores')->where('id', $storeId)->value('currency_code'), 0, 3));
        }
        if ($currency === '' && $sourceType === 'pos_sale') {
            $currency = strtoupper(substr((string) (DB::table('warehouses')->where('id', $source->warehouse_id ?? 0)->value('currency_code') ?: config('currency.default', 'BDT')), 0, 3));
        }
        if ($currency === '') {
            $currency = strtoupper(substr((string) config('currency.default', 'BDT'), 0, 3));
        }

        $created = 0;
        foreach ($charges as $charge) {
            if (! in_array((string) $charge->charge_basis, ['per_order', 'per_item', 'per_transaction', 'per_booking', 'per_shipment'], true)) {
                continue;
            }
            if (! in_array((string) $charge->charge_key, [
                'order_commission', 'platform_usage_fee', 'b2b_platform_fee', 'b2b_commission', 'stock_partner_platform_fee', 'stock_partner_commission',
            ], true)) {
                continue;
            }

            $trigger = strtolower((string) ($charge->charge_trigger ?? ''));
            if ($trigger !== '' && ! in_array($trigger, ['order_completed', 'order_delivered', 'delivered', 'settled', 'sale_completed'], true)) {
                continue;
            }

            $agreement = $agreements->get((int) $charge->agreement_id);
            if ($agreement && app(CommercialAgreementResolver::class)->isChargeWaivedDuringTrial($agreement, (string) $charge->charge_key)) {
                continue;
            }

            $matching = $this->matchingLines($details, $charge, $storeId);
            if ($matching === null) {
                continue;
            }

            $basisAmount = $matching['amount'];
            $quantity = $matching['quantity'];
            if ($basisAmount <= 0 && ! $details && in_array((string) $charge->target_type, ['global', 'store'], true)) {
                $basisAmount = $total;
                $quantity = 1;
            }
            $calculationBase = match ((string) ($charge->calculation_base_key ?? '')) {
                'net_paid_amount', 'net_order_amount', 'order_amount', '' => $basisAmount,
                'items_subtotal', 'product_subtotal' => $basisAmount,
                default => $basisAmount,
            };

            $rate = max(0, (float) $charge->amount);
            $calculated = match ((string) $charge->calculation_type) {
                'percentage' => $calculationBase * $rate / 100,
                'flat' => $rate * (in_array((string) $charge->charge_basis, ['per_item'], true) ? max(0, $quantity) : 1),
                default => 0,
            };

            if ($charge->minimum_amount !== null) {
                $calculated = max($calculated, (float) $charge->minimum_amount);
            }
            if ($charge->maximum_amount !== null) {
                $calculated = min($calculated, (float) $charge->maximum_amount);
            }
            if ($charge->maximum_total !== null) {
                $calculated = min($calculated, (float) $charge->maximum_total);
            }

            $amount = round(max(0, $calculated), 4);
            if ($amount <= 0) {
                continue;
            }

            $sourceKey = $sourceType . ':' . (int) $source->id . ':agreement-charge:' . (int) $charge->id;
            $payload = [
                'settlement_id' => $settlementId,
                'reward_key' => (string) $charge->charge_key === 'order_commission' ? 'master_admin_commission' : 'platform_commission',
                'beneficiary_type' => 'platform',
                'beneficiary_id' => null,
                'entry_kind' => 'money',
                'amount' => $amount,
                'points' => 0,
                'currency_code' => $currency ?: ($charge->currency_code ?: null),
                'status' => 'pending',
                'ledger_table' => 'aleefshop_commercial_agreement_charges',
                'ledger_id' => (int) $charge->id,
                'idempotency_key' => $sourceKey,
                'payload' => json_encode([
                    'agreement_id' => (int) $charge->agreement_id,
                    'agreement_version' => (int) ($agreement->version_no ?? 1),
                    'charge_id' => (int) $charge->id,
                    'charge_key' => $charge->charge_key,
                    'calculation_type' => $charge->calculation_type,
                    'charge_basis' => $charge->charge_basis,
                    'calculation_base_key' => $charge->calculation_base_key,
                    'rate_or_flat' => $rate,
                    'commissionable_base' => round($calculationBase, 4),
                    'quantity' => round($quantity, 4),
                    'source_type' => $sourceType,
                    'source_id' => (int) $source->id,
                    'currency_code' => $currency,
                ]),
                'updated_at' => now(),
            ];

            $existing = DB::table('aleefshop_order_reward_entries')
                ->where('idempotency_key', $sourceKey)
                ->lockForUpdate()
                ->first();

            if ($existing && $existing->status !== 'pending') {
                continue;
            }

            if ($existing) {
                DB::table('aleefshop_order_reward_entries')->where('id', $existing->id)->update($payload);
            } else {
                $payload['created_at'] = now();
                DB::table('aleefshop_order_reward_entries')->insert($payload);
            }
            $created++;
        }

        return $created;
    }

    private function lineItems(string $sourceType, int $sourceId): array
    {
        if ($sourceType === 'order') {
            if (! Schema::hasTable('order_details')) {
                return [];
            }

            $query = DB::table('order_details as d');
            if (Schema::hasTable('items')) {
                $query->leftJoin('items as i', 'i.id', '=', 'd.item_id');
            }

            $select = [
                'd.item_id as product_id',
                'd.quantity',
                'd.price',
                'd.discount_on_item',
                'd.total_add_on_price',
            ];
            foreach (['category_id', 'brand_id'] as $column) {
                if (Schema::hasTable('items') && Schema::hasColumn('items', $column)) {
                    $select[] = 'i.' . $column . ' as ' . $column;
                }
            }

            return $query->where('d.order_id', $sourceId)->get($select)->map(fn ($row) => [
                'product_id' => (int) ($row->product_id ?? 0),
                'category_id' => (int) ($row->category_id ?? 0),
                'brand_id' => (int) ($row->brand_id ?? 0),
                'quantity' => max(0, (float) ($row->quantity ?? 0)),
                'amount' => max(0, (float) ($row->price ?? 0) * (float) ($row->quantity ?? 0)
                    - (float) ($row->discount_on_item ?? 0)
                    + (float) ($row->total_add_on_price ?? 0)),
            ])->all();
        }

        if (! Schema::hasTable('sale_items')) {
            return [];
        }

        $query = DB::table('sale_items as d');
        if (Schema::hasTable('items')) {
            $query->leftJoin('items as i', 'i.id', '=', 'd.product_id');
        }

        $select = [
            'd.product_id',
            'd.qty as quantity',
            'd.unit_price',
            'd.line_total',
        ];
        foreach (['category_id', 'brand_id'] as $column) {
            if (Schema::hasTable('items') && Schema::hasColumn('items', $column)) {
                $select[] = 'i.' . $column . ' as ' . $column;
            }
        }

        return $query->where('d.sale_id', $sourceId)->get($select)->map(fn ($row) => [
            'product_id' => (int) ($row->product_id ?? 0),
            'category_id' => (int) ($row->category_id ?? 0),
            'brand_id' => (int) ($row->brand_id ?? 0),
            'quantity' => max(0, (float) ($row->quantity ?? 0)),
            'amount' => max(0, (float) ($row->line_total ?? ((float) ($row->unit_price ?? 0) * (float) ($row->quantity ?? 0)))),
        ])->all();
    }

    /**
     * Null means this charge target is not resolvable from the available source
     * lines. We skip it rather than calculate a speculative commission.
     */
    private function matchingLines(array $details, object $charge, int $storeId): ?array
    {
        $targetType = strtolower((string) ($charge->target_type ?: 'global'));
        $targetId = (int) ($charge->target_id ?? 0);
        if ($targetType === 'global') {
            $rows = $details;
        } elseif ($targetType === 'store') {
            if ($targetId > 0 && $targetId !== $storeId) {
                return ['amount' => 0.0, 'quantity' => 0.0];
            }
            $rows = $details;
        } elseif (in_array($targetType, ['product', 'item'], true)) {
            $rows = array_values(array_filter($details, fn ($row) => (int) $row['product_id'] === $targetId));
        } elseif ($targetType === 'category') {
            $rows = array_values(array_filter($details, fn ($row) => (int) $row['category_id'] === $targetId));
        } elseif ($targetType === 'brand') {
            $rows = array_values(array_filter($details, fn ($row) => (int) $row['brand_id'] === $targetId));
        } else {
            return null;
        }

        return [
            'amount' => array_sum(array_column($rows, 'amount')),
            'quantity' => array_sum(array_column($rows, 'quantity')),
        ];
    }
}
