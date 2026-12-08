# AleefShop Country Governance, Subscription Entitlements & Blind-Close Controls

## Product principles
This is an AleefShop-native design. Do not copy Odoo screens, workflows, names or data model. Existing Mostofa-Adnan Laravel records remain authoritative wherever they already exist.

## Store bootstrap defaults
Every newly provisioned Store must receive exactly one default Main Branch, Main Warehouse and Main Cash Counter. Provisioning must be transactional and idempotent: retries must not create duplicates. Existing Stores require an operator-reviewed backfill; do not silently assign stock or cash history to a guessed branch.

## Hierarchy
Global → Country → State/Province → City/District → Area/Zone → Business Module → Store → Branch → Warehouse / Cash Counter (POS).

A Store may add further branches, warehouses, counters, seats, roles and modules only when the effective subscription entitlement allows it. Store owner/admin is the only actor allowed to request upgrades; subscription approval/payment and entitlement activation are separate auditable events. Hiding a button is UX only: every route and service must check entitlement server-side.

## Cashier shift and blind closing
1. Open shift: actor identity/type, store, branch, counter, register, warehouse, currency, opening float and timestamp are immutable session context.
2. Sale/refund/cash-in/cash-out records must reference that active session and the session's warehouse. Do not accept a warehouse override from browser payload.
3. Cashier submits counted tender totals. Before submit, do not expose expected cash, calculated variance, or system tender totals to cashier.
4. Submission locks the cashier's session. No cashier edits after submission.
5. Finance reviewer with a distinct permission sees expected totals, declared totals and variance. Reviewer can request recount, approve, reject or record an adjustment; every action records actor, time and reason.
6. Only an approved reconciliation can post the settlement to the Store accounting ledger. Posting is idempotent and produces a linked account transaction.
7. Separation of duties: the cashier cannot approve their own reconciliation. A supervisor override requires a reason and separate audit event.

## Country governance
Use existing countries/currencies/languages/zones/modules and VAT configuration. `country_governance_revisions` stores versioned draft/review/approved/published configuration snapshots by section: activation, configuration, currency_fx, language, tax_vat, module_availability. Never overwrite an effective revision; publish a new version with effective time. Currency rates used by orders/rewards/payouts must be snapshotted on the financial transaction.

## Subscription entitlement registry
`store_feature_entitlements` is the effective feature/limit registry, not a replacement for existing SubscriptionPackage/StoreSubscription billing records. Subscription service resolves the current package + approved add-ons into entitlements. Feature keys are stable machine identifiers (e.g. `branch.max`, `warehouse.max`, `cash_counter.max`, `user_seat.max`, `module.grocery`, `pos.blind_close`, `inventory.multi_location`). UI buttons are generated from a capability registry, but server middleware/services enforce each entitlement.

## Audit
`aleefshop_audit_events` is append-only evidence for governance, access changes, branch/counter lifecycle, shift actions, reconciliation, subscription entitlement and financial postings. Do not update/delete audit rows in application workflows. Restrict access by role and scope; mask secrets and personal data.

## Migration boundary
The accompanying migration adds persistence structures only. It does not yet implement Store bootstrap listeners, CRUD screens, country approval services, subscription resolver, blind-close endpoints, accounting posting or POS inventory deduction. Those require separate service/controller/policy changes and integration tests before production enablement.
