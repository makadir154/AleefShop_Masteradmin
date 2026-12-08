# AleefShop POS Blind Close, Finance Approval & Session-Bound Stock

## Scope

This implementation extends the existing AleefMart StorePanel POS, warehouse stock ledger and double-entry accounting services. It does not introduce a parallel sales, stock or accounting ledger and does not copy Odoo workflows.

## Runtime flow

1. A new Store is provisioned with one Main Branch, Main Warehouse, Main Cash Counter and Main POS Register. Store provisioning is idempotent and serialized by locking the Store row.
2. Existing Stores are not bulk-remapped by a migration. On POS register open, the runtime validates/reuses the Main Branch and default counter where appropriate, resolves the register's Warehouse within the current Store/vendor scope, validates same-branch ownership, then snapshots branch/counter/warehouse onto the register and new POS session.
3. POS sale and sale-edit transactions resolve their warehouse exclusively from the authenticated, open POS session. A warehouse ID supplied by a browser request is not used for stock deduction. Sale records retain branch, counter and warehouse references.
4. Stock movements continue through `InventoryService::move()` and the existing `warehouse_stocks` / `stock_movements` tables. Each POS sale line uses its SaleItem as the movement reference; an identical source/reference/movement retry returns the existing movement rather than decrementing stock a second time.
5. The cashier preview exposes transaction count and sales total only. It does not expose expected drawer cash, cash tender total or variance. The cashier submits counted cash and optional tender totals; the server computes expected amounts privately, writes the reconciliation, locks/closes the session, and writes an audit event. The submit response contains no expected amount or variance.
6. A separate Finance reviewer opens the reconciliation queue. The submitting actor cannot review or post their own session. Finance may approve the count, reject/hold it, or approve a changed count with a documented review reason.
7. Only an approved reconciliation can be posted. The approved variance is posted through the existing `AccountingJournalService` as balanced double-entry lines, using `CASH-PETTY` with `INCOME-OTHER` for overage, or `EXPENSE-GENERAL` with `CASH-PETTY` for shortage. The journal source key is the reconciliation ID/event; the reconciliation lock and posted timestamp prevent repeated posting. A zero-variance approval is marked posted without creating a zero-value journal.

## Main code paths

- `POSController::openRegister`, `resolveRegisterLocation`
- `POSController::registerPreview`, `closeRegister`, `storeSale`, `updateSale`
- `InventoryService::move`
- `PosRegisterController::sessionReport`, `sessions`, register detail
- `PosReconciliationController::index`, `show`, `review`, `post`
- `StoreDefaultSetupService::provision` and Store-created listener in `AppServiceProvider`
- StorePanel routes under `pos-reconciliations`

## Permission and audit boundary

Store owners and vendor owners may review Finance records. Vendor employees must have at least one of `pos_reconciliation.review`, `accounts.manage` or `accounting.manage` in their role module permission JSON. A cashier's own closed session remains masked even when that actor also has a Finance role. Session reports, print reports, session lists and register detail mask system expected totals and tender/account totals from the submitting cashier. Store scoping is applied to reconciliation records, sessions, sales and accounting accounts.

Submission, Finance approval/rejection and accounting post are written to `aleefshop_audit_events`; stock issue is recorded in the existing stock movement ledger. The application treats audit events as append-only; database-trigger/DB-user-level immutability hardening remains a separate DBA deployment control.

## Migration and automated checks

`2026_12_09_000003_bind_pos_sessions_to_locations_and_finance_approval.php` adds the POS-session warehouse snapshot, sale location snapshots and Finance-approved cash/variance metadata. It fails loudly if prerequisite tables are missing instead of silently skipping the required schema.

The GitHub Actions workflow `.github/workflows/aleefshop-laravel-mariadb.yml` provisions MariaDB 11.4, installs PHP dependencies, runs syntax checks, executes all Laravel migrations, lists the reconciliation routes and runs the Laravel test suite. `AleefShopPosSchemaTest` asserts the required location, reconciliation and audit schema.

## Deployment gates and known remaining work

- Do not enable production POS closing/reconciliation until the MariaDB workflow is green and the same migration/test suite has been run against a staging database snapshot.
- No live staging credentials or production database connection are part of this repository integration, so no claim is made that a live POS transaction was executed from this change.
- Existing Stores are not bulk-backfilled. Review each store's historical Warehouse/Register mapping before enabling branch-aware POS, and reconcile any unmatched legacy sessions.
- The current slice enforces register/session location and Finance review permission. Full Branch/Cash Counter CRUD, per-role branch assignment, subscription-plan quota enforcement for additional branches/warehouses/counters/user seats/buttons/modules, and a dedicated searchable Store Log UI are not included in this commit.
- Country Master draft/review/approve/publish workflow is not implemented by the POS slice; the earlier country governance migration is a data foundation only.
- DB-level audit-table update/delete denial, Finance recount request/reopen workflow, country-specific cash variance account mapping, and full E2E coverage across Restaurant POS, refund, transfer, offline POS and all payment providers remain follow-up acceptance gates.
