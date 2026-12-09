# AleefShop Global Module, Feature and Button Control Hierarchy

## Authority order

1. Global Super Admin: platform-wide module and feature availability.
2. Country Admin / Country governance: may restrict global availability for that country.
3. State / City / Zone: may restrict the country result for its geography.
4. Subscription plan and approved add-ons: grant only the modules, features, quantities, seats and buttons included in the paid plan.
5. Store Admin / Seller Admin: may enable or disable only the capabilities granted by the effective plan and all parent scopes.
6. Store role / user: may access only the enabled capability when the user's role and registration/assignment permit it.

Effective access is an intersection, not an override:

`effective = global_allow AND country_allow AND zone_allow AND plan_entitlement AND store_enabled AND role_permission`

A lower-level administrator may turn a granted option off. They cannot turn on a parent-disabled capability, a capability missing from the subscription, or a capability that their own role does not permit.

## Reuse of existing foundation

- Business modules continue to use the existing `modules.status` field. This avoids a duplicate module master.
- GRN continues to use existing `store_configs.grn_enabled` and `StoreConfig`; its existing store-level toggle is retained.
- PO, GRN, direct stock update, inventory, POS, branch/counter, shared functions and feature-button availability use stable capability keys in `platform_feature_controls`.
- `store_feature_entitlements` remains the effective subscription entitlement projection. It is not a replacement for `SubscriptionPackage` or `StoreSubscription`.
- `aleefshop_audit_events` records root-level configuration changes.

## Purchase and stock workflows are optional per store

PO and GRN are independent toggles, not mandatory steps for every store. A small store may use Direct Stock Update only. A larger grocery, pharmacy or controlled-stock operation may receive PO/GRN, batch and expiry capabilities through its plan.

The intended store-level choices are:

- Direct Stock Update only.
- Purchase entry + Direct Stock Update, without PO/GRN.
- PO + GRN receiving.
- PO + GRN + batch/lot/expiry + multi-warehouse.
- Any compatible combination allowed by the global controls, country/zone policy and subscription plan.

Disabling GRN must not disable ordinary stock update, POS, stock adjustment or unrelated business modules.

## Current implementation boundary

The Global Module & Feature Controls screen is the first control-plane slice. It writes existing module status and versioned global feature controls with audit events. The feature table already supports country and zone restrictive rows; the first screen intentionally writes only the Global scope.

Next slice must build the Store Admin/Seller Admin entitlement screen and resolver, then enforce the same effective calculation at middleware, controller and service layers. Navigation visibility is only a presentation concern and must never be treated as authorization. The Store's existing GRN switch must be intersected with global availability, subscription entitlement and staff permissions before any GRN write is allowed.
