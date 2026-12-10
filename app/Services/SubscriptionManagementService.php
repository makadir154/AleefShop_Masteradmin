<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

class SubscriptionManagementService
{
    /**
     * Price a subscription from Master Admin catalogue values only.
     * The engine accepts module add-ons and feature packs as generic component keys;
     * it does not depend on any single business module or module-specific table.
     */
    public function quote(int $planId, array $componentLines, ?string $currencyCode = null): array
    {
        $plan = DB::table('aleefshop_subscription_plan_catalog')
            ->where('id', $planId)->where('is_active', 1)->first();

        if (! $plan) {
            throw ValidationException::withMessages(['plan_id' => 'The selected subscription plan is not active.']);
        }

        $currency = strtoupper(substr($currencyCode ?: (string) $plan->currency_code, 0, 3));
        if ($currency === '') {
            throw ValidationException::withMessages(['currency_code' => 'A billing currency is required.']);
        }

        $lines = [];
        $componentTotal = 0.0;
        foreach ($componentLines as $index => $requested) {
            $key = trim((string) ($requested['component_key'] ?? ''));
            $quantity = max(0, (float) ($requested['quantity'] ?? 1));
            if ($key === '' || $quantity <= 0) {
                throw ValidationException::withMessages(["components.{$index}" => 'Each subscription component requires a key and positive quantity.']);
            }

            $component = DB::table('aleefshop_subscription_component_catalog')
                ->where('component_key', $key)->where('is_active', 1)->first();

            if (! $component) {
                throw ValidationException::withMessages(["components.{$index}.component_key" => "Subscription component '{$key}' is not registered or active."]);
            }

            $componentCurrency = strtoupper((string) ($component->currency_code ?: $currency));
            if ($componentCurrency !== $currency) {
                throw ValidationException::withMessages(["components.{$index}" => 'Component currency must match the subscription currency.']);
            }

            $unitPrice = max(0, (float) $component->default_price);
            $lineTotal = round($unitPrice * $quantity, 4);
            $componentTotal += $lineTotal;
            $lines[] = [
                'component_key' => $key,
                'component_type' => $component->component_type,
                'reference_key' => $component->reference_key,
                'description' => $component->label,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'line_total' => $lineTotal,
                'currency_code' => $currency,
                'configuration' => $requested['configuration'] ?? null,
            ];
        }

        $base = max(0, (float) $plan->base_price);
        $subtotal = round($base + $componentTotal, 4);

        return [
            'plan' => $plan,
            'currency_code' => $currency,
            'base_price' => $base,
            'components_total' => round($componentTotal, 4),
            'subtotal' => $subtotal,
            'lines' => $lines,
            'billing_interval_count' => max(1, (int) $plan->billing_interval_count),
            'billing_interval_unit' => (string) $plan->billing_interval_unit,
        ];
    }

    /**
     * Create a vendor/store/provider subscription with a complete commercial
     * snapshot, itemised component pricing and generic entitlements.
     */
    public function create(array $data): object
    {
        $subjectType = (string) ($data['subject_type'] ?? '');
        if (! in_array($subjectType, ['vendor', 'store', 'provider', 'organization'], true)) {
            throw ValidationException::withMessages(['subject_type' => 'Unsupported subscription subject type.']);
        }

        $subjectId = (int) ($data['subject_id'] ?? 0);
        if ($subjectId <= 0) {
            throw ValidationException::withMessages(['subject_id' => 'A valid subscription subject is required.']);
        }

        $quote = $this->quote((int) ($data['plan_id'] ?? 0), (array) ($data['components'] ?? []), $data['currency_code'] ?? null);
        $now = Carbon::parse($data['starts_at'] ?? now());
        $trialValue = max(0, (int) ($data['trial_duration_value'] ?? $quote['plan']->trial_duration_value));
        $trialUnit = (string) ($data['trial_duration_unit'] ?? $quote['plan']->trial_duration_unit);
        $trialEnd = $trialValue > 0 ? $this->addInterval($now, $trialValue, $trialUnit) : null;
        $intervalCount = $quote['billing_interval_count'];
        $intervalUnit = $quote['billing_interval_unit'];
        $periodStart = $trialEnd ?: $now;
        $periodEnd = $this->addInterval($periodStart, $intervalCount, $intervalUnit);
        $isTrial = $trialEnd !== null && $trialEnd->gt(now());

        return DB::transaction(function () use ($data, $quote, $subjectType, $subjectId, $now, $trialEnd, $periodStart, $periodEnd, $isTrial, $intervalCount, $intervalUnit) {
            $code = 'SUB-' . strtoupper(Str::random(12));
            $subscriptionId = DB::table('aleefshop_subscriptions')->insertGetId([
                'subscription_code' => $code,
                'subject_type' => $subjectType,
                'subject_id' => $subjectId,
                'vendor_id' => (int) ($data['vendor_id'] ?? 0) ?: null,
                'store_id' => (int) ($data['store_id'] ?? 0) ?: null,
                'plan_id' => (int) $quote['plan']->id,
                'status' => $isTrial ? 'trialing' : 'pending_payment',
                'currency_code' => $quote['currency_code'],
                'base_price' => $quote['base_price'],
                'components_total' => $quote['components_total'],
                'discount_total' => 0,
                'tax_total' => 0,
                'grand_total' => $quote['subtotal'],
                'billing_interval_count' => $intervalCount,
                'billing_interval_unit' => $intervalUnit,
                'starts_at' => $now,
                'trial_ends_at' => $trialEnd,
                'current_period_start' => $periodStart,
                'current_period_end' => $periodEnd,
                'next_billing_at' => $isTrial ? $trialEnd : $now,
                'grace_ends_at' => null,
                'auto_renew' => (bool) ($data['auto_renew'] ?? false),
                'terms_snapshot' => json_encode([
                    'plan_code' => $quote['plan']->plan_code,
                    'plan_name' => $quote['plan']->name,
                    'currency_code' => $quote['currency_code'],
                    'base_price' => $quote['base_price'],
                    'components_total' => $quote['components_total'],
                    'grand_total' => $quote['subtotal'],
                    'trial_duration_value' => $trialValue,
                    'trial_duration_unit' => $trialUnit,
                    'billing_interval_count' => $intervalCount,
                    'billing_interval_unit' => $intervalUnit,
                    'lines' => $quote['lines'],
                ]),
                'created_by' => (int) ($data['created_by'] ?? 0) ?: null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Every newly provisioned Store receives the mandatory Main
            // Branch, Main Warehouse and Main Cash Counter capacity from its
            // base subscription. Additional purchased resources increase them.
            $entitlementRows = [];
            foreach ([
                ['branches', 1],
                ['warehouses', 1],
                ['cash_counters', 1],
                ['staff_users', null],
            ] as [$resource, $included]) {
                $entitlementRows['capacity:'.$resource] = [
                    'entitlement_type' => 'capacity',
                    'entitlement_key' => $resource,
                    'is_enabled' => true,
                    'quantity' => $included,
                    'quantity_unit' => 'resources',
                    'configuration' => ['source_component' => 'base_store_plan', 'main_resource_included' => $included],
                ];
            }

            foreach ($quote['lines'] as $line) {
                $item = $line;
                unset($item['reference_key']);
                $item['configuration'] = json_encode(array_filter([
                    'requested_configuration' => $line['configuration'] ?? null,
                    'reference_key' => $line['reference_key'] ?? null,
                ], fn ($value) => $value !== null));

                DB::table('aleefshop_subscription_items')->insert($item + [
                    'subscription_id' => $subscriptionId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                foreach ($this->entitlementsForComponent($line) as $autoEntitlement) {
                    $identity = $autoEntitlement['entitlement_type'].':'.$autoEntitlement['entitlement_key'];
                    if ($autoEntitlement['entitlement_type'] === 'capacity' && isset($entitlementRows[$identity])) {
                        if ($entitlementRows[$identity]['quantity'] !== null) {
                            $entitlementRows[$identity]['quantity'] += (float) $autoEntitlement['quantity'];
                        }
                        $entitlementRows[$identity]['configuration']['additional_quantity'] =
                            (float) ($entitlementRows[$identity]['configuration']['additional_quantity'] ?? 0)
                            + (float) $autoEntitlement['quantity'];
                    } else {
                        $entitlementRows[$identity] = $autoEntitlement;
                    }
                }
            }

            // Explicit contract terms take precedence over component defaults.
            foreach ((array) ($data['entitlements'] ?? []) as $index => $entitlement) {
                $type = trim((string) ($entitlement['entitlement_type'] ?? ''));
                $key = trim((string) ($entitlement['entitlement_key'] ?? ''));
                if ($type === '' || $key === '') {
                    throw ValidationException::withMessages(["entitlements.{$index}" => 'Entitlements require a type and key.']);
                }
                $entitlementRows[$type.':'.$key] = [
                    'entitlement_type' => $type,
                    'entitlement_key' => $key,
                    'is_enabled' => (bool) ($entitlement['is_enabled'] ?? true),
                    'quantity' => isset($entitlement['quantity']) ? (float) $entitlement['quantity'] : null,
                    'quantity_unit' => $entitlement['quantity_unit'] ?? null,
                    'configuration' => $entitlement['configuration'] ?? null,
                ];
            }

            foreach ($entitlementRows as $entitlement) {
                DB::table('aleefshop_subscription_entitlements')->insert([
                    'subscription_id' => $subscriptionId,
                    'entitlement_type' => $entitlement['entitlement_type'],
                    'entitlement_key' => $entitlement['entitlement_key'],
                    'is_enabled' => (bool) ($entitlement['is_enabled'] ?? true),
                    'quantity' => $entitlement['quantity'] ?? null,
                    'quantity_unit' => $entitlement['quantity_unit'] ?? null,
                    'configuration' => isset($entitlement['configuration']) ? json_encode($entitlement['configuration']) : null,
                    'effective_at' => $now,
                    'expires_at' => $periodEnd,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $this->event($subscriptionId, 'subscription_created', null, $isTrial ? 'trialing' : 'pending_payment', 'admin', $data['created_by'] ?? null, 'Subscription created from independent catalogue.');
            if (! $isTrial) {
                $invoiceId = DB::table('aleefshop_subscription_invoices')->insertGetId([
                    'subscription_id' => $subscriptionId,
                    'invoice_no' => 'SIN-' . strtoupper(Str::random(14)),
                    'status' => 'pending',
                    'currency_code' => $quote['currency_code'],
                    'subtotal' => $quote['subtotal'],
                    'discount_total' => 0,
                    'tax_total' => 0,
                    'grand_total' => $quote['subtotal'],
                    'period_start' => $periodStart,
                    'period_end' => $periodEnd,
                    'due_at' => $now,
                    'idempotency_key' => 'subscription:' . $subscriptionId . ':initial-invoice',
                    'snapshot' => json_encode($quote),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                foreach ($quote['lines'] as $line) {
                    DB::table('aleefshop_subscription_invoice_lines')->insert([
                        'invoice_id' => $invoiceId,
                        'component_key' => $line['component_key'],
                        'description' => $line['description'],
                        'quantity' => $line['quantity'],
                        'unit_price' => $line['unit_price'],
                        'line_total' => $line['line_total'],
                        'metadata' => json_encode($line['configuration'] ?? []),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            return DB::table('aleefshop_subscriptions')->where('id', $subscriptionId)->first();
        });
    }

    /**
     * Purchased add-ons grant their mapped module/feature/service-mode
     * entitlement automatically. Capacity line quantities represent extra
     * resources beyond the mandatory Main Branch/Warehouse/Cash Counter.
     */
    private function entitlementsForComponent(array $line): array
    {
        $type = (string) ($line['component_type'] ?? '');
        $reference = trim((string) ($line['reference_key'] ?? ''));
        if ($reference === '') {
            return [];
        }

        if ($type === 'module_addon') {
            return [[
                'entitlement_type' => 'module',
                'entitlement_key' => $reference,
                'is_enabled' => true,
                'quantity' => null,
                'configuration' => ['source_component' => $line['component_key']],
            ]];
        }

        if ($type === 'feature_pack') {
            $keys = $line['component_key'] === 'feature.po_grn'
                ? ['workflow.purchase_orders', 'workflow.grn']
                : [$reference];

            return array_map(fn ($key) => [
                'entitlement_type' => 'feature',
                'entitlement_key' => $key,
                'is_enabled' => true,
                'quantity' => null,
                'configuration' => ['source_component' => $line['component_key']],
            ], $keys);
        }

        if ($type === 'capacity_upgrade') {
            $resource = str_starts_with($reference, 'capacity.')
                ? substr($reference, strlen('capacity.'))
                : $reference;
            return [[
                'entitlement_type' => 'capacity',
                'entitlement_key' => $resource,
                'is_enabled' => true,
                'quantity' => (float) $line['quantity'],
                'quantity_unit' => 'additional_resources',
                'configuration' => [
                    'source_component' => $line['component_key'],
                    'additional_quantity' => (float) $line['quantity'],
                    'main_resource_included_by_base_plan' => in_array($resource, ['branches', 'warehouses', 'cash_counters'], true),
                ],
            ]];
        }

        if ($type === 'service_mode') {
            $key = str_starts_with($reference, 'commerce.service_mode.')
                ? substr($reference, strlen('commerce.service_mode.'))
                : $reference;

            return [[
                'entitlement_type' => 'service_mode',
                'entitlement_key' => $key,
                'is_enabled' => true,
                'quantity' => null,
                'configuration' => ['source_component' => $line['component_key']],
            ]];
        }

        return [];
    }

    public function effectiveEntitlements(int $subscriptionId): array
    {
        $subscription = DB::table('aleefshop_subscriptions')->where('id', $subscriptionId)->first();
        if (! $subscription || ! in_array($subscription->status, ['trialing', 'active'], true)) {
            return [];
        }

        $now = now();
        if ($subscription->current_period_end && Carbon::parse($subscription->current_period_end)->lt($now)) {
            return [];
        }

        return DB::table('aleefshop_subscription_entitlements')
            ->where('subscription_id', $subscriptionId)
            ->where(function ($q) use ($now) {
                $q->whereNull('effective_at')->orWhere('effective_at', '<=', $now);
            })
            ->where(function ($q) use ($now) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>=', $now);
            })
            ->orderBy('entitlement_type')->orderBy('entitlement_key')
            ->get()->mapWithKeys(fn ($row) => [
                $row->entitlement_type . ':' . $row->entitlement_key => [
                    'is_enabled' => (bool) $row->is_enabled,
                    'quantity' => $row->quantity,
                    'quantity_unit' => $row->quantity_unit,
                    'configuration' => $row->configuration ? json_decode($row->configuration, true) : null,
                ],
            ])->all();
    }

    public function markInvoicePaid(int $invoiceId, string $provider, ?string $externalReference = null, array $response = []): void
    {
        DB::transaction(function () use ($invoiceId, $provider, $externalReference, $response) {
            $invoice = DB::table('aleefshop_subscription_invoices')->where('id', $invoiceId)->lockForUpdate()->first();
            if (! $invoice) {
                throw ValidationException::withMessages(['invoice_id' => 'Subscription invoice not found.']);
            }
            if ($invoice->status === 'paid') {
                return;
            }

            DB::table('aleefshop_subscription_invoices')->where('id', $invoiceId)->update([
                'status' => 'paid', 'paid_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('aleefshop_subscription_billing_attempts')->insert([
                'invoice_id' => $invoiceId,
                'attempt_no' => (int) DB::table('aleefshop_subscription_billing_attempts')->where('invoice_id', $invoiceId)->max('attempt_no') + 1,
                'provider' => $provider,
                'external_reference' => $externalReference,
                'status' => 'success',
                'request_snapshot' => json_encode(['invoice_id' => $invoiceId]),
                'response_snapshot' => json_encode($response),
                'attempted_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $subscription = DB::table('aleefshop_subscriptions')->where('id', $invoice->subscription_id)->lockForUpdate()->first();
            if ($subscription && in_array($subscription->status, ['pending_payment', 'past_due'], true)) {
                DB::table('aleefshop_subscriptions')->where('id', $subscription->id)->update([
                    'status' => 'active',
                    'grace_ends_at' => null,
                    'updated_at' => now(),
                ]);
                $this->event((int) $subscription->id, 'subscription_payment_received', $subscription->status, 'active', 'system', null, 'Subscription invoice was paid.');
            }
        });
    }

    public function suspend(int $subscriptionId, string $reason, string $actorType = 'admin', ?int $actorId = null): void
    {
        DB::transaction(function () use ($subscriptionId, $reason, $actorType, $actorId) {
            $subscription = DB::table('aleefshop_subscriptions')->where('id', $subscriptionId)->lockForUpdate()->first();
            if (! $subscription) {
                throw ValidationException::withMessages(['subscription_id' => 'Subscription not found.']);
            }
            if (in_array($subscription->status, ['cancelled', 'expired'], true)) {
                throw ValidationException::withMessages(['subscription_id' => 'A cancelled or expired subscription cannot be suspended.']);
            }
            DB::table('aleefshop_subscriptions')->where('id', $subscriptionId)->update([
                'status' => 'suspended', 'suspended_at' => now(), 'updated_at' => now(),
            ]);
            $this->event($subscriptionId, 'subscription_suspended', $subscription->status, 'suspended', $actorType, $actorId, $reason);
        });
    }

    private function addInterval(Carbon $date, int $value, string $unit): Carbon
    {
        return match ($unit) {
            'day', 'days' => $date->copy()->addDays($value),
            'week', 'weeks' => $date->copy()->addWeeks($value),
            'year', 'years' => $date->copy()->addYears($value),
            default => $date->copy()->addMonths($value),
        };
    }

    private function event(int $id, string $key, ?string $from, ?string $to, string $actorType, ?int $actorId, string $reason): void
    {
        DB::table('aleefshop_subscription_events')->insert([
            'subscription_id' => $id,
            'event_key' => $key,
            'status_from' => $from,
            'status_to' => $to,
            'actor_type' => $actorType,
            'actor_id' => $actorId,
            'reason' => $reason,
            'snapshot' => json_encode(['occurred_at' => now()->toISOString()]),
            'occurred_at' => now(),
        ]);
    }
}
