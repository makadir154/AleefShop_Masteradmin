<?php

namespace App\StorePanel\Services;

use Illuminate\Validation\ValidationException;

class PurchaseReturnTaxCalculator
{
    /**
     * Allocate original Purchase discount and input VAT to returned goods.
     *
     * Returned line items must already be canonicalised from the linked
     * PurchaseItem records. The prior-return values include completed
     * (status=returned) PurchaseReturn records for the same Purchase.
     */
    public function calculateLinkedPurchaseReturn(
        array $purchase,
        array $items,
        float $previousReturnedSubtotal = 0,
        float $previousReturnedDiscount = 0,
        float $previousReturnedVat = 0
    ): array {
        $purchaseSubtotal = round(max(0, (float) ($purchase['subtotal'] ?? 0)), 2);
        $purchaseDiscount = round(max(0, min(
            $purchaseSubtotal,
            (float) ($purchase['discount'] ?? 0)
        )), 2);
        $purchaseVat = round(max(0, (float) ($purchase['vat'] ?? 0)), 2);

        $returnSubtotal = $this->itemsSubtotal($items);
        $previousReturnedSubtotal = round(max(0, $previousReturnedSubtotal), 2);
        $previousReturnedDiscount = round(max(0, $previousReturnedDiscount), 2);
        $previousReturnedVat = round(max(0, $previousReturnedVat), 2);

        $remainingGross = max(0, round($purchaseSubtotal - $previousReturnedSubtotal, 2));
        if ($returnSubtotal > $remainingGross + 0.009) {
            throw ValidationException::withMessages([
                'items' => 'Return value exceeds the remaining goods value on the linked Purchase.',
            ]);
        }

        $remainingDiscount = max(0, round($purchaseDiscount - $previousReturnedDiscount, 2));
        $returnDiscount = 0.0;
        if ($remainingGross > 0 && $returnSubtotal > 0) {
            $returnDiscount = $returnSubtotal >= $remainingGross - 0.009
                ? $remainingDiscount
                : min(
                    $returnSubtotal,
                    round($remainingDiscount * ($returnSubtotal / $remainingGross), 2)
                );
        }

        $taxableBase = max(0, round($returnSubtotal - $returnDiscount, 2));
        $originalTaxableBase = max(0, round($purchaseSubtotal - $purchaseDiscount, 2));
        $previousReturnedNet = max(0, round(
            $previousReturnedSubtotal - $previousReturnedDiscount,
            2
        ));
        $remainingTaxableBase = max(0, round($originalTaxableBase - $previousReturnedNet, 2));
        $remainingVat = max(0, round($purchaseVat - $previousReturnedVat, 2));

        if ($taxableBase <= 0 || $remainingTaxableBase <= 0 || $remainingVat <= 0) {
            $returnVat = 0.0;
        } elseif ($taxableBase >= $remainingTaxableBase - 0.009) {
            // The final partial return receives any remaining rounding cents,
            // ensuring cumulative reversals never exceed and can fully clear
            // the original Purchase input VAT.
            $returnVat = $remainingVat;
        } else {
            $returnVat = min(
                $remainingVat,
                round($remainingVat * ($taxableBase / $remainingTaxableBase), 2)
            );
        }

        $vatType = in_array(($purchase['vat_type'] ?? 'fixed'), ['fixed', 'percent'], true)
            ? (string) $purchase['vat_type']
            : 'fixed';
        $vatPercent = max(0, (float) ($purchase['vat_percent'] ?? 0));
        $total = round($taxableBase + $returnVat, 2);

        return [
            'subtotal' => $returnSubtotal,
            'discount' => round($returnDiscount, 2),
            'vat' => round($returnVat, 2),
            'vat_type' => $vatType,
            'vat_percent' => $vatPercent,
            'total' => $total,
            'items' => $items,
        ];
    }

    /**
     * A direct/manual return has no source supplier invoice, so it cannot
     * reverse a verified input VAT amount. Tax remains zero until linked to
     * an authoritative Purchase record.
     */
    public function calculateDirectReturn(array $items): array
    {
        $subtotal = $this->itemsSubtotal($items);

        return [
            'subtotal' => $subtotal,
            'discount' => 0.0,
            'vat' => 0.0,
            'vat_type' => 'fixed',
            'vat_percent' => 0.0,
            'total' => $subtotal,
            'items' => $items,
        ];
    }

    private function itemsSubtotal(array $items): float
    {
        $subtotal = 0.0;
        foreach ($items as $item) {
            $qty = max(0, (float) ($item['qty'] ?? 0));
            $unitCost = max(0, (float) ($item['unit_cost'] ?? 0));
            $subtotal += $qty * $unitCost;
        }

        return round($subtotal, 2);
    }
}
