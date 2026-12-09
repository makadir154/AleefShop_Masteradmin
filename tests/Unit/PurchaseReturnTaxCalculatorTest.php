<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\StorePanel\Services\PurchaseReturnTaxCalculator;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\TestCase;

class PurchaseReturnTaxCalculatorTest extends TestCase
{
    private PurchaseReturnTaxCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculator = new PurchaseReturnTaxCalculator();
    }

    public function test_partial_return_allocates_original_invoice_discount_and_actual_vat(): void
    {
        $result = $this->calculator->calculateLinkedPurchaseReturn(
            [
                'subtotal' => 200.00,
                'discount' => 20.00,
                'vat' => 9.00,
                'vat_type' => 'percent',
                'vat_percent' => 5.0,
            ],
            [
                ['qty' => 1, 'unit_cost' => 100.00],
            ]
        );

        $this->assertSame(100.0, $result['subtotal']);
        $this->assertSame(10.0, $result['discount']);
        $this->assertSame(4.5, $result['vat']);
        $this->assertSame(90.0, $result['total']);
        $this->assertSame('percent', $result['vat_type']);
        $this->assertSame(5.0, $result['vat_percent']);
    }

    public function test_final_partial_return_receives_remaining_discount_and_rounding_cents(): void
    {
        $result = $this->calculator->calculateLinkedPurchaseReturn(
            [
                'subtotal' => 200.00,
                'discount' => 20.00,
                'vat' => 9.01,
                'vat_type' => 'fixed',
                'vat_percent' => 0,
            ],
            [
                ['qty' => 1, 'unit_cost' => 100.00],
            ],
            previousReturnedSubtotal: 100.00,
            previousReturnedDiscount: 10.00,
            previousReturnedVat: 4.50
        );

        $this->assertSame(10.0, $result['discount']);
        $this->assertSame(4.51, $result['vat']);
        $this->assertSame(94.51, $result['total']);
    }

    public function test_full_return_reverses_all_remaining_input_vat(): void
    {
        $result = $this->calculator->calculateLinkedPurchaseReturn(
            [
                'subtotal' => 100.00,
                'discount' => 0,
                'vat' => 5.01,
                'vat_type' => 'percent',
                'vat_percent' => 5,
            ],
            [
                ['qty' => 1, 'unit_cost' => 100.00],
            ],
            previousReturnedSubtotal: 0,
            previousReturnedDiscount: 0,
            previousReturnedVat: 0
        );

        $this->assertSame(5.01, $result['vat']);
        $this->assertSame(105.01, $result['total']);
    }

    public function test_return_cannot_exceed_remaining_purchase_goods_value(): void
    {
        $this->expectException(ValidationException::class);

        $this->calculator->calculateLinkedPurchaseReturn(
            ['subtotal' => 100, 'discount' => 0, 'vat' => 5],
            [['qty' => 2, 'unit_cost' => 60]],
            previousReturnedSubtotal: 50
        );
    }

    public function test_direct_manual_return_does_not_fabricate_input_vat(): void
    {
        $result = $this->calculator->calculateDirectReturn([
            ['qty' => 2, 'unit_cost' => 12.50],
        ]);

        $this->assertSame(25.0, $result['subtotal']);
        $this->assertSame(0.0, $result['discount']);
        $this->assertSame(0.0, $result['vat']);
        $this->assertSame(25.0, $result['total']);
        $this->assertSame('fixed', $result['vat_type']);
    }
}
