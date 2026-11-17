<?php

namespace App\StorePanel\Services;

use App\StorePanel\Helpers\storeConfigHelper;
use App\Models\StorePanel\CourierService;
use App\Models\StorePanel\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class LoyaltyPointService
{
    private static array $configCache = [];

    public static function config(?int $storeId = null): array
    {
        $storeId ??= storeConfigHelper::storeId();
        $cacheKey = (string) ($storeId ?: 0);

        if (isset(self::$configCache[$cacheKey])) {
            return self::$configCache[$cacheKey];
        }

        $config = [
            'enabled' => true,
            'exchange_rate' => 100.0,
            // Direct StorePanel POS redemption has no minimum by default.
            // The legacy business setting loyalty_point_minimum_point belongs to
            // the customer point-to-wallet conversion flow, not POS purchases.
            'minimum_point' => 0.0,
            'point_value_per_point' => 0.01,
            'redeem_enabled' => true,
            'wallet_transfer_minimum_point' => 0.0,
            'item_purchase_point' => 1.0,
            'daily_coin_limit' => 0.0,
            'allow_negative_point_balance' => false,
            'default_point_applicable' => false,
            'point_per_currency' => 1.0,
            'courier_point_applicable' => false,
            'courier_point_per_currency' => 1.0,
        ];

        if (Schema::hasTable('business_settings')) {
            $settings = DB::table('business_settings')
                ->whereIn('key', [
                    'loyalty_point_status',
                    'loyalty_point_exchange_rate',
                    'loyalty_point_minimum_point',
                    'loyalty_point_item_purchase_point',
                    'daily_coin_limit',
                ])
                ->pluck('value', 'key');

            if ($settings->has('loyalty_point_status')) {
                $config['enabled'] = (string) $settings['loyalty_point_status'] !== '0';
            }

            $exchangeRate = (float) ($settings['loyalty_point_exchange_rate'] ?? 100);
            $config['exchange_rate'] = $exchangeRate > 0 ? $exchangeRate : 100.0;
            $config['point_value_per_point'] = round(1 / $config['exchange_rate'], 6);
            $config['wallet_transfer_minimum_point'] = max(0, (float) ($settings['loyalty_point_minimum_point'] ?? 0));
            // Do not copy the wallet-transfer minimum into StorePanel POS redemption.
            $config['minimum_point'] = 0.0;

            $multiplier = (float) ($settings['loyalty_point_item_purchase_point'] ?? 1);
            $config['item_purchase_point'] = $multiplier > 0 ? $multiplier : 1.0;
            $config['daily_coin_limit'] = max(0, (float) ($settings['daily_coin_limit'] ?? 0));
        }

        // The Admin Panel remains the global master switch. Stores may further disable redemption locally.
        $config['redeem_enabled'] = (bool) $config['enabled'];

        if ($storeId && Schema::hasTable('store_configs')) {
            $columns = array_values(array_filter([
                'point_redeem_enabled',
                'minimum_redeem_point',
                'point_value_per_point',
                'allow_negative_point_balance',
                'default_point_applicable',
                'point_per_currency',
                'courier_point_applicable',
                'courier_point_per_currency',
            ], fn (string $column) => Schema::hasColumn('store_configs', $column)));

            if ($columns) {
                $row = DB::table('store_configs')->where('store_id', $storeId)->first($columns);

                if ($row) {
                    if (property_exists($row, 'point_redeem_enabled')) {
                        $config['redeem_enabled'] = (bool) $config['enabled'] && (bool) $row->point_redeem_enabled;
                    }
                    if (property_exists($row, 'minimum_redeem_point')) {
                        $config['minimum_point'] = max(0, (float) $row->minimum_redeem_point);
                    }
                    if (property_exists($row, 'point_value_per_point') && $row->point_value_per_point !== null) {
                        $valuePerPoint = (float) $row->point_value_per_point;
                        if ($valuePerPoint > 0) {
                            $config['point_value_per_point'] = $valuePerPoint;
                            $config['exchange_rate'] = 1 / $valuePerPoint;
                        }
                    }
                    if (property_exists($row, 'allow_negative_point_balance')) {
                        $config['allow_negative_point_balance'] = (bool) $row->allow_negative_point_balance;
                    }
                    if (property_exists($row, 'default_point_applicable')) {
                        $config['default_point_applicable'] = (bool) $row->default_point_applicable;
                    }
                    if (property_exists($row, 'point_per_currency')) {
                        $config['point_per_currency'] = max(0, (float) $row->point_per_currency);
                    }
                    if (property_exists($row, 'courier_point_applicable')) {
                        $config['courier_point_applicable'] = (bool) $row->courier_point_applicable;
                    }
                    if (property_exists($row, 'courier_point_per_currency')) {
                        $config['courier_point_per_currency'] = max(0, (float) $row->courier_point_per_currency);
                    }
                }
            }
        }

        return self::$configCache[$cacheKey] = $config;
    }

    public static function clearConfigCache(): void
    {
        self::$configCache = [];
    }

    public static function productUnitPoints(object $product, ?float $unitPrice = null, ?int $storeId = null): float
    {
        $config = self::config($storeId);

        if (!$config['enabled']) {
            return 0.0;
        }

        $explicitPoints = Schema::hasColumn('items', 'point')
            ? max(0, (float) ($product->point ?? 0))
            : 0.0;

        // Older products were configured in the legacy `coin` field. Treat
        // that stored value as Point until the product is next saved through
        // the new Point-only form. Never expose or redeem it as a separate coin.
        if ($explicitPoints <= 0 && Schema::hasColumn('items', 'coin')) {
            $explicitPoints = max(0, (float) ($product->coin ?? 0));
        }

        if ($explicitPoints > 0) {
            return round($explicitPoints * max(0, (float) $config['item_purchase_point']), 3);
        }

        if (!$config['default_point_applicable']) {
            return 0.0;
        }

        $price = max(0, (float) ($unitPrice ?? $product->price ?? 0));

        return round($price * max(0, (float) $config['point_per_currency']), 3);
    }

    public static function courierPoints(float $charge, ?CourierService $service = null, ?int $storeId = null): float
    {
        $config = self::config($storeId);

        if (!$config['enabled'] || !$config['courier_point_applicable']) {
            return 0.0;
        }

        $serviceRate = $service && Schema::hasColumn('courier_services', 'point_per_currency')
            ? max(0, (float) ($service->point_per_currency ?? 0))
            : 0.0;

        $rate = $serviceRate > 0 ? $serviceRate : max(0, (float) $config['courier_point_per_currency']);

        return round(max(0, $charge) * $rate, 3);
    }

    public static function capEarned(float $points, ?int $storeId = null): float
    {
        $storeId ??= storeConfigHelper::storeId();
        $config = self::config($storeId);

        if (! $config['enabled']) {
            return 0.0;
        }

        $limit = max(0, (float) ($config['daily_coin_limit'] ?? 0));
        $points = max(0, $points);
        $points = $limit > 0 ? min($points, $limit) : $points;

        return round($points, 3);
    }

    public static function storeBalance(?int $storeId = null): float
    {
        $storeId ??= storeConfigHelper::storeId();

        if (! $storeId || ! Schema::hasTable('stores') || ! Schema::hasColumn('stores', 'coin')) {
            return 0.0;
        }

        return round((float) DB::table('stores')->where('id', $storeId)->value('coin'), 3);
    }

    /**
     * Credit customer points and debit the store reward wallet in one database
     * transaction. If negative reward balance is disabled, the grant is capped
     * by the store's available point wallet balance.
     *
     * @return array{granted: float, customer_balance: float, store_balance: float}
     */
    public static function creditFromStore(
        User|int $user,
        float $points,
        string $reference,
        string $source,
        array $payload = [],
        string $transactionType = 'order_place',
        ?int $storeId = null
    ): array {
        $userId = $user instanceof User ? (int) $user->id : (int) $user;
        $storeId ??= storeConfigHelper::storeId();

        $config = self::config($storeId);

        if (
            ! $userId
            || ! $storeId
            || $points <= 0
            || ! $config['enabled']
        ) {
            return [
                'granted' => 0.0,
                'customer_balance' => self::balance($userId),
                'store_balance' => self::storeBalance($storeId),
            ];
        }

        $allowNegativeBalance = (bool) ($config['allow_negative_point_balance'] ?? false);

        return DB::transaction(function () use ($userId, $storeId, $points, $reference, $source, $payload, $transactionType, $allowNegativeBalance) {
            $store = DB::table('stores')->where('id', $storeId)->lockForUpdate()->first();
            if (! $store) {
                return ['granted' => 0.0, 'customer_balance' => self::balance($userId), 'store_balance' => 0.0];
            }

            $before = round((float) ($store->coin ?? 0), 3);
            $requested = round(max(0, $points), 3);
            $granted = $allowNegativeBalance
                ? $requested
                : round(min($requested, max(0, $before)), 3);
            $after = round($before - $granted, 3);

            if ($granted <= 0) {
                return ['granted' => 0.0, 'customer_balance' => self::balance($userId), 'store_balance' => $before];
            }

            DB::table('stores')->where('id', $storeId)->update(['coin' => $after, 'updated_at' => now()]);

            self::insertStorePointTransaction([
                'store_id' => $storeId,
                'vendor_id' => $store->vendor_id ?? storeConfigHelper::vendorId(),
                'user_id' => $userId,
                'debit' => $granted,
                'credit' => 0,
                'current_coin' => $after,
                'action' => 'shopping_rewards',
                'payload' => array_merge($payload, [
                    'source' => $source,
                    'reference' => $reference,
                    'requested_point' => $requested,
                    'balance_before' => $before,
                    'balance_after' => $after,
                ]),
                'status' => 1,
            ]);

            $customerBalance = self::changeBalance(
                $userId,
                $granted,
                0.0,
                $reference,
                $source,
                array_merge($payload, ['store_id' => $storeId, 'store_point_debit' => $granted]),
                $transactionType
            );

            return [
                'granted' => $granted,
                'customer_balance' => $customerBalance,
                'store_balance' => $after,
            ];
        });
    }

    /** Refund previously issued sale points back to the store wallet. */
    public static function refundToStore(
        float $points,
        string $reference,
        string $source,
        array $payload = [],
        ?int $storeId = null,
        ?int $userId = null
    ): float {
        $storeId ??= storeConfigHelper::storeId();
        $points = round(max(0, $points), 3);

        if (! $storeId || $points <= 0) {
            return self::storeBalance($storeId);
        }

        return DB::transaction(function () use ($points, $reference, $source, $payload, $storeId, $userId) {
            $store = DB::table('stores')->where('id', $storeId)->lockForUpdate()->first();
            if (! $store) {
                return 0.0;
            }

            $before = round((float) ($store->coin ?? 0), 3);
            $after = round($before + $points, 3);
            DB::table('stores')->where('id', $storeId)->update(['coin' => $after, 'updated_at' => now()]);

            self::insertStorePointTransaction([
                'store_id' => $storeId,
                'vendor_id' => $store->vendor_id ?? storeConfigHelper::vendorId(),
                'user_id' => $userId,
                'debit' => 0,
                'credit' => $points,
                'current_coin' => $after,
                'action' => 'shopping_rewards',
                'payload' => array_merge($payload, [
                    'source' => $source,
                    'reference' => $reference,
                    'refund' => true,
                    'balance_before' => $before,
                    'balance_after' => $after,
                ]),
                'status' => 1,
            ]);

            return $after;
        });
    }

    public static function pointsToMoney(float $points, ?int $storeId = null): float
    {
        $rate = max(0.000001, (float) self::config($storeId)['exchange_rate']);

        return round(max(0, $points) / $rate, 2);
    }

    public static function moneyToPoints(float $amount, ?int $storeId = null): float
    {
        $rate = max(0.000001, (float) self::config($storeId)['exchange_rate']);

        return round(max(0, $amount) * $rate, 3);
    }

    public static function maxRedeemablePointsForAmount(float $amount, ?int $storeId = null): float
    {
        $rate = max(0.000001, (float) self::config($storeId)['exchange_rate']);

        // Floor at wallet precision so point value can never exceed payable money.
        return floor(max(0, $amount) * $rate * 1000) / 1000;
    }

    public static function balance(User|int|null $user): float
    {
        $userId = $user instanceof User ? (int) $user->id : (int) ($user ?? 0);

        if (!$userId) {
            return 0.0;
        }

        // users.loyalty_point is the live wallet value used by the main application.
        // Prefer it when available so legacy/imported transaction rows with a stale
        // `balance` snapshot cannot make POS redemption fail for an otherwise valid wallet.
        if (Schema::hasColumn('users', 'loyalty_point')) {
            $wallet = User::query()->whereKey($userId)->value('loyalty_point');
            if ($wallet !== null) {
                return round(max(0, (float) $wallet), 3);
            }
        }

        if (Schema::hasTable('loyalty_point_transactions')) {
            $query = DB::table('loyalty_point_transactions')->where('user_id', $userId);

            if (Schema::hasColumn('loyalty_point_transactions', 'status')) {
                $query->where('status', 1);
            }

            if (Schema::hasColumn('loyalty_point_transactions', 'balance')) {
                $latest = (clone $query)->orderByDesc('id')->value('balance');
                if ($latest !== null) {
                    return round(max(0, (float) $latest), 3);
                }
            }

            $credit = Schema::hasColumn('loyalty_point_transactions', 'credit')
                ? (float) (clone $query)->sum('credit')
                : 0.0;
            $debit = Schema::hasColumn('loyalty_point_transactions', 'debit')
                ? (float) (clone $query)->sum('debit')
                : 0.0;

            if ($credit > 0 || $debit > 0) {
                return round(max(0, $credit - $debit), 3);
            }
        }

        return 0.0;
    }

    public static function credit(
        User|int $user,
        float $points,
        string $reference,
        string $source,
        array $payload = [],
        string $transactionType = 'order_place'
    ): float {
        return self::changeBalance($user, abs($points), 0.0, $reference, $source, $payload, $transactionType);
    }

    public static function debit(
        User|int $user,
        float $points,
        string $reference,
        string $source,
        array $payload = [],
        string $transactionType = 'point_to_wallet'
    ): float {
        return self::changeBalance($user, 0.0, abs($points), $reference, $source, $payload, $transactionType);
    }

    private static function changeBalance(
        User|int $user,
        float $credit,
        float $debit,
        string $reference,
        string $source,
        array $payload,
        string $transactionType
    ): float {
        $userId = $user instanceof User ? (int) $user->id : (int) $user;

        if (!$userId || ($credit <= 0 && $debit <= 0)) {
            return self::balance($userId);
        }

        return DB::transaction(function () use (
            $userId,
            $credit,
            $debit,
            $reference,
            $source,
            $payload,
            $transactionType
        ) {
            // Serialize point changes through the user row so simultaneous POS,
            // restaurant, pharmacy and courier requests cannot overwrite balances.
            $userModel = User::query()->whereKey($userId)->lockForUpdate()->first();
            if (!$userModel) {
                return 0.0;
            }

            $before = self::balance($userId);
            $credit = max(0, $credit);
            $debit = min(max(0, $debit), max(0, $before));
            $after = round(max(0, $before + $credit - $debit), 3);

            if (Schema::hasTable('loyalty_point_transactions')) {
                $row = [
                    'user_id' => $userId,
                    'transaction_id' => (string) Str::uuid(),
                    'credit' => round($credit, 3),
                    'debit' => round($debit, 3),
                    'balance' => $after,
                    'reference' => $reference,
                    'transaction_type' => $transactionType,
                    'currency_code' => storeConfigHelper::currencyCode() ?: 'BDT',
                    'exchange_rate' => 1,
                    'payload' => json_encode(array_merge($payload, [
                        'source' => $source,
                        'balance_before' => $before,
                        'balance_after' => $after,
                    ])),
                    'status' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                $columns = Schema::getColumnListing('loyalty_point_transactions');
                DB::table('loyalty_point_transactions')->insert(array_intersect_key($row, array_flip($columns)));
            }

            if (Schema::hasColumn('users', 'loyalty_point')) {
                $userModel->forceFill(['loyalty_point' => $after])->save();
            }

            return $after;
        });
    }

    private static function insertStorePointTransaction(array $data): void
    {
        if (! Schema::hasTable('store_coin_transactions')) {
            return;
        }

        $row = array_merge($data, [
            'payload' => json_encode($data['payload'] ?? []),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $columns = Schema::getColumnListing('store_coin_transactions');
        DB::table('store_coin_transactions')->insert(array_intersect_key($row, array_flip($columns)));
    }

}
