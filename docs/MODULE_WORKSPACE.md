# AleefShop Module Workspace

## Canonical business catalogue
The platform catalogue is fixed at 20 business domains:
1. Grocery / Supermarket ERP
2. Food / Restaurant ERP
3. Pharmacy ERP
4. Fish-Seafood & Marination ERP
5. Meat & Marination ERP
6. Vegetables & Fruits ERP
7. Ecommerce Shopping ERP
8. Parcel & Courier ERP
9. Delivery Rider ERP
10. Personal Shopper ERP
11. Passenger Rider ERP
12. Car Rental ERP
13. Services Provider ERP
14. B2B ERP
15. Buy & Sell ERP
16. Auction ERP
17. Appointment ERP
18. Booking ERP
19. Digital Products ERP
20. Library / Book Shop ERP

## Existing database reuse
- Runtime module identity and status: existing `modules` table / `App\Models\Module`.
- Zone service coverage: existing `module_zone` pivot and `modules.all_zone_service`.
- Store assignment: existing `stores.module_id`.
- Country / State / City / Zone identity: existing geography masters.
- Module and common feature policies: `platform_scope_policies`, with legacy `platform_feature_controls` as a migration bridge.
- Audit history: `aleefshop_audit_events`.

The canonical catalogue is code-owned and read-only. Global Overview shows all 20 canonical domains and exact `module_type` matches to existing Module records. Missing matches are reported as “Not yet mapped”; no placeholder module records are inserted. Legacy module types are not silently renamed or aliased.

## Module workspace
- Global Super Admin-only workspace.
- Reads module name, type, status, theme, description, all-zone-service setting.
- Reports Store distribution by country without combining currencies.
- Reads Zone coverage from `module_zone`, or active Zones when `all_zone_service=1`.
- Shows effective module availability and feature decisions.
- Links to the shared capability workspace for module-level feature controls.
- Global Module Master status remains the root switch; a disabled Module cannot be re-enabled by Country, Zone, Module, or Store-level policy.

## Validation notes
The Store distribution SQL groups by the same resolved country expression used in its SELECT. The workspace does not change the existing module master or module-zone assignments.

GitHub Actions contains PHP syntax checks and route registration checks for the Module workspace. Latest branch workflow run has not yet been returned; MariaDB migration and full test results remain unverified.
