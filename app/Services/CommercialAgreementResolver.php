<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Resolves active commercial terms for a Store without posting money.
 *
 * A Store-specific agreement overrides a Vendor-wide agreement for matching
 * charge/entitlement keys. Unmatched Vendor-wide terms remain inherited.
 * This resolver is deliberately read-only; Finance posting is a separate step.
 */
class CommercialAgreementResolver
{
    public function resolveForStore(int $storeId): array
    {
        if (! Schema::hasTable('aleefshop_commercial_agreements')
            || ! Schema::hasTable('aleefshop_commercial_agreement_charges')
            || ! Schema::hasTable('aleefshop_commercial_agreement_entitlements')) {
            throw new RuntimeException('Commercial agreement schema is not installed.');
        }

        $store = DB::table('stores')->where('id', $storeId)->first(['id', 'vendor_id']);
        if (! $store) {
            throw new RuntimeException('Store not found.');
        }

        $now = now();
        $agreements = DB::table('aleefshop_commercial_agreements')
            ->where('status', 'active')
            ->where(function ($query) use ($store) {
                $query->where(function ($q) use ($store) {
                    $q->where('party_type', 'vendor')
                        ->where('vendor_id', (int) $store->vendor_id)
                        ->where('applies_to_all_stores', 1);
                })->orWhere(function ($q) use ($store) {
                    $q->where('party_type', 'store')->where('store_id', $store->id);
                });
            })
            ->where(function ($query) use ($now) {
                $query->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            })
            ->where(function ($query) use ($now) {
                $query->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
            })
            ->orderByRaw("CASE WHEN party_type = 'store' THEN 0 ELSE 1 END")
            ->orderByDesc('version_no')->orderByDesc('id')->get();

        $storeAgreementIds = $agreements->where('party_type', 'store')->pluck('id')->all();
        $vendorAgreementIds = $agreements->where('party_type', 'vendor')->pluck('id')->all();
        $allIds = $agreements->pluck('id')->all();

        $chargesByAgreement = $allIds
            ? DB::table('aleefshop_commercial_agreement_charges')
                ->whereIn('agreement_id', $allIds)->where('is_enabled', 1)
                ->where(function ($q) use ($now) {
                    $q->whereNull('effective_at')->orWhere('effective_at', '<=', $now);
                })
                ->where(function ($q) use ($now) {
                    $q->whereNull('expires_at')->orWhere('expires_at', '>=', $now);
                })->orderBy('priority')->orderBy('id')->get()->groupBy('agreement_id')
            : collect();

        $entitlementsByAgreement = $allIds
            ? DB::table('aleefshop_commercial_agreement_entitlements')
                ->whereIn('agreement_id', $allIds)->where(function ($q) use ($now) {
                    $q->whereNull('effective_at')->orWhere('effective_at', '<=', $now);
                })->where(function ($q) use ($now) {
                    $q->whereNull('expires_at')->orWhere('expires_at', '>=', $now);
                })->orderBy('id')->get()->groupBy('agreement_id')
            : collect();

        $charges = [];
        $chargePositions = [];
        $appendCharges = function (array $agreementIds, bool $storeSpecific) use (&$charges, &$chargePositions, $chargesByAgreement) {
            foreach ($agreementIds as $agreementId) {
                foreach ($chargesByAgreement->get($agreementId, collect()) as $charge) {
                    $identity = implode('|', [
                        $charge->charge_key,
                        $charge->target_type,
                        (string) $charge->target_id,
                        $charge->charge_basis,
                    ]);
                    if (isset($chargePositions[$identity])) {
                        $existingIndex = $chargePositions[$identity];
                        $existing = $charges[$existingIndex];
                        // A Store-specific rule replaces an inherited Vendor rule,
                        // unless both parties explicitly opted into fee stacking.
                        if ($storeSpecific && !((bool) $existing->stackable && (bool) $charge->stackable)) {
                            $charges[$existingIndex] = $charge;
                        } elseif ($storeSpecific && (bool) $existing->stackable && (bool) $charge->stackable) {
                            $charges[] = $charge;
                        }
                        continue;
                    }
                    $chargePositions[$identity] = count($charges);
                    $charges[] = $charge;
                }
            }
        };
        // Vendor defaults first; Store-specific terms are applied as overrides.
        $appendCharges($vendorAgreementIds, false);
        $appendCharges($storeAgreementIds, true);

        $entitlements = [];
        foreach ($vendorAgreementIds as $agreementId) {
            foreach ($entitlementsByAgreement->get($agreementId, collect()) as $entitlement) {
                $entitlements[$entitlement->entitlement_type.':'.$entitlement->entitlement_key] = $entitlement;
            }
        }
        foreach ($storeAgreementIds as $agreementId) {
            foreach ($entitlementsByAgreement->get($agreementId, collect()) as $entitlement) {
                $entitlements[$entitlement->entitlement_type.':'.$entitlement->entitlement_key] = $entitlement;
            }
        }

        return [
            'store_id' => (int) $store->id,
            'vendor_id' => (int) $store->vendor_id,
            'agreements' => $agreements->values(),
            'charges' => collect($charges)->values(),
            'entitlements' => collect(array_values($entitlements)),
        ];
    }

    public function isChargeWaivedDuringTrial(object $agreement, string $chargeKey, ?\DateTimeInterface $at = null): bool
    {
        $at = $at ? \\Illuminate\\Support\\Carbon::parse($at) : now();
        if (empty($agreement->trial_starts_at) || empty($agreement->trial_ends_at)) {
            return false;
        }

        if ($at->lt($agreement->trial_starts_at) || $at->gt($agreement->trial_ends_at)) {
            return false;
        }

        $waivedKeys = json_decode((string) ($agreement->trial_waived_charge_keys ?? '[]'), true) ?: [];
        return in_array($chargeKey, $waivedKeys, true);
    }
}
