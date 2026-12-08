# AleefShop Branch, Warehouse & POS Location Foundation

## Baseline and integration rule
This change is additive on the `mostofa-Adnan` foundation. Existing `stores`, `warehouses`, `warehouse_stocks`, `stock_movements`, `stock_transfers`, `pos_registers`, and `pos_register_sessions` remain authoritative. Do not create parallel inventory ledgers or replace the existing product/item identity.

## Canonical ownership hierarchy
Global → Country → State/Province → City/District → Area/Zone → Business Module → Store → Branch → Warehouse / Cash Counter (POS).

A Store may operate multiple branches. Each branch may operate multiple warehouses and multiple cash counters. A POS register is assigned to one branch, one cash counter and one warehouse (the warehouse is the stock issue location). The same Store's branches must not share an implicit stock pool.

## Migration delivered in this slice
- Adds `branches` with Store ownership, administrative geography references, zone and country code.
- Adds `cash_counters` with Store + Branch ownership.
- Adds nullable `branch_id` to existing warehouses, POS registers, POS sessions and orders.
- Adds nullable `cash_counter_id` and `warehouse_id` to POS registers, plus POS/session/order trace references.
- Nullable references preserve legacy rows and allow a staged backfill.
- Existing warehouse stock rows remain keyed by `warehouse_id`; no duplicate stock balance table is introduced.

## Required next implementation stages
1. Add Eloquent Branch and CashCounter models, relations, policies, FormRequests and scoped Admin CRUD.
2. Add a controlled legacy backfill: one default branch per existing Store, map existing default Warehouse and POS register only after operator review; never guess cross-country scope.
3. Enforce register opening: active branch + active counter + active warehouse must belong to the same Store and Branch.
4. POS sale must resolve stock location from the authenticated register session, not a client-supplied warehouse id. In a DB transaction, lock the relevant `warehouse_stocks` rows, validate available quantity and negative-stock policy, decrement only the selected warehouse, and write the existing stock movement with the order/sale reference. Make the operation idempotent and reverse via compensating movements for returns/cancellations.
5. Stock transfer remains a two-sided workflow: dispatch reduces source warehouse; receipt increases destination warehouse only after receiving confirmation.
6. Add automated tests for cross-branch isolation, counter/register mismatch, insufficient stock, duplicate sale submission, returns, transfer receipt and rollback.

## Important boundary
This migration establishes the database relationships only. It does **not** claim that existing POS sale creation already uses these new columns. The sale service/controller integration and end-to-end tests must be completed before enabling branch-aware POS in production.

## Country Master governance follow-up
Use existing `countries`, `currencies`, `languages`, `zones`, `modules` and VAT configuration as the source of truth. Implement the approval/audit lifecycle over these existing records:
Country Activation → Country Configuration → Currency/FX → Language → Tax/VAT → Module Availability.
FX changes must be versioned/snapshotted for transactions; country/module/zone access must be enforced server-side. Never authorize a country solely from a session dropdown or infer country from currency code.
