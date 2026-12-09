# AleefShop Country Workspace Governance

## Existing data sources
- Country identity and activation: existing `countries` table / `App\Models\Country`.
- Currency identity and current rate metadata: existing `currencies` table / `App\Models\Currency`.
- Country-specific capability restrictions: `platform_scope_policies` and legacy `platform_feature_controls`.
- Versioned country profile approvals: existing `country_governance_revisions`.
- Audit history: existing `aleefshop_audit_events`.

No duplicate country, currency, language, tax or zone master table is created by this slice.

## Implemented country profile lifecycle
1. Save Draft: stores a proposed country profile snapshot in `country_governance_revisions`; live Country values remain unchanged.
2. Submit: moves the revision from Draft to Submitted.
3. Approve: a different Global Super Admin must approve the submitter's revision (maker-checker).
4. Publish: applies the approved name, phone code, region/subregion, currency code/symbol and country active/default flags to the existing Country master.

Every state change is audited. The current currency must exist in the existing active Currency master. A disabled country cannot be selected as the default country. Both existing `is_active` and `status` flags are synchronized on publish.

## Scope enforcement
The shared ScopePolicyResolver now checks existing master activation as well as explicit capability policies:
- Country `is_active` (fallback `status`)
- State / City `is_active` or `status`, when those columns exist
- Zone `is_active` or `status`
- Existing Module `status`

A disabled geography master denies descendant Store capability checks even if no explicit feature override exists.

## Deliberate limits of this phase
- ISO2/ISO3 identity is not editable.
- Currency exchange rates are not changed by Country Profile publish. Rate governance and immutable FX snapshots are a separate finance workstream.
- Language, timezone, tax/VAT, regulatory and country payment-provider configuration are not exposed as editable controls until their authoritative existing fields/services and runtime consumers are verified.
- Country Business Capability Settings link to the shared Master Capability workspace; the Country Profile page does not duplicate module/feature toggles.
- Only role_id=1 Global Super Admin can create, approve and publish at this stage. Delegated Country Admin role/scope assignment is a later controlled permission bridge.

## Validation status
PHP syntax and route registration are included in the MariaDB GitHub Actions workflow. No workflow run has yet been returned for the latest commit; deployment remains blocked pending CI and staging migration verification.
