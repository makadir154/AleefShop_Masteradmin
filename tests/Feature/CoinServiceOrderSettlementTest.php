<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Customer\Coin\TransactionTypeEnum;
use App\Models\User;
use App\Models\LoyaltyPointTransaction;
use App\Models\Store;
use App\Enums\Store\StoreCoinActionEnum;
use App\Services\CoinService;
use App\Services\StoreCoinService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\TestCase;

class CoinServiceOrderSettlementTest extends TestCase
{
    use DatabaseTransactions;

    public function test_order_place_points_remain_pending_even_when_legacy_caller_requests_immediate_credit(): void
    {
        $user = User::factory()->create(['loyalty_point' => 0]);
        $this->enableLoyaltyPoints();

        $storeCoin = Mockery::mock(StoreCoinService::class);
        $storeCoin->shouldReceive('debitPointFromUserAction')
            ->once()
            ->with(Mockery::on(fn ($transaction) => (int) $transaction->status === 0));
        $this->app->instance(StoreCoinService::class, $storeCoin);

        $transaction = app(CoinService::class, [
            'userId' => (int) $user->id,
            'transactionTypeEnum' => TransactionTypeEnum::ORDER_PLACE,
            'payload' => ['order_id' => 901001, 'store_id' => 1],
            // Prove the transaction type itself enforces the seven-day hold.
            'isAccountHit' => true,
        ])->setCoinAmount(25)->createLoyaltyPointTransaction('order_place', 25);

        $this->assertNotFalse($transaction);
        $this->assertSame(0, (int) $transaction->status);
        $this->assertSame(0, (int) $transaction->balance);
        $this->assertSame(0, (int) $user->fresh()->loyalty_point);
    }

    public function test_pending_store_point_debit_is_only_a_display_commitment_until_release(): void
    {
        $customer = User::factory()->create(['loyalty_point' => 0]);
        $suffix = strtolower(bin2hex(random_bytes(4)));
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
            'f_name' => 'CI Wallet',
            'l_name' => 'Vendor',
            'phone' => '880' . random_int(1000000000, 9999999999),
            'email' => 'wallet-' . $suffix . '@example.test',
            'password' => bcrypt('test-only-password'),
            'status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $storeId = (int) DB::table('stores')->insertGetId([
            'name' => 'CI Wallet Store ' . $suffix,
            'phone' => '971' . random_int(1000000000, 9999999999),
            'email' => 'wallet-store-' . $suffix . '@example.test',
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

        $loyalty = new LoyaltyPointTransaction();
        $loyalty->user_id = (int) $customer->id;
        $loyalty->transaction_id = (string) \Illuminate\Support\Str::uuid();
        $loyalty->credit = 35;
        $loyalty->debit = 0;
        $loyalty->balance = 0;
        $loyalty->reference = 'order_place';
        $loyalty->transaction_type = StoreCoinActionEnum::ORDER_PLACE->value;
        $loyalty->payload = ['order_id' => 901002, 'store_id' => $storeId];
        $loyalty->status = 0;
        $loyalty->save();

        $storeCoinEntry = app(StoreCoinService::class)->debitPointFromUserAction($loyalty);

        $this->assertNotFalse($storeCoinEntry);
        $this->assertSame(0, (int) $storeCoinEntry->status);
        $this->assertEquals(35.000, (float) $storeCoinEntry->debit);
        $this->assertEquals(500.000, (float) $storeCoinEntry->current_coin);
        $this->assertEquals(500.000, (float) Store::query()->findOrFail($storeId)->coin);

        $pending = DB::table('store_coin_transactions')
            ->where('store_id', $storeId)
            ->where('status', 0)
            ->sum('debit');

        $this->assertEquals(35.000, (float) $pending);
        $this->assertDatabaseHas('stores', ['id' => $storeId, 'coin' => 500]);
    }

    private function enableLoyaltyPoints(): void
    {
        foreach ([
            'loyalty_point_status' => '1',
            'loyalty_point_exchange_rate' => '100',
            'loyalty_point_item_purchase_point' => '1',
            'daily_coin_limit' => '0',
        ] as $key => $value) {
            DB::table('business_settings')->updateOrInsert(['key' => $key], ['value' => $value]);
        }
    }
}
