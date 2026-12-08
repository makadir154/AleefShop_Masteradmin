# Branch review & merge plan

Date: 2026-12-08
Repo: `AleefMart/admin`
Reviewed read-only. **No existing branch was modified or pushed to.**

## 1. Branches as found

| Branch | Head | Position vs `mostofa-Adnan` |
|---|---|---|
| `mostofa-Adnan` | `abe4331f` (2026-12-02) | baseline — the customization main line |
| `feature/multi-currency` | (2026-11-08) | +50 commits, 9 behind |
| `staging` | (2026-11-13) | +6 commits, 9 behind |
| `main` | (2025-03-07) | +1 commit (a PR merge of `staging`), 22 behind |

There is **no `6amMart_` branch** in the remote at review time.

## 2. What `feature/multi-currency` adds (50 commits)

Currency exchange history, country/currency seeders, `AppServiceProvider` and
`helpers.php` changes, admin + vendor + store layout edits, `routes/api/v1/api.php`,
`DashboardController`, `VendorController`, `OrderController`, `Store` model.
This is the FX work discussed earlier: rate rows, approval state, conversion.

## 3. What `staging` adds (6 commits)

```
e2d4b5be fix(pro): build AccountProService after auth so unauthenticated calls get 401, not 500
8828b807 fix(pro): rebuild pro store cache from DB, guard upgrade, add wallet-upgrade stub
31411dee SEO: X-Robots-Tag noindex for admin/API host
2ba91f78 fix: refresh business settings cache on update with redis cache driver
17be4c49 chore: rebrand Aleef Mart to Aleef Shop and move to aleefshop.com
beb4c0b5 fake logged
```

Worth keeping — especially the `401`-not-`500` fix and the noindex header.
Note `staging` also commits `storage.zip` (13 MB) and `storage/app/public.zip` (18 MB);
merging it wholesale drags 31 MB of binaries into history.

## 4. Merge reality

`git merge origin/feature/multi-currency` into `mostofa-Adnan` produces **33 conflicted files**, e.g.

```
app/Http/Controllers/Admin/DashboardController.php
app/Http/Controllers/Admin/VendorController.php
app/Http/Controllers/Api/V1/OrderController.php
app/Models/Store.php
app/Providers/AppServiceProvider.php
app/helpers.php
database/seeders/CountrySeeder.php
database/seeders/CurrencySeeder.php
resources/views/layouts/admin/app.blade.php
resources/views/layouts/vendor/partials/_sidebar.blade.php
resources/lang/en/messages.php
routes/api/v1/api.php
```

`staging` into `mostofa-Adnan` collides on the same set. These are not whitespace
conflicts — they are competing edits to controllers, models and layouts. Resolving
them blind is how a working store panel quietly stops working.

**So this branch does not merge them.** It branches from `mostofa-Adnan` and adds
new files only, which keeps it safe to review and safe to deploy.

## 5. Recommended resolution order

1. **`staging` first**, into a scratch branch: it is 6 commits, mostly fixes, and it
   carries the rebrand + noindex + the 401 fix. Resolve its 33 files against
   `mostofa-Adnan`, run the admin panel, vendor panel and API smoke tests.
2. **`feature/multi-currency` second**, on top of the result of step 1. Its conflicts
   are the FX design, so they need a human decision per file (which side wins for
   `helpers.php`, `Store.php`, `OrderController`).
3. Skip `main` — it only merges `staging` (2025 PR) and is 22 commits behind.
4. Drop the two ZIPs when merging `staging` (`git rm --cached storage.zip storage/app/public.zip`)
   and add them to `.gitignore`.

Suggested conflict triage for the big ones:

| File | Which side should win | Why |
|---|---|---|
| `app/helpers.php` | union of both, FX helper namespaced | both branches add helpers |
| `app/Models/Store.php` | `mostofa-Adnan` base + FX columns | FX branch adds casts |
| `Api/V1/OrderController.php` | `mostofa-Adnan` + currency read-only fields | do not change money semantics |
| `layouts/*/app.blade.php` | `mostofa-Adnan` + currency switcher partial | layout is cosmetic |
| `routes/api/v1/api.php` | union, grouped | both add route groups |

## 6. What this branch contains instead

```
public/aleefshop-master-admin.html      Master Admin test console (single file, no build)
docs/aleefshop/master-admin-api-contract.md   the 25 endpoints to implement
docs/aleefshop/live-api-check-2026-12-08.md   what the live hosts actually answer
docs/aleefshop/branch-merge-plan.md     this file
docs/aleefshop/tools/probe.mjs          read-only route probe
```

Nothing in `app/`, `routes/`, `resources/` or `database/` was touched, so this
branch cannot break a deployment.
