<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Customer\Coin\TransactionTypeEnum;
use App\Models\User;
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
