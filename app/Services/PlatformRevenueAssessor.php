<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class PlatformRevenueAssessor
{
    private const SPECIFICITY = [
        'global' => 10,
        'country' => 20,
        'seller_type' => 30,
        'store' => 40,
        'brand' => 50,
        'category' => 60,
        'product' => 70,
    ];

    /**
     * Assess one revenue stream using the most specific matching rule.
     * The unique source key makes retries idempotent. This records an assessment
     * only; it does not debit a Seller wallet or post a finance journal.
     */
    public function assess(
        string $sourceType,
        int $sourceId,
        string $revenueStream,
        float $calculationBase,
        string $currencyCode,
        array $targets,
        ?int $orderId = null,
        ?int $orderDetailId = null,
        array $context = []
    ): ?object {
        if (! Schema::hasTable('aleefshop_platform_revenue_rules')
            || ! Schema::hasTable('aleefshop_platform_revenue_assessments')) {
            throw new \RuntimeException('Run the AleefShop platform revenue migration first.');
        }

        if ($calculationBase < 0 || ! preg_match('/^[A-Z]{3}$/', strtoupper($currencyCode))) {
            throw ValidationException::withMessages([
                'calculation_base' => 'Provide a non-negative calculation base and a valid ISO-4217 currency code.',
            ]);
        }

        $targets = $this->normalizeTargets($targets);
        $candidateRules = DB::table('aleefshop_platform_revenue_rules')
            ->where('revenue_stream', $revenueStream)
            ->where('is_active', 1)
            ->where(function ($query) {
                $query->whereNull('effective_at')->orWhere('effective_at', '<=', now());
            })
            ->where(function ($query) {
                $query->whereNull('expires_at')->orWhere('expires_at', '>=', now());
            })
            ->where(function ($query) use ($targets) {
                $query->where(function ($global) {
                    $global->where('target_type', 'global')->where('target_id', 0);
                });

                foreach ($targets as $type => $id) {
                    $query->orWhere(function ($target) use ($type, $id) {
                        $target->where('target_type', $type)->where('target_id', $id);
                    });
                }
            })
            ->get();

        $rule = $candidateRules
            ->filter(fn ($item) => $this->conditionsMatch($item->conditions, $context))
            ->sort(function ($left, $right) {
                $leftSpecificity = self::SPECIFICITY[$left->target_type] ?? 0;
                $rightSpecificity = self::SPECIFICITY[$right->target_type] ?? 0;

                return ($rightSpecificity <=> $leftSpecificity)
                    ?: ((int) $right->priority <=> (int) $left->priority)
                    ?: ((int) $right->id <=> (int) $left->id);
            })
            ->first();

        if (! $rule) {
            return null;
        }

        $baseCurrency = strtoupper($currencyCode);
        $ruleCurrency = strtoupper((string) ($rule->currency_code ?: $baseCurrency));
        if ($rule->calculation_type === 'flat' && $ruleCurrency !== $baseCurrency) {
            throw ValidationException::withMessages([
                'currency_code' => 'Flat and credit revenue rules must use the assessed transaction currency. Configure currency-specific rules or a conversion before assessment.',
            ]);
        }

        $amount = match ($rule->calculation_type) {
            'percentage' => round($calculationBase * ((float) $rule->amount / 100), 4),
            'flat', 'credits' => round((float) $rule->amount, 4),
            default => throw new \UnexpectedValueException('Unsupported revenue rule calculation type.'),
        };

        $targetType = (string) $rule->target_type;
        $targetId = (int) $rule->target_id;
        $sourceKey = implode(':', [
            strtolower($sourceType),
            $sourceId,
            $orderDetailId ?: 0,
            strtolower($revenueStream),
            $targetType,
            $targetId,
        ]);

        return DB::transaction(function () use (
            $sourceKey, $sourceType, $sourceId, $orderId, $orderDetailId,
            $rule, $revenueStream, $calculationBase, $amount, $baseCurrency,
            $context, $targetType, $targetId
        ) {
            DB::table('aleefshop_platform_revenue_assessments')->insertOrIgnore([
                'source_key' => $sourceKey,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'order_id' => $orderId,
                'order_detail_id' => $orderDetailId,
                'rule_id' => $rule->id,
                'revenue_stream' => $revenueStream,
                'calculation_type' => $rule->calculation_type,
                'calculation_base' => round($calculationBase, 4),
                'rate_or_amount' => (float) $rule->amount,
                'assessed_amount' => $amount,
                // Promotion credits are non-cash platform units, never a wallet currency.
                'currency_code' => $rule->calculation_type === 'credits' ? 'CRD' : $baseCurrency,
                'status' => 'pending',
                'rule_snapshot' => json_encode([
                    'rule_id' => (int) $rule->id,
                    'revenue_stream' => $revenueStream,
                    'target_type' => $targetType,
                    'target_id' => $targetId,
                    'calculation_type' => $rule->calculation_type,
                    'rate_or_amount' => (float) $rule->amount,
                    'rule_currency' => $rule->currency_code,
                    'calculation_base_currency' => $baseCurrency,
                    'assessed_unit' => $rule->calculation_type === 'credits' ? 'promotion_credits' : 'currency',
                    'charge_basis' => $rule->charge_basis,
                    'priority' => (int) $rule->priority,
                    'context' => $context,
                ]),
                'assessed_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return DB::table('aleefshop_platform_revenue_assessments')
                ->where('source_key', $sourceKey)
                ->first();
        });
    }

    /**
     * The order can have global, country, seller-type and store scopes plus
     * item-specific brand/category/product scopes. Most-specific rule wins,
     * so one revenue stream is not accidentally charged multiple times.
     */
    private function normalizeTargets(array $targets): array
    {
        $normalized = ['global' => 0];

        foreach (['country', 'seller_type', 'store', 'brand', 'category', 'product'] as $type) {
            $value = $targets[$type] ?? null;
            if ($value === null || $value === '') {
                continue;
            }

            if ($type === 'seller_type') {
                $normalized[$type] = (int) $value;
            } elseif (is_numeric($value) && (int) $value > 0) {
                $normalized[$type] = (int) $value;
            }
        }

        return $normalized;
    }

    private function conditionsMatch(mixed $rawConditions, array $context): bool
    {
        if (is_array($rawConditions)) {
            $conditions = $rawConditions;
        } elseif (is_string($rawConditions) && trim($rawConditions) !== '') {
            $conditions = json_decode($rawConditions, true);
        } else {
            $conditions = [];
        }

        if (! is_array($conditions) || $conditions === []) {
            return true;
        }

        foreach ($conditions as $key => $expected) {
            if (! array_key_exists($key, $context)) {
                return false;
            }
            $actual = $context[$key];
            if (is_array($expected)) {
                if (! in_array($actual, $expected, true)) {
                    return false;
                }
            } elseif ((string) $actual !== (string) $expected) {
                return false;
            }
        }

        return true;
    }
}
