<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\CountryTaxPolicyResolver;
use PHPUnit\Framework\TestCase;

class CountryTaxPolicyCalculationTest extends TestCase
{
    private CountryTaxPolicyResolver $resolver;

    protected function setUp(): void
    {
        parent::setUp();
        $this->resolver = new CountryTaxPolicyResolver();
    }

    public function test_exclusive_vat_is_added_after_discount(): void
    {
        $result = $this->resolver->calculateAmounts(
            grossBase: 100.00,
            discount: 20.00,
            rate: 5.0,
            priceMode: 'exclusive',
            rounding: 2
        );

        $this->assertSame(80.0, $result['taxable_base']);
        $this->assertSame(4.0, $result['vat_amount']);
        $this->assertSame(4.0, $result['vat_addition']);
        $this->assertSame(84.0, $result['taxable_base'] + $result['vat_addition']);
    }

    public function test_inclusive_vat_is_extracted_without_increasing_customer_total(): void
    {
        $result = $this->resolver->calculateAmounts(
            grossBase: 105.00,
            discount: 0,
            rate: 5.0,
            priceMode: 'inclusive',
            rounding: 2
        );

        $this->assertSame(105.0, $result['taxable_base']);
        $this->assertSame(5.0, $result['vat_amount']);
        $this->assertSame(0.0, $result['vat_addition']);
    }

    public function test_zero_rate_or_fully_discounted_sale_has_no_vat(): void
    {
        $zeroRate = $this->resolver->calculateAmounts(100, 0, 0, 'exclusive', 2);
        $fullyDiscounted = $this->resolver->calculateAmounts(100, 100, 5, 'exclusive', 2);

        $this->assertSame(0.0, $zeroRate['vat_amount']);
        $this->assertSame(0.0, $zeroRate['vat_addition']);
        $this->assertSame(0.0, $fullyDiscounted['taxable_base']);
        $this->assertSame(0.0, $fullyDiscounted['vat_amount']);
    }

    public function test_rounding_precision_is_clamped_and_applied(): void
    {
        $result = $this->resolver->calculateAmounts(
            grossBase: 10.00,
            discount: 0,
            rate: 7.25,
            priceMode: 'exclusive',
            rounding: 1
        );

        $this->assertSame(0.7, $result['vat_amount']);
        $this->assertSame(0.7, $result['vat_addition']);
    }

    public function test_invalid_price_mode_fails_closed_to_exclusive_calculation(): void
    {
        $result = $this->resolver->calculateAmounts(
            grossBase: 100.00,
            discount: 0,
            rate: 5.0,
            priceMode: 'invalid',
            rounding: 2
        );

        $this->assertSame(5.0, $result['vat_amount']);
        $this->assertSame(5.0, $result['vat_addition']);
    }
}
