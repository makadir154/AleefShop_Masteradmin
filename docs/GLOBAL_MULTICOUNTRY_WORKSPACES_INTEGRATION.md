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
