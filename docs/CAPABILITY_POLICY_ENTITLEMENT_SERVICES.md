# AleefShop Capability, Scope Policy and Subscription Resolution

## Purpose
This is the Laravel foundation for the Global-to-Store control plane. It is additive and reuses the existing Country, Zone, Module, Store, SubscriptionPackage, StoreSubscription and store_feature_entitlements structures.

## Services
- MasterCapabilityRegistry: code-owned capability definitions plus a persisted registry. Synchronization preserves administrator activation state.
- ScopePolicyResolver: resolves explicit policies supplied by the caller in applicable scope order. A denial at any parent or child scope denies access; a child cannot re-enable a parent-disabled capability.
- SubscriptionEntitlementResolver: reads the existing active StoreSubscription + SubscriptionPackage records, rejects subscription-based Stores with a missing/expired subscription or missing package, reads the optional per-package `capabilities` and `resource_limits` JSON configuration, then applies the per-store entitlement projection, effective dates and quantity limits.
- EffectiveCapabilityResolver: combines global registry, scope policy and subscription entitlement into one decision object.

## Scope model
Geography and business topology are associations, not one linear tree:
- Geography: Global, Country, State/Division, District/City, Zone/Area.
- Business: Organization/Seller, Store, Branch, Warehouse, Cash Counter.
- Capability association: Module and capability.
- Actor authorization: Admin role, Store role, employee/user.

Callers must supply only the actual applicable scopes, in authority order. Module is not a geographic parent.

## Entitlement keys
Boolean capabilities and resource limits use stable keys, for example:
- workflow.grn
- inventory.direct_stock_update
- store.multi_branch
- store.multi_warehouse
- store.cash_counters
- resource.branch_count
- resource.warehouse_count
- resource.cash_counter_count
- resource.staff_seats

A resource-limit row should be projected into store_feature_entitlements with quantity_limit. A missing entitlement is denied by default.

## Package fields and backward compatibility

Migration `2026_12_09_000006_add_subscription_package_capability_fields.php` adds nullable JSON `capabilities` and `resource_limits` columns to the existing `subscription_packages` table. Existing packages remain `NULL` and retain their legacy access behavior until an administrator explicitly configures a capability map. A subscription-based Store must have a current, non-expired `store_subscriptions` row and a valid package; an expired or missing subscription cannot fall back to a stale `stores.package_id`. Commission-model Stores continue using the existing commission model and are not forced into a subscription.

The existing Store GRN switch is retained: every GRN StorePanel route also checks `store_configs.grn_enabled`. Disabling GRN does not disable Direct Stock Update, POS, or Stock Adjustment because they have separate capability keys.

## Important integration boundary
This commit introduces the resolvers and schema only. Existing subscription billing must project approved package/add-on entitlements into store_feature_entitlements before Store Admin screens or operational endpoints are switched to this resolver. Existing modules.status and store_configs.grn_enabled remain in place and must be intersected, not replaced. Route navigation is never authorization.

## Next implementation
1. Seed/synchronize the capability registry and map existing module IDs to the canonical 20-module registry without deleting legacy rows.
2. Build Global/Country/Zone/Module/Store workspaces and scope-specific dashboards.
3. Project SubscriptionPackage + StoreSubscription + purchased add-ons into entitlements.
4. Apply EffectiveCapabilityResolver in middleware, policies, controllers and domain services.
5. Add branch/warehouse/counter creation limits and reports/ledger filters.
6. Integrate Reward/Points ledgers and finance/tax/inventory workflows after the control plane is enforced.


## Step 1 implementation verification — 9 December 2026

The capability, scope and subscription resolver foundation is committed to the development branch. The GitHub Actions push and pull-request runs against head `01f455c31c46a0343a3398c02bf58d3830d77efb` both completed successfully on MariaDB 11.4. Migration execution, PHP syntax checks and the full Laravel test suite passed: 19 tests, 110 assertions. This is repository CI verification; it is not live/staging acceptance.


## Step 2 — runtime enforcement and physical workspaces
- StorePanel middleware now checks the existing selected Store, existing Module master status, full Store geography/module scope chain, and active StoreSubscription where the Store's business model requires a subscription.
- Dynamic `module.available.{existing_module_id}` keys resolve against the existing `modules` table. Module status remains a separate master-level gate; no duplicate module records or synthetic package capability keys are created.
- Route capability checks use the same EffectiveCapabilityResolver for PO, GRN, Direct Stock Update, POS Registers, stock adjustment/transfer, batch/expiry and controlled negative stock.
- GRN also respects the existing Store business setting. Direct Stock Update remains a separate capability for simple shops.
- Super Admin capability workspace scope selector now includes Store, Branch, Warehouse, Cash Counter and POS Register, in addition to Global/Country/State/City/Zone/Module.
- Location selectors are narrowed to the owning Store/Branch when opening a deep-linked physical workspace.
- Migration rollback preserves platform capability and policy tables because administrator-authored policy history must not be destroyed.

## Validation boundary
- Automated feature tests cover parent denial, package entitlement, resource quota, dynamic module status and canonical 20-module registry.
- A GitHub Actions run has not yet been returned for the latest push. Do not treat this step as MariaDB/CI passed until the workflow result is available.
- The middleware does not replace each Store employee's existing permission checks; role/employee authorization remains a separate final gate.
