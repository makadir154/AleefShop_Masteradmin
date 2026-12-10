# AleefShop Global Commerce, Service Reach & Revenue Architecture

Status: implementation specification for the development branch
Scope: additive to the existing 6amMart/Mostofa-Adnan platform; preserve legacy Zone operation and existing master records.

## 1. Commerce reach is not the same as geography

The legacy 6amMart Zone is a local delivery/service polygon. It is not AleefShop's global commerce boundary. AleefShop supports three independently entitled and vendor-configurable service modes:

- `zone`: customer delivery/pickup point must be inside the Store's assigned active Zone polygon. Existing Zone-based Store behavior remains backward compatible.
- `nearby`: cross-Zone discovery within the same country, ordered by customer-to-Store distance (nearest first). There is no platform-wide fixed radius. A Store or carrier may configure an optional maximum radius; null means no AleefShop radius cap, not a promise that a carrier can serve every distance. Delivery, pickup or domestic shipping must be supported by the Store and the selected fulfillment provider.
- `global`: global discovery; checkout is permitted only for a destination country explicitly configured by the Store and supported by an active international shipping adapter and a fresh valid carrier quote. Global discovery does not mean every Store ships to every country.

One Store may operate all three modes concurrently. Each mode requires (a) a Master Admin package grant, (b) upper-scope policy permission, and (c) the Store/Vendor Admin's own enablement. A lower scope or Store preference cannot override an upper-scope denial.

## 2. Discovery and checkout algorithm

1. Obtain customer coordinates from the request or saved delivery address. Validate latitude in [-90, 90] and longitude in [-180, 180]. Do not trust client-supplied distance.
2. Resolve requested mode, fulfillment, destination ISO-3166 alpha-2 country and active Store.
3. Resolve effective capability in parent-to-child order: Global -> Country -> State/Province -> City/District -> Zone -> Module -> Store. Any explicit parent denial is final.
4. Check the Store's active subscription, package status, effective service-mode grant and Store Admin preference.
5. For Zone, use the assigned active Zone polygon spatial containment test. A customer outside that polygon cannot discover/order in this mode.
6. For Nearby, calculate Haversine distance from customer to Store GPS. Require same-country local service; enforce optional Store/carrier radius when configured. Sort eligible results by distance ascending. If coordinates are unavailable, use a saved address geocode; if neither exists, do not claim nearest-first ranking.
7. For Global, allow discovery across countries but restrict checkout to the Store's explicit serviceable-country allow-list. Require international shipping enabled, a registered provider adapter, and a valid unexpired quote for the destination.
8. Re-run the same checks during product detail, cart validation and checkout. Discovery visibility is not authorization to place an order.
9. Persist the selected service mode, destination country, fulfillment method, coordinates/address snapshot, coverage decision and shipping quote reference on the order (with appropriate schema fields/migration). Never accept a client-provided distance or shipping fee as authoritative.
10. If a carrier quote expires or coverage changes before payment/order confirmation, refresh/reject the quote and recalculate before committing.

## 3. Seller service-mode administration

The Vendor Admin may enable any combination of Zone, Nearby and Global only when each is granted by the subscription and allowed by upper-scope policies. Global requires destination-country coverage and a live shipping adapter. Nearby requires accurate Store GPS and local fulfillment readiness. Store settings changes must be audited with actor, before/after snapshot and reason.

The Store Coverage Automation Advisor may recommend readiness actions (assign Zone, add GPS, configure radius, connect shipping adapter, add serviceable countries). It must not activate a service, alter a paid plan, or accept an order automatically. Seller approval is required for Store preference changes; Master Admin approval is required for plan/scope changes. This is deterministic rules-based automation until a separately authorized AI provider is integrated.

## 4. Subscription tiers and pricing

Exactly three commercial tiers:
- Basic
- Business
- Enterprise

Billing periods: 1, 3, 6 or 12 months. Master Admin controls each package's price, currency, effective status and optional introductory free period. Free months waive only recurring Base Store Plan charges; per-order commissions, transaction charges, carrier charges and purchased promotion credits remain separate unless a specific published rule explicitly says otherwise.

Price formula:

`Plan Price = Base Store Plan + Module Add-ons + Feature Packs + Capacity Upgrades`

Examples:
- Base Store Plan: configured by Master Admin.
- Module Add-ons: Grocery ERP, Pharmacy ERP, Restaurant ERP and other approved canonical modules.
- Feature Packs: PO/GRN, Offline POS, Advanced Reports and other billable capability bundles.
- Capacity Upgrades: Multi-Branch, Multi-Warehouse, Extra Cash Counter, Extra Staff Seats and other measured capacity limits.

Use existing Subscription Package master records; do not create duplicate packages. Package capability and resource limits remain authoritative. Downgrades must preserve historical data and block only new usage beyond the new entitlement.

## 5. Independent platform revenue streams

The platform may assess multiple independent charges for the same Seller/Store:

1. Per-order commission: percentage or flat; configurable by global, country, seller type, Store, product, category or brand. Support explicit priority, effective dates, conditions and charge basis.
2. Product boosting.
3. Store featured-product boosting.
4. Ads boosting.
5. Social/stream/reach boosting.
6. Pro Account reversal benefit/revenue, only under a separately published and approved rule.
7. B2B Platform Fee and B2B Commission.
8. Stock Partner Platform Fee and Stock Partner Commission.
9. Affiliate product reach/boosting.
10. Other explicitly approved platform revenue streams.

Recurring Subscription is the platform/system/POS/backend/frontend access fee. Per-order commission is a separate transaction charge and remains assessable during a free subscription period. B2B and Stock Partner fees/commissions are separate from ordinary Store subscription and ordinary retail commission.

Revenue rules are assessments, not journal postings. The order/transaction event should create an idempotent assessed-fee record; finance settlement then posts to the immutable financial ledger, supports refunds/reversals, and records seller payable/platform receivable. Never directly alter wallet balances from a revenue-rule screen.

## 6. Boost credit accounting

Boosting purchases create a dedicated purchased-credit liability ledger. Campaign activation consumes credits according to an approved rate card and campaign event. Keep separate:
- purchased credits,
- promotional/free credits,
- reserved credits,
- consumed credits,
- expired credits,
- refunded/reversed credits.

Credits are not cash, wallet balance, loyalty points, Pro bonus points or shopping tender. No cash conversion unless a separate approved financial product is designed.

## 7. Audit, security and operations

- Master Admin owns plan pricing, package grants, revenue rules, rate cards and upper-scope policy.
- Seller Admin owns Store-level service-mode preferences and campaign requests within entitlements.
- Maker-checker and effective dates apply to material pricing, tax, revenue and policy changes.
- Every rule change records actor, reason, before/after values, effective date and audit event.
- Use decimal monetary columns with currency codes; never aggregate different currencies without an explicit FX conversion snapshot.
- Use idempotency keys, unique source-event references, row locks and reversal entries to prevent duplicate commission assessment or settlement.
- Do not call the platform production-ready until migrations, route integration, MariaDB tests, checkout/coverage tests, finance reconciliation and carrier-adapter tests pass.

## 8. Implementation boundary

The development branch already contains the initial three-mode coverage resolver, package service-mode grants, Vendor preference persistence, a deterministic coverage readiness advisor, a shipping adapter contract, an Admin Subscription & Revenue workspace, and revenue rule configuration. This document defines the authoritative end-to-end behavior and identifies remaining integration gates. Existing legacy Zone APIs remain compatible while customer web/mobile clients migrate to the service-mode discovery contract.
