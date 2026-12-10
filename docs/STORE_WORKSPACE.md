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

 
## Three-mode service coverage and order reach

AleefShop must not treat the old 6amMart Zone polygon as the only platform-wide service boundary. Zone remains the legacy same-Zone service, while subscription-entitled Stores may opt into Nearby Zones and Global reach.

| Mode | Discovery / checkout rule | Important guard |
|---|---|---|
| Zone | Customer point must be inside the Store's assigned Zone polygon. | Pickup and delivery both use the assigned Zone; delivery/pickup must be enabled by Store. |
| Nearby Zones | Discover Stores across Zones in the same country; order nearest-first from customer coordinates. | Store GPS required; same-country local delivery or configured domestic shipping; optional Store/carrier maximum distance. A null platform radius means no hard-coded AleefShop radius cap. |
| Global | Global discovery; order checkout uses international shipping only. | Destination country is mandatory and must be in the Store's explicit serviceable-country allow-list. International shipping flag and provider adapter key must be configured. |

### Effective service mode algorithm

1. Read customer latitude/longitude from the request or saved delivery address; validate ranges on the server.
2. Resolve requested mode (zone, nearby, global) and destination ISO2 country.
3. Apply Global/Country/State/City/Zone/Module/Store capability policy. A parent denial is final.
4. Verify the Store subscription package and the explicit plan entitlement grant for Nearby / Global. Zone remains backward-compatible; if a package explicitly stores a Zone grant, that grant is respected.
5. Verify the Store Admin's service-mode preference for the selected mode.
6. Zone: spatially test the customer point against the assigned Zone polygon. Nearby: calculate Haversine distance, apply an optional Store radius, require same-country and enabled local service. Global: require shipping fulfilment, a non-empty provider key and a destination country configured in the serviceable-country list.
7. Sort Nearby and Global search results by calculated distance, nearest first. Checkout re-runs the same coverage rule; list visibility alone never authorizes order placement.
8. Store Admin may enable any combination of entitled modes. Master Admin plan entitlement and upper-scope policy remain authoritative.

### Service mode data

- store_service_modes: per-Store preferences, optional Nearby radius, international shipping flag, provider identifier and supported destination-country list.
- aleefshop_subscription_service_mode_entitlements: package-level Master Admin grants for Zone / Nearby / Global.
- orders.service_mode and orders.destination_country_code: record the chosen order reach mode and destination.
- Existing Stores are seeded as Zone enabled, Nearby disabled and Global disabled. No global reach is silently granted.

### Geolocation and automation

StoreCoverageAutomationAdvisor provides rule-based readiness suggestions using Store coordinates, Zone assignment, delivery setting, plan entitlement and shipping destination configuration. It does not auto-enable services; Seller Admin must save the selected settings. This is a deterministic automation assistant, not a connected generative AI provider.

### Current integration boundaries

- GET /api/v1/stores/discover is the new 3-mode Store discovery endpoint. Existing legacy Zone-list endpoints remain for older client compatibility; Next.js and Flutter clients must call the new discovery endpoint and pass service_mode, customer coordinates and destination country for Nearby / Global.
- Store details, popular Store items and direct product details now re-check service coverage.
- Order checkout now re-checks service eligibility and records the selected mode.
- The provider key and destination-country allow-list are configuration identifiers, not proof of a live carrier integration. Live carrier rates, labels, tracking webhooks and customs/tax quotes still require provider adapters and credentials.
