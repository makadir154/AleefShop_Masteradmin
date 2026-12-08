# AleefShop — Master Admin

Docs and tooling that sit next to the Master Admin console.

| File | Purpose |
|---|---|
| `master-admin-api-contract.md` | The 25 endpoints the console calls, with request/response shapes and the rules they must obey (append-only ledger, approved-rates-only FX, maker-checker, legal gates). Implementation status: **not mounted yet**. |
| `live-api-check-2026-12-08.md` | What `core-sys.aleefshop.com` and `backstage.aleefshop.com` actually answered on 2026-12-08. |
| `branch-merge-plan.md` | Read-only review of `mostofa-Adnan`, `feature/multi-currency`, `staging`, `main` and the recommended merge order (33 conflicts, do not merge blind). |
| `tools/probe.mjs` | Read-only probe: `node probe.mjs https://host` — tells "wrong base URL" apart from "right host, missing routes". |
| `../../public/aleefshop-master-admin.html` | The console itself. Serve it from `public/` so it is same-origin with the API. |

Open the console:

```
https://<admin-host>/aleefshop-master-admin.html
https://<admin-host>/aleefshop-master-admin.html?api=https://core-sys.aleefshop.com
```

The header shows one of three states: **Backend live**, **Host live · contract mismatch**,
or **Demo data**.
