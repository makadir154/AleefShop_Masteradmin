# AleefShop Commercial Agreement Engine

Status: design and additive schema foundation committed to the development branch.
Reference review date: 10 December 2026.

## 1. What to reuse from 6amMart

The official 6amMart V4.3 release (2 December 2026) introduced multi-store vendor management and states that Admin can view/change each Store's Business Plan separately; an individual Store can have its own subscription plan and commission settings. This is the most relevant concept for AleefShop: commercial terms should be assigned at the Store level, not assumed to be one global contract for every Store owned by a Vendor.

The 6amMart V2.8 subscription release (9 April 2025) introduced Admin-created subscription packages with configurable price, validity, feature availability, maximum order/product limits, active status, subscriber list, dynamic free-trial duration, deadline warnings and refund restrictions. Those are useful package lifecycle ideas to retain.

## 2. What AleefShop must not copy unchanged

The legacy 6amMart Vendor subscription flow treats `store_business_model` as a choice between `commission` and `subscription`. The current legacy Vendor Panel logic also presents a Commission Base plan as an alternative to Subscription and can switch a subscribed Store to commission mode. This exclusivity does not meet AleefShop's requirement.

AleefShop must not use one enum/column to represent every commercial deal. A single active agreement must support any combination of charges:
- recurring Platform / POS / System Subscription only;
- per-order commission only;
- Subscription plus per-order commission;
- platform usage fees plus order commission;
- B2B or Stock Partner platform fees/commissions;
- optional additional charge components registered by the Master Admin.

The agreement, not a global Store business-model flag, is the authority for the commercial terms. Keep legacy columns and transactions for backward compatibility during migration; do not abruptly change their meaning.

## 3. Master Admin agreement builder

The Global Super Admin should be able to:
1. Select a reusable Subscription Package template or create a private custom offer.
2. Assign that offer to a Vendor (all current/future Stores if explicitly selected), one Store, Seller or Service Provider.
3. Choose one or more enabled charge components. Each charge line independently sets formula (percentage, flat, fixed or credit), amount, currency, basis (order, item, booking, shipment, month, billing period, campaign or event), trigger, target scope, effective dates, minimum/maximum and stacking behavior.
4. Set the recurring subscription period and validity independently (for example 1, 3, 6 or 12 months, or a custom duration supported by the billing scheduler).
5. Set free practice/trial duration in days, weeks or months, exact start/end date, grace period and which charge components are waived during that trial. Default policy: a free subscription period waives the recurring subscription charge only; order commission remains payable unless the agreement explicitly waives it too.
6. Attach any allowed canonical business module, registered capability/feature, Store button permission, service mode and capacity quota.
7. Configure renewal, cancellation, downgrade, expiry, warning and refund/credit adjustment policies.
8. Preview the effective Store/Vendor price and entitlement summary before issuing the offer.
9. Submit for approval where required, send to the counterparty for acceptance, activate only after the required approvals/acceptance, and preserve the accepted terms as a versioned snapshot.

The existing Basic / Business / Enterprise labels can be supplied as starter templates, not hard-coded commercial logic. Master Admin should be able to rename, add, archive or reorder plan labels and define prices/periods without a code release.

## 4. Agreement scope and precedence

Support these assignment scopes:
- Store-specific: applies only to the selected Store.
- Vendor-wide: applies to all selected current Stores and, only when checked, future Stores.
- Seller / Service Provider: applies to the relevant registered business entity where the domain supports that identity.

When both Vendor-wide and Store-specific agreements exist, the Store-specific agreement wins for that Store for overlapping charge/entitlement keys. Do not silently add both versions of the same commission unless the agreement explicitly marks the charges as stackable. If there is no private agreement, use the assigned approved package/template. Geographic, module, platform and subscription denials remain authoritative and cannot be overridden by the commercial agreement.

## 5. Module, feature and button entitlement rules

Entitlements are stored as typed registry keys:
- module: one of the canonical business module identifiers;
- feature/capability: an existing registered platform or business capability;
- button: a presentation permission bound to an implemented feature/capability;
- capacity: numeric quotas (branches, warehouses, cash counters, staff seats, etc.);
- service_mode: Zone, Nearby Zones or Global, subject to the three-mode coverage policy.

The UI should generate toggles from the registered catalogue and the selected agreement. Master Admin may switch registered modules/features/buttons on or off for each agreement and set quotas. A database toggle cannot invent a new executable feature or unknown button: a new capability must first be registered and implemented in the application, then it becomes configurable in the Admin catalogue. This prevents visible but non-functional controls and avoids unsafe dynamic code execution.

## 6. Contract lifecycle and immutability

Lifecycle:
`draft -> offered -> accepted -> active -> expired / cancelled / suspended -> superseded`

A counterparty may accept or reject an offer. Amendments to an accepted/active agreement create a new version and preserve the prior accepted snapshot. Do not rewrite historical invoices, assessed commissions or accepted terms when a reusable package template changes. Log each status transition and material term edit with actor, reason, timestamp and before/after snapshot.

## 7. Commission assessment and accounting

- Commission rules are evaluated using explicit target specificity and priority.
- Define the commissionable base per charge line (for example eligible product subtotal, net paid amount or another approved base); tax, shipping, tips, discounts and refunds are included/excluded only as the agreement says.
- Configure the event that triggers assessment (e.g. order completed/settled or booking completed).
- Create one idempotent assessment per source event and charge line. A retry must not create a duplicate fee.
- Refunds, cancellations and chargebacks create exact reversals linked to the original assessment; do not delete the original row.
- Assessment and contract screens do not post directly to Wallet. Finance settlement posts through the authoritative accounting ledger, creates Seller payable / Platform receivable and supports reconciliation and statements.
- Each money record stores currency and applicable FX snapshot; do not aggregate currencies as if they were the same.

## 8. Existing schema foundation added

Migration `2026_12_10_000004_create_commercial_agreement_engine.php` adds:
- `aleefshop_commercial_charge_types`: extensible charge-type catalogue with default entries.
- `aleefshop_commercial_agreements`: party-specific, scoped and versioned agreement header with trial/term/acceptance dates.
- `aleefshop_commercial_agreement_charges`: multiple independent charge lines on one agreement.
- `aleefshop_commercial_agreement_entitlements`: per-agreement module/feature/button/capacity/service-mode grants.
- `aleefshop_commercial_agreement_events`: agreement lifecycle and audit history.

The migration is additive and intentionally retains records on rollback. It does not yet, by itself, complete the Admin UI, Vendor acceptance UI, entitlement resolver, billing scheduler, commission assessment processor, finance posting or integration tests. These must be implemented and verified before the new agreement engine is used for live billing.

## 9. Release gates

Before production activation:
- test Vendor-wide and Store-specific precedence for multiple Stores under one Vendor;
- verify single charge vs combined charges and no accidental double stacking;
- test trial waivers independently for subscription and commission;
- test one-off duration changes, renewal, expiry and grace period;
- verify feature/button denial at every hierarchy scope;
- verify accepted agreement snapshot immutability and amendment acceptance;
- run duplicate-event, concurrent order, refund and chargeback tests;
- reconcile assessed fees, seller payable and platform receivable with Finance;
- keep legacy subscription data readable and provide a tested cutover/rollback plan.


## 10. First operational UI and resolution layer added (development branch)

- Master Admin Agreement Builder is exposed under `admin.business-settings.commercial-agreements.index` and linked from the Subscription & Platform Revenue workspace.
- The Builder creates a Draft for a Vendor-wide agreement (all current/future Stores explicitly selected) or one Store-specific agreement. It supports multiple charge lines in one agreement, negotiated terms, trial duration/waiver, service-mode/module/feature/button entitlements and capacity quotas.
- Capacity resources are now sourced from `aleefshop_capacity_resource_registry`, not hard-coded in the form. Default registry rows include branches, warehouses, cash counters and staff seats; Master Admin registry management UI remains a follow-on task.
- Master Admin can issue an Offer from a Draft. Issuing the Offer stores a terms snapshot. The Vendor Panel has an Agreement Inbox and can accept/reject only an offer belonging to the authenticated Vendor account. Acceptance records the terms snapshot hash, actor, IP and user-agent; Master Admin activation is a separate step.
- `CommercialAgreementResolver` resolves active Vendor-wide and Store-specific terms. Vendor-wide charges/entitlements are inherited; a Store-specific matching charge overrides the inherited line unless both lines explicitly allow stacking. Store-specific entitlement values override the Vendor-wide value for the same typed key.
- Feature and module toggles are generated from active registered capability/module catalogue entries. Unknown/unregistered feature or button keys are rejected; a UI checkbox alone cannot create a new executable feature.
- Feature tests cover Vendor-wide inheritance, Store-specific commission override and Store-specific entitlement denial.

These additions do not yet wire the resolver into live order fee assessment, subscription billing scheduler, entitlement enforcement middleware or finance posting. Those are explicit next integration steps. Vendor agreement UI currently supports Vendor and Store counterparties; service providers are represented through their existing Store business record until a dedicated provider principal is confirmed in the domain model.
