<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\CommercialAgreementResolver;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CommercialAgreementResolverTest extends TestCase
{
    use DatabaseTransactions;

    public function test_store_specific_charge_overrides_vendor_default_without_removing_other_vendor_charges(): void
    {
        [$vendorId, $storeId] = $this->createStoreFixture();
        $vendorAgreement = $this->createAgreement($vendorId, $storeId, 'vendor', $vendorId, null, true);
        $storeAgreement = $this->createAgreement($vendorId, $storeId, 'store', $storeId, $storeId, false);

        $this->createCharge($vendorAgreement, 'order_commission', '5.0000', 'per_order');
        $this->createCharge($vendorAgreement, 'store_subscription', '50.0000', 'per_billing_period');
        $this->createCharge($storeAgreement, 'order_commission', '3.0000', 'per_order');

        $resolved = app(CommercialAgreementResolver::class)->resolveForStore($storeId);
        $commission = $resolved['charges']->where('charge_key', 'order_commission')->values();
        $subscription = $resolved['charges']->where('charge_key', 'store_subscription')->values();

        $this->assertCount(1, $commission);
        $this->assertSame('3.0000', (string) $commission->first()->amount);
        $this->assertCount(1, $subscription);
        $this->assertSame('50.0000', (string) $subscription->first()->amount);
    }

    public function test_vendor_wide_entitlement_is_inherited_and_store_specific_denial_overrides_it(): void
    {
        [$vendorId, $storeId] = $this->createStoreFixture();
        $vendorAgreement = $this->createAgreement($vendorId, $storeId, 'vendor', $vendorId, null, true);
        $storeAgreement = $this->createAgreement($vendorId, $storeId, 'store', $storeId, $storeId, false);

        $this->createEntitlement($vendorAgreement, 'service_mode', 'global', true);
        $this->createEntitlement($vendorAgreement, 'feature', 'workflow.grn', true);
        $this->createEntitlement($storeAgreement, 'feature', 'workflow.grn', false);

        $resolved = app(CommercialAgreementResolver::class)->resolveForStore($storeId);
        $entitlements = $resolved['entitlements']->keyBy(fn ($row) => $row->entitlement_type.':'.$row->entitlement_key);

        $this->assertTrue((bool) $entitlements['service_mode:global']->is_enabled);
        $this->assertFalse((bool) $entitlements['feature:workflow.grn']->is_enabled);
    }

    private function createStoreFixture(): array
    {
        $suffix = Str::lower(Str::random(8));
        $moduleId = DB::table('modules')->insertGetId([
            'module_name' => 'Agreement CI '.$suffix,
            'module_type' => 'grocery',
            'status' => 1,
            'stores_count' => 0,
            'theme_id' => 1,
            'all_zone_service' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $vendorId = DB::table('vendors')->insertGetId([
            'f_name' => 'Agreement',
            'l_name' => $suffix,
            'phone' => '971'.random_int(1000000000, 9999999999),
            'email' => 'agreement-'.$suffix.'@example.test',
            'password' => bcrypt('test-only-password'),
            'status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $storeId = DB::table('stores')->insertGetId([
            'name' => 'Agreement Store '.$suffix,
            'phone' => '971'.random_int(1000000000, 9999999999),
            'email' => 'agreement-store-'.$suffix.'@example.test',
            'vendor_id' => $vendorId,
            'module_id' => $moduleId,
            'country_code' => 'AE',
            'currency_code' => 'AED',
            'status' => 1,
            'active' => 1,
            'off_day' => ' ',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [(int) $vendorId, (int) $storeId];
    }

    private function createAgreement(int $vendorId, int $storeId, string $type, int $partyId, ?int $specificStoreId, bool $allStores): int
    {
        return (int) DB::table('aleefshop_commercial_agreements')->insertGetId([
            'agreement_code' => 'TEST-'.Str::upper(Str::random(10)),
            'agreement_name' => 'Agreement Resolver Test',
            'party_type' => $type,
            'party_id' => $partyId,
            'vendor_id' => $vendorId,
            'store_id' => $specificStoreId,
            'applies_to_all_stores' => $allStores,
            'version_no' => 1,
            'status' => 'active',
            'term_unit' => 'month',
            'billing_interval_unit' => 'month',
            'trial_duration_value' => 0,
            'trial_duration_unit' => 'day',
            'trial_waived_charge_keys' => '[]',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createCharge(int $agreementId, string $key, string $amount, string $basis): void
    {
        DB::table('aleefshop_commercial_agreement_charges')->insert([
            'agreement_id' => $agreementId,
            'charge_key' => $key,
            'is_enabled' => true,
            'calculation_type' => 'flat',
            'amount' => $amount,
            'charge_basis' => $basis,
            'target_type' => 'global',
            'target_id' => 0,
            'priority' => 100,
            'stackable' => false,
            'waive_during_trial' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createEntitlement(int $agreementId, string $type, string $key, bool $enabled): void
    {
        DB::table('aleefshop_commercial_agreement_entitlements')->insert([
            'agreement_id' => $agreementId,
            'entitlement_type' => $type,
            'entitlement_key' => $key,
            'is_enabled' => $enabled,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
