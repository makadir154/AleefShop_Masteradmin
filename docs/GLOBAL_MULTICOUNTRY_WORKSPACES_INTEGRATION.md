# Global Multi-Country Workspaces — Mostofa-Adnan Integration

## Branch and source boundary
- Base: \`AleefMart/admin:mostofa-Adnan\`
- Integration branch: \`aleefshop-global-multicountry-workspaces\`
- The base branch is not modified.
- The Global Control Plane is integrated as native Laravel Admin code, not as a standalone HTML demo or second Laravel application.

## Phase 1 delivered
- Added Super Admin-only route: \`admin/business-settings/platform-workspaces\`.
- Added native Admin top-bar entry and Settings sidebar entry.
- Added \`PlatformWorkspaceController\` and a Blade dashboard using existing Country, Currency, Module, Zone and Store models.
- Existing Country Selector in the Admin top bar remains the country-context control.
- Country, module and zone tables are read-only in this phase. Links open existing Module Setup, Zone Setup and Business Setup routes.
- No duplicate Country, Module, Zone, Store, Branch, Warehouse, Wallet or Points master tables have been added.
- Server-side access is restricted to the existing Admin guard and \`role_id = 1\`; hiding a navigation link is not treated as security.

## Limitations intentionally exposed
- This is a read-only overview. It does not claim country activation, country overrides, FX version approval, VAT/compliance controls, feature flags or Admin scope assignment are complete.
- Store scope filtering uses the existing \`stores.country_code\` field; rows with no country code are not silently assigned to a country.
- The Module table is the live legacy module registry, not the final AleefShop capability registry.
- Global currency values are displayed as counts/readiness only, not as mixed-currency monetary totals.

## Next integration slices
1. Country activation/editing with maker-checker, audit log and safe validation.
2. Country context plus State/Province, City/District and Area/Zone hierarchy; verify nearby-zone resolution.
3. Module capability registry and country/zone enablement without overwriting legacy module IDs.
4. FX rule versions/snapshots and country-specific tax, VAT, language/timezone and compliance settings.
5. Tenant/Organization/Branch/Store/Warehouse bindings reusing existing Store ERP entities.
6. Admin role/scope permission bridge with server-enforced global/country/zone/module/store/branch scopes.

## Validation performed
- PHP syntax check passed locally for the new controller.
- Route, top-bar and Settings sidebar integration are additive.
- No production database migration was run and no live staging deployment was performed.
- Full Laravel feature tests and MariaDB integration tests remain required before deployment.


## Follow-up workspace slices implemented on the integration branch

### Country Workspace
- Existing Country profile editing follows Draft → Submit → Approval by a different Global Super Admin → Publish.
- Draft values are stored in `country_governance_revisions`; live Country fields are not changed until publish.
- Publish updates the existing Country record and is audit logged.
- Country activation is honoured by Country selection endpoints and the capability scope resolver.
- Country currency selection uses the existing active Currency master. FX rates/snapshots remain a separate finance phase.

### Zone Workspace
- Existing Zone profile, geographic assignment, currency, delivery/payment configuration and active status.
- Existing `module_zone` assignments are read, not duplicated or rewritten.
- Zone save has country/state/city consistency validation and audit logging.
- Geography of a Zone that already has Stores cannot be changed in-place; Stores must be moved/reassigned through a controlled process first.
- Zone status is enforced for descendant capability checks.

### Store Workspace
- Store category editing updates only the existing `stores.store_category` field and records before/after audit values.
- Displays the existing subscription plan, validity, module status, Branch/Warehouse/Cash Counter/Staff Seat usage and limits.
- Displays existing Branch, Warehouse, Cash Counter and POS Register records.
- Shows effective multi-branch, multi-warehouse and cash-counter capabilities and links to existing Package Master and Store feature controls.
- No duplicate Store, Module, Subscription Package, Branch, Warehouse or Currency masters are created by these screens.

### Runtime enforcement additions
- Scope resolution now honours active/disabled flags on the existing Country, State, City and Zone records, and on Store, Branch, Warehouse, Cash Counter and POS Register records where the status columns exist.
- Disabled subscription packages no longer count as valid for subscription-based Stores.
- Existing inactive/soft-deleted physical locations cannot authorize a feature.
- Capability migrations were deduplicated: the retained migration creates the registry/scope tables and seeds the code-owned catalogue; the retained package migration adds nullable capability/resource-limit JSON columns with schema guards.

## Current validation status
- A GitHub Actions MariaDB workflow was started for the integration branch after the latest enforcement and workspace changes. Its status must be checked against the latest commit before claiming success.
- No production/staging migrations have been run from this conversation.
- Do not merge the Draft PR into `mostofa-Adnan` until the complete workflow and review pass.
