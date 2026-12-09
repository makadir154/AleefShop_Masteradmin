# AleefShop Store Workspace

## Existing authoritative records
- Store identity and business category: existing `stores` table.
- Country / Zone / Module relationship: existing `countries`, `zones`, `modules` tables and existing Store foreign-key/code columns.
- Subscription state and plan: existing `store_subscriptions` and `subscription_packages` tables.
- Branches and Cash Counters: additive AleefShop physical-location tables introduced in migration `2026_12_09_000001_create_store_branches_and_cash_counters.php`.
- Warehouses, POS Registers and stock records: existing Mostofa-Adnan tables, with nullable Branch / Cash Counter associations added by the same location migration.
- Resource quota projection: `store_feature_entitlements`; package limits remain the plan master in `subscription_packages.resource_limits`.
- Feature entitlements: package capability configuration and the effective Global → Country → State → City → Zone → Module → Store → physical location policy chain.

## Implemented
- Global Super Admin-only Store Workspace page, linked from the Global Overview Store directory.
- Existing Store business category can be edited without changing module, geography, package, or operational capability. Change reason and before/after values are audit logged.
- Shows Store business model, current subscription package, expiry/validity and module status.
- Shows resource usage, package limit, remaining capacity and whether another Branch, Warehouse, Cash Counter or Staff Seat can be provisioned.
- Shows existing Branch, Warehouse, Cash Counter and POS Register rows.
- Evaluates the effective Multiple Branches, Multiple Warehouses and Additional Cash Counters capabilities using the same scope and subscription services.
- Store workspace links to Store-level Feature Controls. Subscription package capability/limit editing remains in the existing Package Master; no new subscription-plan master is created.

## Enforcement rules
- The existing subscription row must be active and not expired.
- A subscription Store's linked package must exist and be active.
- Package capabilities and resource limits are authoritative; Store feature preferences can narrow access only.
- Global, Country, State, City, Zone or Module denial cannot be overridden by Store.
- Every newly created Store is provisioned with exactly one active Main Branch, one active Main Warehouse, one active Main Cash Counter and one Main POS Register. Main Warehouse provisioning is mandatory even when the legacy form previously allowed it to be unchecked. Provisioning is audit logged. The Main Branch, Main Warehouse and Main Cash Counter cannot be deactivated or unset as default until another active location has been designated as the new default. Additional locations require capacity and the related capability.
- Downgrade does not delete old locations or their history; it blocks new resource creation when usage is over the new plan limit.

## Limits of this slice
- Store business category is edited as the existing text field because no canonical category enum/master was found in the existing source.
- Subscription package capability/limit editing remains in the existing Package Master. No new billing, package or invoice screen is duplicated here.
- Staff role/scope assignment and per-user permission screens remain a separate permission-integration phase.
- No live staging database migration or production rollout has been performed.


## Store VAT settings
- Store VAT configuration reuses existing `store_configs` fields and existing `stores.tax` / `stores.gst` compatibility fields.
- Store VAT setting screen displays the effective published Country policy.
- Country restrictions lock Store enable/disable or rate/mode settings where required; Store rate overrides are bounded by Country standard/ceiling rules.
- A Country-required VAT registration number must be saved before taxable POS, online or prescription orders can be accepted.
- POS displays a read-only VAT preview; the server recalculates VAT on every sale create/edit and ignores the client-submitted VAT amount.
- Online checkout uses the Country profile when published. Without one, legacy Store.tax and global tax-included settings remain in force.
