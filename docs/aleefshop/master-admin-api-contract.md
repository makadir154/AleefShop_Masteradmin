# AleefShop Master Admin — API Contract (v1)

Status: **proposed, not yet implemented in this repo.**
Consumer: `public/aleefshop-master-admin.html` (single-file Master Admin console).
Mount point: the existing `routes/api/v1/api.php` group, i.e. everything below sits under `/api/v1`.

The console is built so that every block states its own provenance:
`live_verified` (came from these routes), `test_fixture`, `shadow`, `source_unavailable`.
A route that answers `401 / 403 / 404 / 422` is a **real** answer and is shown as such;
only transport failures and 5xx fall back to fixtures.

---

## 1. Conventions

| Item | Rule |
|---|---|
| Base path | `/api/v1` |
| Content type | `application/json; charset=utf-8` |
| Auth (public) | none |
| Auth (customer) | `auth:api` (Passport), Bearer token |
| Auth (admin) | session guard **or** Bearer token; console sends cookies + `X-XSRF-TOKEN` |
| Envelope | no global wrapper; each route returns the shape below |
| Errors | `{"errors":[{"code":"...","message":"..."}]}` or `{"message":"..."}` |
| Money | decimal strings, 4 dp, **always paired with `currency`** |
| Time | ISO-8601 UTC (`2026-12-08T14:20:00Z`) |
| Idempotency | mutating routes accept `Idempotency-Key` header |

Optional headers the console sends (must not break if absent):
`X-AleefShop-Scope: BD:grocery`, `X-AleefShop-Actor: A` — free-form audit hints.

CORS: if the console is served from another origin, reflect `Origin` and allow
`GET, POST, PUT, OPTIONS` plus `X-XSRF-TOKEN, Authorization, Idempotency-Key`.
Serving the file from `public/` avoids this entirely.

---

## 2. Public routes

### GET `/api/v1/aleefshop/health`
Liveness + version. Must answer even when the DB is degraded.

```json
{ "ok": true, "guard": "session", "fx_version": "v2.2",
  "app": "AleefShop", "env": "production", "time": "2026-12-08T14:20:00Z" }
```

### GET `/api/v1/aleefshop/context`
Effective context for the requesting user/locale.

```json
{ "country": "BD", "currency": "BDT", "language": "bn",
  "countries": ["AE","BD","SA","GB","IN"], "fx_version": "v2.2" }
```

### GET `/api/v1/aleefshop/rates`
Approved rates only, USD base. Never expose pending or rejected values.

```json
{ "base": "USD", "version": "v2.2", "approved_at": "2026-12-08T06:00:00Z",
  "rates": { "AED": 3.6725, "BDT": 122.66, "GBP": 0.79, "SAR": 3.75 } }
```

### GET `/api/v1/aleefshop/countries`
```json
{ "data": [ { "code":"BD", "name":"Bangladesh", "cur":"BDT", "status":"active" } ] }
```

### GET `/api/v1/aleefshop/convert?amount=10&from=AED&to=BDT`
Display-only conversion. Server-side money always stays in the order currency.

```json
{ "amount": 10, "from": "AED", "to": "BDT", "rate": 33.4000,
  "converted": 334.00, "rounding": "half_up", "fx_version": "v2.2" }
```
Rule: `rate = rates[from] / rates[to]` on a USD base; absent pair → `422`.

---

## 3. Admin routes — read

All below require the admin guard; unauthenticated → `401`.

| Route | Returns |
|---|---|
| `GET /admin/global/dashboard` | `{kpis:[{key,label,value,unit}], countries:[...], alerts:[...]}` |
| `GET /admin/countries` | `{data:[{code,name,cur,status,modules_on,stores,legal_status}]}` |
| `GET /admin/countries/{code}/dashboard` | `{country, kpis:[...], modules:[...], stores:[...]}` |
| `GET /admin/countries/{code}/hierarchy` | `{division:[], district:[], area:[], zone:[]}` (nested tree) |
| `GET /admin/countries/{code}/modules` | `{data:[{key,code,name,enabled,features:[{key,name}]}]}` |
| `GET /admin/modules/{m}/settings` | `{version,status,values:{...},protected:[keys]}` |
| `GET /admin/stores` | `{data:[{id,name,country,module,status,plan,pos}]}` |
| `GET /admin/stores/{id}/overview` | `{store:{...}, sales:{...}, inventory:{...}, ledger:[...]}` |
| `GET /admin/workspaces` | `{data:[{scope,label,role}]}` |
| `GET /admin/fx/rates` | `{base,rows:[{code,rate,source,state,approved_by,approved_at}]}` |
| `GET /admin/audit?limit=` | `{data:[{at,actor,action,scope,before,after,ref}]}` |
| `GET /admin/approvals` | `{data:[{id,type,scope,submitted_by,submitted_at,delta_pct,status}]}` |
| `GET /admin/vendors` | `{data:[{id,name,country,docs:{verified,total},stage}]}` |
| `GET /admin/addons` | `{data:[{key,name,installed,ledger_entries,status}]}` |
| `GET /admin/entitlements` | `{data:[{country,module,plan,seats,expires_at}]}` |
| `GET /admin/ledger` | `{data:[{id,at,account,debit,credit,currency,ref,reversal_of}]}` |
| `GET /admin/rewards/summary` | `{assets:[{key,label,points,shadow:true}], liability:{...}}` |
| `GET /admin/legal` | `{data:[{country,gate,status,ref,approved_at,reviewed_by}]}` |
| `GET /admin/config` | `{data:{key:{value,scope,locked,tier}}}` |
| `GET /admin/release` | `{current,previous,channels:[{name,version,built_at,state}]}` |

---

## 4. Admin routes — write

Every write is maker-checker: the submitter cannot approve. The response carries
enough state for the console to show the approval chain without a second call.

### PUT `/admin/countries/{code}/modules/{m}`
Body `{ "enabled": true, "reason": "..." }` → `{ "status":"pending_approval", "approval_id":"AP-..." }`
or `{ "status":"applied" }` when the actor holds approve rights and is not the submitter.

### PUT `/admin/modules/{m}/settings/draft`
Body `{ "values": {...}, "note":"..." }` → `{ "version": 16, "status":"draft" }`
Rejected if a protected/legal/security key is written at country scope → `422`.

### POST `/admin/modules/{m}/settings/publish`
Body `{ "version": 16 }` → `{ "status":"published", "version": 16 }`
`409` if the version moved; `403` if the caller is the submitter.

### POST `/admin/fx/refresh`
Body `{}` → `{ "fetched": 7, "changed": 2, "auto_approved": 2, "pending": 0 }`
Policy: move ≤ 10% → auto-approve when the auto switch is on; > 10% → pending;
> 30% → rejected and flagged. A `source=manual` rate is **never** overwritten.

### PUT `/admin/fx/settings`
Body `{ "auto_approve": true, "max_auto_pct": 10 }` → `{ "status":"pending_approval"|"applied" }`

### POST `/admin/approvals/{id}/decide`
Body `{ "decision":"approve"|"reject", "note":"..." }`
`403` when `actor == submitted_by`. Approval writes an audit row in the same transaction.

---

## 5. Customer routes (token scoped)

| Route | Rule |
|---|---|
| `GET /api/v1/orders` | own orders only — scope by `auth:api` user, never by query param |
| `GET /api/v1/rewards` | own reward ledger, points only, no currency mixing |
| `POST /api/v1/payments/test/webhook` | HMAC signature required; `401` on mismatch |

---

## 6. Non-negotiables

1. **Ledger is append-only.** Corrections are reversal entries referencing the original id.
2. **FX**: approved rates only; manual rates never overwritten by the scheduler.
3. **Rewards**: five assets tracked separately; liability is a shadow figure until settlement.
4. **Add-on uninstall** blocked with `409` while posted ledger entries reference the add-on.
5. **Vendor activation** blocked until every required document is `verified` **and** the module is enabled in that country.
6. **Legal gates** are country-scoped and locked; a change requires a country legal reviewer role.

---

## 7. Where to implement

```
routes/api/v1/api.php          <- add the two groups below
app/Http/Controllers/Api/V1/
  AleefShop/HealthController.php, ContextController.php, RateController.php, CountryController.php
  Admin/GlobalDashboardController.php, CountryController.php, ModuleController.php,
        SettingController.php, StoreController.php, FxController.php, ApprovalController.php,
        VendorController.php, AddonController.php, LedgerController.php, RewardController.php,
        LegalController.php, ConfigController.php, ReleaseController.php, AuditController.php
```

Suggested route groups:

```php
Route::group(['prefix' => 'aleefshop'], function () {
    Route::get('health',   [AleefShop\HealthController::class, 'show']);
    Route::get('context',  [AleefShop\ContextController::class, 'show']);
    Route::get('rates',    [AleefShop\RateController::class, 'index']);
    Route::get('countries',[AleefShop\CountryController::class, 'index']);
    Route::get('convert',  [AleefShop\RateController::class, 'convert']);
});

Route::group(['prefix' => 'admin', 'middleware' => ['admin.api']], function () {
    Route::get('global/dashboard', [Admin\GlobalDashboardController::class, 'index']);
    // ... see sections 3 and 4
});
```

`admin.api` middleware should accept the existing session guard **or** a Passport
token, and must return `401` (not a redirect) for JSON requests — a redirect to
`/` is what the deployed hosts currently do, and it makes an unauthenticated admin
panel indistinguishable from a broken one.
