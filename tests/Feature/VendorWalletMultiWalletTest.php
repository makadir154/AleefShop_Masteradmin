<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vendor;
use App\Http\Controllers\Vendor\WalletController;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class VendorWalletMultiWalletTest extends TestCase
{
    use DatabaseTransactions;

    public function test_vendor_wallet_shows_pending_and_held_subwallets_without_mutating_store_main_points(): void
    {
        $suffix = Str::lower(Str::random(8));
        $moduleId = (int) DB::table('modules')->value('id');
        if (! $moduleId) {
            $moduleId = (int) DB::table('modules')->insertGetId([
                'module_name' => 'CI Wallet Module ' . $suffix,
                'module_type' => 'grocery',
                'status' => 1,
                'stores_count' => 0,
                'theme_id' => 1,
                'all_zone_service' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $vendorId = (int) DB::table('vendors')->insertGetId([
            'f_name' => 'CI Multi Wallet',
            'l_name' => 'Vendor',
            'phone' => '971' . random_int(1000000000, 9999999999),
            'email' => 'multi-wallet-' . $suffix . '@example.test',
            'password' => bcrypt('test-only-password'),
            'status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $storeId = (int) DB::table('stores')->insertGetId([
            'name' => 'CI Multi Wallet Store ' . $suffix,
            'phone' => '971' . random_int(1000000000, 9999999999),
            'email' => 'multi-wallet-store-' . $suffix . '@example.test',
            'vendor_id' => $vendorId,
            'module_id' => $moduleId,
            'country_code' => 'AE',
            'currency_code' => 'AED',
            'coin' => 500,
            'status' => 1,
            'active' => 1,
            'off_day' => ' ',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $customer = User::factory()->create();

        $settlementId = (int) DB::table('aleefshop_order_reward_settlements')->insertGetId([
            'source_type' => 'order',
            'source_id' => 991001,
            'store_id' => $storeId,
            'vendor_id' => $vendorId,
            'customer_id' => $customer->id,
            'source_reference' => 'CI-991001',
            'currency_code' => 'AED',
            'status' => 'held',
            'completed_at' => now()->subDays(8),
            'eligible_at' => now()->subDay(),
            'source_snapshot' => json_encode(['order_id' => 991001]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('store_coin_transactions')->insert([
            'store_id' => $storeId,
            'vendor_id' => $vendorId,
            'user_id' => $customer->id,
            'debit' => 35,
            'credit' => 0,
            'current_coin' => 500,
            'action' => 'shopping_rewards',
            'payload' => json_encode(['order_id' => 991001, 'store_id' => $storeId]),
            'status' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('aleefshop_order_reward_entries')->insert([
            'settlement_id' => $settlementId,
            'reward_key' => 'master_admin_commission',
            'beneficiary_type' => 'platform',
            'beneficiary_id' => null,
            'entry_kind' => 'money',
            'amount' => 10,
            'points' => 0,
            'currency_code' => 'AED',
            'status' => 'pending',
            'ledger_table' => null,
            'ledger_id' => null,
            'idempotency_key' => 'ci:vendor-wallet:' . $suffix,
            'payload' => json_encode(['test' => true]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('aleefshop_order_financial_settlements')->insert([
            'order_id' => 991001,
            'vendor_id' => $vendorId,
            'store_id' => $storeId,
            'delivery_man_id' => null,
            'admin_commission_delta' => 10,
            'admin_delivery_charge_delta' => 0,
            'store_earning_delta' => 80,
            'delivery_man_earning_delta' => 5,
            'status' => 'pending',
            'eligible_at' => now()->subDay(),
            'snapshot' => json_encode(['order_id' => 991001]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Auth::guard('vendor')->login(Vendor::query()->findOrFail($vendorId));

        $view = app(WalletController::class)->index();
        $data = $view->getData();

        $this->assertSame(500.0, (float) $data['storePoints']['main_balance']);
        $this->assertSame(35.0, (float) $data['storePoints']['held_debits']);
        $this->assertSame(465.0, (float) $data['storePoints']['projected_available']);
        $this->assertSame('held', $data['storeCoinLedger']->items()[0]->effective_status);
        $this->assertSame('held', $data['rewardBuckets']->first()->effective_status);
        $this->assertSame('held', $data['pendingFinancialByCurrency']->first()->effective_status);
        $this->assertEquals(500.0, (float) DB::table('stores')->where('id', $storeId)->value('coin'));
    }
}
