#!/usr/bin/env node
/* AleefShop — read-only API probe.
 *
 *   node probe.mjs https://core-sys.aleefshop.com
 *   node probe.mjs https://core-sys.aleefshop.com --cookie "laravel_session=..." --bearer <token>
 *   node probe.mjs https://core-sys.aleefshop.com --write          # sends PUT/POST too
 *   node probe.mjs https://core-sys.aleefshop.com --json out.json
 *
 * Read-only by default: mutating routes are reported as "skipped".
 * Never prints response bodies beyond 120 characters, so tokens in payloads stay out of logs.
 */

const args = process.argv.slice(2);
const BASE = (args.find((a) => /^https?:\/\//.test(a)) || "").replace(/\/+$/, "");
const flag = (name) => {
  const i = args.indexOf(name);
  return i >= 0 ? args[i + 1] : "";
};
const COOKIE = flag("--cookie");
const BEARER = flag("--bearer");
const WRITE = args.includes("--write");
const JSONOUT = flag("--json");

const ENDPOINTS = [
  { m: "GET", p: "/api/v1/aleefshop/health", auth: "public" },
  { m: "GET", p: "/api/v1/aleefshop/context", auth: "public" },
  { m: "GET", p: "/api/v1/aleefshop/rates", auth: "public" },
  { m: "GET", p: "/api/v1/aleefshop/countries", auth: "public" },
  { m: "GET", p: "/api/v1/aleefshop/convert?amount=10&from=AED&to=BDT", auth: "public" },
  { m: "GET", p: "/api/v1/admin/global/dashboard", auth: "admin" },
  { m: "GET", p: "/api/v1/admin/countries", auth: "admin" },
  { m: "GET", p: "/api/v1/admin/countries/BD/dashboard", auth: "admin" },
  { m: "GET", p: "/api/v1/admin/countries/BD/hierarchy", auth: "admin" },
  { m: "GET", p: "/api/v1/admin/countries/BD/modules", auth: "admin" },
  { m: "PUT", p: "/api/v1/admin/countries/BD/modules/grocery", auth: "admin+approve" },
  { m: "GET", p: "/api/v1/admin/modules/grocery/settings", auth: "admin" },
  { m: "PUT", p: "/api/v1/admin/modules/grocery/settings/draft", auth: "admin" },
  { m: "POST", p: "/api/v1/admin/modules/grocery/settings/publish", auth: "admin+approve" },
  { m: "GET", p: "/api/v1/admin/stores", auth: "admin" },
  { m: "GET", p: "/api/v1/admin/stores/ST-1042/overview", auth: "admin" },
  { m: "GET", p: "/api/v1/admin/workspaces", auth: "admin" },
  { m: "GET", p: "/api/v1/admin/fx/rates", auth: "admin" },
  { m: "POST", p: "/api/v1/admin/fx/refresh", auth: "admin" },
  { m: "PUT", p: "/api/v1/admin/fx/settings", auth: "admin+approve" },
  { m: "GET", p: "/api/v1/admin/audit", auth: "admin" },
  { m: "GET", p: "/api/v1/admin/approvals", auth: "admin" },
  { m: "GET", p: "/api/v1/admin/vendors", auth: "admin" },
  { m: "GET", p: "/api/v1/admin/addons", auth: "admin" },
  { m: "GET", p: "/api/v1/admin/ledger", auth: "admin" },
  { m: "GET", p: "/api/v1/admin/rewards/summary", auth: "admin" },
  { m: "GET", p: "/api/v1/admin/legal", auth: "admin" },
  { m: "GET", p: "/api/v1/admin/config", auth: "admin" },
  { m: "GET", p: "/api/v1/admin/release", auth: "admin" },
  { m: "GET", p: "/api/v1/orders", auth: "customer" },
  { m: "GET", p: "/api/v1/rewards", auth: "customer" },
  { m: "POST", p: "/api/v1/payments/test/webhook", auth: "signature" },
];

/* Routes that any AleefShop host should answer even before the contract is implemented.
   Used to tell "wrong base URL" apart from "right host, missing routes". */
const REFERENCE = [
  { m: "GET", p: "/api/v1/config" },
  { m: "GET", p: "/api/v1/module" },
  { m: "GET", p: "/api/v1/zone/list" },
];

if (!BASE) {
  console.error("usage: node probe.mjs https://host [--cookie ..] [--bearer ..] [--write] [--json out.json]");
  process.exit(2);
}

async function hit(e, allowWrite = true) {
  if (e.m !== "GET" && !allowWrite) return { ...e, status: "skipped", detail: "mutating — pass --write" };
  const t0 = Date.now();
  const headers = { Accept: "application/json", "X-Requested-With": "XMLHttpRequest" };
  if (COOKIE) headers.Cookie = COOKIE;
  if (BEARER) headers.Authorization = "Bearer " + BEARER;
  const ctrl = new AbortController();
  const timer = setTimeout(() => ctrl.abort(), 12000);
  try {
    const res = await fetch(BASE + e.p, { method: e.m, headers, signal: ctrl.signal, redirect: "manual" });
    clearTimeout(timer);
    const text = await res.text();
    let json = null;
    try { json = text ? JSON.parse(text) : null; } catch { /* html or empty */ }
    const ct = res.headers.get("content-type") || "";
    return {
      ...e, status: res.status, ms: Date.now() - t0, ct,
      json: !!json,
      keys: json && typeof json === "object" && !Array.isArray(json) ? Object.keys(json).slice(0, 6) : null,
      sample: text.slice(0, 120).replace(/\s+/g, " "),
    };
  } catch (err) {
    clearTimeout(timer);
    return { ...e, status: "ERR", detail: err.name === "AbortError" ? "timeout" : err.message, ms: Date.now() - t0 };
  }
}

const results = [];
console.log(`BASE ${BASE}`);
console.log(`auth ${COOKIE ? "cookie" : BEARER ? "bearer" : "none"} | write ${WRITE} | routes ${ENDPOINTS.length}\n`);

for (const e of REFERENCE) {
  const r = await hit(e);
  console.log(String(r.status).padEnd(7), r.m.padEnd(5), r.p, "|", r.json ? "json" : r.ct || "", r.sample.slice(0, 60));
  results.push({ ...r, group: "reference" });
}

console.log("");
for (const e of ENDPOINTS) {
  const r = await hit(e, WRITE);
  console.log(String(r.status).padEnd(7), r.m.padEnd(5), r.p, "|", r.json ? "json" : r.ct || "", r.detail || "");
  results.push({ ...r, group: "contract" });
}

const contract = results.filter((r) => r.group === "contract");
const jsonCount = contract.filter((r) => r.json).length;
const http200 = contract.filter((r) => r.status === 200).length;
const guarded = contract.filter((r) => r.status === 401 || r.status === 403).length;
const missing = contract.filter((r) => r.status === 404).length;

const verdict =
  http200 === 0 && jsonCount === 0
    ? "NO API at this base URL (nothing answered JSON)"
    : http200 === 0
      ? "ROUTES MISSING — host answers JSON 404/405 but the contract is not registered"
      : missing > 0
        ? "PARTIAL — contract is mounted, some routes still missing"
        : "FULL — contract mounted end to end";

console.log(`\n${JSON.stringify({ base: BASE, tested: contract.length, http200, guarded, missing, jsonCount, verdict }, null, 1)}`);
if (JSONOUT) {
  const fs = await import("node:fs");
  fs.writeFileSync(JSONOUT, JSON.stringify({ summary: { base: BASE, http200, guarded, missing, jsonCount, verdict }, results }, null, 1));
  console.log(`written ${JSONOUT}`);
}
