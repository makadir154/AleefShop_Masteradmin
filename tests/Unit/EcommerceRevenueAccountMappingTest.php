<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\StorePanel\Services\Accounting\AccountingJournalService;
use PHPUnit\Framework\TestCase;

class EcommerceRevenueAccountMappingTest extends TestCase
{
    public function test_pharmacy_store_orders_post_to_pharmacy_revenue_account(): void
    {
        $this->assertSame(
            'SALES-PHARMACY',
            AccountingJournalService::ecommerceRevenueCodeForModuleType('pharmacy')
        );
    }

    public function test_food_and_restaurant_orders_post_to_restaurant_revenue_account(): void
    {
        $this->assertSame(
            'SALES-RESTAURANT',
            AccountingJournalService::ecommerceRevenueCodeForModuleType('food')
        );
        $this->assertSame(
            'SALES-RESTAURANT',
            AccountingJournalService::ecommerceRevenueCodeForModuleType('restaurant')
        );
    }

    public function test_grocery_related_modules_use_existing_grocery_revenue_account(): void
    {
        foreach (['grocery', 'fish_seafood', 'meat', 'vegetables_fruits'] as $moduleType) {
            $this->assertSame(
                'SALES-GROCERY',
                AccountingJournalService::ecommerceRevenueCodeForModuleType($moduleType),
                'Unexpected revenue account for '.$moduleType
            );
        }
    }

    public function test_unmapped_modules_fall_back_to_existing_ecommerce_revenue_account(): void
    {
        $this->assertSame(
            'SALES-ECOMMERCE',
            AccountingJournalService::ecommerceRevenueCodeForModuleType('digital_products')
        );
        $this->assertSame(
            'SALES-ECOMMERCE',
            AccountingJournalService::ecommerceRevenueCodeForModuleType('unknown_module')
        );
    }
}
