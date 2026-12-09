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


## Country VAT / tax policy extension
- Uses the same existing `country_governance_revisions` table with `section=tax_profile`; no separate VAT policy table is added.
- Policy fields: VAT availability, mandatory flag, label, registration-number requirement, standard rate, inclusive/exclusive mode, rounding precision, Store override permission and maximum Store rate.
- Draft → Submit → Approve by a different Super Admin → Publish.
- Only the latest effective Published `tax_profile` revision is read by the server.
- Country policy can disable VAT or require it. A mandatory tax cannot be disabled at Store level; when rate override is allowed, the Store cannot reduce it below the Country standard rate and cannot exceed the Country ceiling.
- VAT registration number requirement is enforced on Store VAT save, POS tax calculation and online/prescription checkout.
- Publishing a Country VAT policy does not rewrite historical orders or sale rows. New transaction tax is recalculated from the active policy.

## Transaction calculation integration
- `CountryTaxPolicyResolver` resolves a Store's Country through existing `stores.country_code`, falling back to existing `zones.country` for legacy Stores.
- POS create/edit paths calculate VAT on the post-discount base in Laravel. The VAT amount sent by the browser is not authoritative.
- VAT-exclusive mode adds the calculated VAT to the payable amount. VAT-inclusive mode extracts the tax component without adding it a second time.
- Existing online Storefront orders retain their already-calculated `total_tax_amount` and `order_amount` when converted to POS; the conversion does not tax them twice.
- API and prescription checkout use the published Country profile when present. Without a published Country profile, existing legacy Store tax and global `tax_included` behaviour is preserved.
- Country FX conversion, product-category tax schedules/exemptions and automated tax journal posting remain separate finance-phase work.
