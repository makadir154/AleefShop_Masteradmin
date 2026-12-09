# AleefShop Zone Workspace

## Existing data sources
- Zone profile, geographic links, payment and delivery settings: existing `zones` table / `App\Models\Zone`.
- Country / State / City / Currency: existing Mostofa-Adnan masters.
- Zone-to-module service coverage: existing `module_zone` relationship. This page reads assignments but does not rewrite or detach them.
- Module/feature availability: shared `platform_scope_policies` and capability workspace.
- Audit history: existing `aleefshop_audit_events`.

## Implemented
- Global Super Admin-only Zone workspace route.
- Existing Zone name/display name and Country/State/City links.
- Existing Zone currency selection.
- Zone active/disabled state.
- Cash on Delivery, Digital Payment, Offline Payment.
- Increased delivery fee switch, amount and customer-facing message.
- Geographic validation prevents selecting a State or City outside the selected Country.
- Before/after audit record on every update.
- Zone module assignments are displayed from the existing pivot; changes remain in the existing Module/Zone setup workflow.
- Zone status is enforced by ScopePolicyResolver for descendant Store access.

## Not yet included
- Zone polygon/coordinates editing.
- Zone-specific tax/VAT configuration.
- Zone-specific FX rate or currency conversion override.
- Delegated Zone Admin role and scope assignment.
- Zone-level ledger totals and reconciliation reports; the Global Overview currently exposes scoped record counts only.

No new Zone, Country, Currency or Module master table is introduced.
