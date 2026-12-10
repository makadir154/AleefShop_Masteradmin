<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class PromotionCreditWalletService
{
    /**
     * Call only after the payment provider has verified successful settlement.
     * Promotion Credits are purchased marketing credits, separate from loyalty,
     * action, Pro progression, cash and wallet balances.
     */
    public function creditPurchase(
        string $ownerType,
        int $ownerId,
        float $credits,
        string $paymentReference,
        ?int $packageId = null,
        ?int $actorId = null,
        ?\DateTimeInterface $expiresAt = null
    ): object {
        $this->validateOwnerAndCredits($ownerType, $ownerId, $credits);
        if (trim($paymentReference) === '') {
            throw ValidationException::withMessages([
                'payment_reference' => 'A verified payment reference is required before Promotion Credits can be released.',
            ]);
        }

        return $this->credit(
            $ownerType,
            $ownerId,
            $credits,
            'purchase:'.$ownerType.':'.$ownerId.':'.$paymentReference,
            'purchase',
            'credit_purchase',
            'aleefshop_promotion_credit_packages',
            $packageId,
            $paymentReference,
            $actorId,
            $expiresAt,
            ['package_id' => $packageId, 'settlement_verified_by_caller' => true]
        );
    }

    public function spend(
        string $ownerType,
        int $ownerId,
        float $credits,
        string $sourceKey,
        string $campaignType,
        string $referenceType,
        int $referenceId,
        ?int $actorId = null,
        array $metadata = []
    ): object {
        $this->validateOwnerAndCredits($ownerType, $ownerId, $credits);
        if (trim($sourceKey) === '' || strlen($sourceKey) > 160 || trim($campaignType) === '') {
            throw ValidationException::withMessages([
                'source_key' => 'A stable source key and promotion campaign type are required.',
            ]);
        }

        $this->assertSchema();

        return DB::transaction(function () use (
            $ownerType, $ownerId, $credits, $sourceKey, $campaignType,
            $referenceType, $referenceId, $actorId, $metadata
        ) {
            $ledgerKey = 'spend:'.$sourceKey;
            // Serialize all entries for this wallet before checking the idempotency key.
            $wallet = $this->lockWallet($ownerType, $ownerId);
            $existing = DB::table('aleefshop_promotion_credit_ledger')
                ->where('source_key', $ledgerKey)->first();
            if ($existing) {
                return $existing;
            }
            $available = (float) $wallet->available_credits;
            if ($available + 0.0000001 < $credits) {
                throw ValidationException::withMessages([
                    'promotion_credits' => 'Insufficient Promotion Credits. Purchase additional credits before starting this boost.',
                ]);
            }

            $newBalance = round($available - $credits, 4);
            DB::table('aleefshop_promotion_credit_wallets')->where('id', $wallet->id)->update([
                'available_credits' => $newBalance,
                'lifetime_spent' => round((float) $wallet->lifetime_spent + $credits, 4),
                'updated_at' => now(),
            ]);

            $id = DB::table('aleefshop_promotion_credit_ledger')->insertGetId([
                'source_key' => $ledgerKey,
                'owner_type' => $ownerType,
                'owner_id' => $ownerId,
                'entry_type' => 'spend',
                'credits_delta' => -abs($credits),
                'balance_after' => $newBalance,
                'revenue_stream' => match ($campaignType) {
                    'product' => 'product_boost',
                    'store_feature' => 'store_feature_boost',
                    'ads' => 'ads_boost',
                    'social' => 'social_boost',
                    'affiliate_reach' => 'affiliate_reach_boost',
                    default => 'promotion_boost',
                },
                'campaign_type' => $campaignType,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'status' => 'posted',
                'metadata' => json_encode($metadata),
                'created_by' => $actorId,
                'created_at' => now(),
            ]);

            return DB::table('aleefshop_promotion_credit_ledger')->where('id', $id)->first();
        }, 3);
    }

    public function refund(
        string $ownerType,
        int $ownerId,
        float $credits,
        string $sourceKey,
        string $referenceType,
        int $referenceId,
        ?int $actorId = null,
        array $metadata = []
    ): object {
        $this->validateOwnerAndCredits($ownerType, $ownerId, $credits);
        if (trim($sourceKey) === '') {
            throw ValidationException::withMessages([
                'source_key' => 'The original Promotion Credit spend reference is required.',
            ]);
        }

        $this->assertSchema();
        $original = DB::table('aleefshop_promotion_credit_ledger')
            ->where('source_key', 'spend:'.$sourceKey)
            ->where('owner_type', $ownerType)
            ->where('owner_id', $ownerId)
            ->where('entry_type', 'spend')
            ->first();

        if (! $original || $credits > abs((float) $original->credits_delta) + 0.0000001) {
            throw ValidationException::withMessages([
                'promotion_credits' => 'A refund cannot exceed the original Promotion Credit spend.',
            ]);
        }

        return $this->credit(
            $ownerType,
            $ownerId,
            $credits,
            'refund:'.$sourceKey,
            'refund',
            null,
            $referenceType,
            $referenceId,
            null,
            $actorId,
            null,
            $metadata + ['original_spend_source_key' => $sourceKey]
        );
    }

    public function balance(string $ownerType, int $ownerId): float
    {
        $this->validateOwnerAndCredits($ownerType, $ownerId, 0.0001);

        return (float) (DB::table('aleefshop_promotion_credit_wallets')
            ->where('owner_type', $ownerType)
            ->where('owner_id', $ownerId)
            ->value('available_credits') ?? 0);
    }

    private function credit(
        string $ownerType,
        int $ownerId,
        float $credits,
        string $sourceKey,
        string $entryType,
        ?string $revenueStream,
        ?string $referenceType,
        ?int $referenceId,
        ?string $paymentReference,
        ?int $actorId,
        ?\DateTimeInterface $expiresAt,
        array $metadata
    ): object {
        $this->assertSchema();

        return DB::transaction(function () use (
            $ownerType, $ownerId, $credits, $sourceKey, $entryType,
            $revenueStream, $referenceType, $referenceId, $paymentReference,
            $actorId, $expiresAt, $metadata
        ) {
            // Serialize all entries for this wallet before checking the idempotency key.
            $wallet = $this->lockWallet($ownerType, $ownerId);
            $existing = DB::table('aleefshop_promotion_credit_ledger')
                ->where('source_key', $sourceKey)->first();
            if ($existing) {
                return $existing;
            }
            $newBalance = round((float) $wallet->available_credits + abs($credits), 4);
            DB::table('aleefshop_promotion_credit_wallets')->where('id', $wallet->id)->update([
                'available_credits' => $newBalance,
                'lifetime_purchased' => round((float) $wallet->lifetime_purchased + ($entryType === 'purchase' ? abs($credits) : 0), 4),
                'updated_at' => now(),
            ]);

            $id = DB::table('aleefshop_promotion_credit_ledger')->insertGetId([
                'source_key' => $sourceKey,
                'owner_type' => $ownerType,
                'owner_id' => $ownerId,
                'entry_type' => $entryType,
                'credits_delta' => abs($credits),
                'balance_after' => $newBalance,
                'revenue_stream' => $revenueStream,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'payment_reference' => $paymentReference,
                'status' => 'posted',
                'expires_at' => $expiresAt?->format('Y-m-d H:i:s'),
                'metadata' => json_encode($metadata),
                'created_by' => $actorId,
                'created_at' => now(),
            ]);

            return DB::table('aleefshop_promotion_credit_ledger')->where('id', $id)->first();
        }, 3);
    }

    private function lockWallet(string $ownerType, int $ownerId): object
    {
        DB::table('aleefshop_promotion_credit_wallets')->insertOrIgnore([
            'owner_type' => $ownerType,
            'owner_id' => $ownerId,
            'available_credits' => 0,
            'lifetime_purchased' => 0,
            'lifetime_spent' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $wallet = DB::table('aleefshop_promotion_credit_wallets')
            ->where('owner_type', $ownerType)
            ->where('owner_id', $ownerId)
            ->lockForUpdate()
            ->first();

        if (! $wallet) {
            throw new \RuntimeException('Unable to create or lock the Promotion Credit wallet.');
        }

        return $wallet;
    }

    private function validateOwnerAndCredits(string $ownerType, int $ownerId, float $credits): void
    {
        if (! in_array($ownerType, ['store', 'vendor', 'customer'], true) || $ownerId < 1 || ! is_finite($credits) || $credits <= 0) {
            throw ValidationException::withMessages([
                'promotion_credits' => 'A valid Promotion Credit owner and positive credit amount are required.',
            ]);
        }
    }

    private function assertSchema(): void
    {
        foreach ([
            'aleefshop_promotion_credit_wallets',
            'aleefshop_promotion_credit_ledger',
        ] as $table) {
            if (! Schema::hasTable($table)) {
                throw new \RuntimeException('Run the Promotion Credit wallet migration first.');
            }
        }
    }
}
