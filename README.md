# AleefShop — Customer Web Storefront (Next.js)

AleefShop customer website: a **new, unique UI/UX design layer** (`src/aleefshop/`) running on top of the existing Laravel API. The old TypeWiseStore / 6amMart-style screens stay in the repository as a fallback and are used only where a module flow still needs them. The Flutter customer, deliveryman and store apps are not touched: every API change is additive and versioned (`/api/v1/...`).

> **বাংলা সারসংক্ষেপ:** এই রিপোজিটরিতে AleefShop-এর নতুন ডিজাইনের কাস্টমার ওয়েবসাইট (Next.js) আছে। পুরনো পেজ/লজিক মুছে ফেলা হয়নি — নতুন ডিজাইন শুধু প্রেজেন্টেশন লেয়ার হিসেবে `src/aleefshop/`-এ থাকে এবং সব API কল অ্যাডাপ্টারের মাধ্যমে হয়। প্রতিটি বিজনেস মডিউল আলাদা *Engine*, নেভিগেশন/কার্ট/চেকআউট/অ্যাকাউন্ট ইভেন্টের জন্য *Hook bus*, আর প্রতিটি API দলের জন্য আলাদা *Adapter* আছে — ভবিষ্যতে নতুন ইন্টিগ্রেশন যোগ করলে পুরনো পেজ ভাঙবে না। হোম, প্রোডাক্ট, স্টোর, কার্ট, চেকআউট (গেস্ট সহ) ও My Account-এর ১৩টি সেকশন নতুন ডিজাইনে তৈরি; বিস্তারিত নিচে।

---

## Quick start

```bash
npm install --legacy-peer-deps
cp .env.example .env.local        # if you keep one locally
NEXT_PUBLIC_BASE_URL=https://staging.aleefshop.com \
NEXT_PUBLIC_SITE_VERSION=1.0.0 \
npm run dev                       # http://localhost:3000
```

| Variable | Purpose |
| --- | --- |
| `NEXT_PUBLIC_BASE_URL` | Laravel API origin (staging: `https://staging.aleefshop.com`). Read by `src/api-manage/MainApi.js` and `src/aleefshop/serverProps.js`. |
| `NEXT_PUBLIC_SITE_VERSION` | Sent with requests and shown to the server for version gating. |
| `NEXT_CLIENT_HOST_URL` | Site origin used by SSR/SEO image URLs. |

Notes for this workspace (2 CPUs / 4 GB): `next build` on the full legacy tree can run out of memory — build with `NODE_OPTIONS=--max-old-space-size=1536` and temporarily set `experimental: { cpus: 2 }` in `next.config.js` (revert after the build, keep the file clean). The production API base is **not** `dev.aleefshop.com` (its `/api` returns non-JSON); use `staging.aleefshop.com`.

---

## How the new design is organised

```
pages/<route>/index.js   thin route: CssBaseline + SEO + MainLayout + one aleefshop component
src/aleefshop/
  Home.js, ProductCard.js, StoreCard.js, RailSection.js, BackHomeBar.js
  shell/      AleefHeader, AleefBottomNav, AleefFooter, ZonePicker, useShellCart
  engines/    registry.js (one engine per business module), index.js (useModuleEngine), contract.js
  hooks/      event bus: HOOK_EVENTS, addHook, runHook, useHook
  adapters/   productAdapter, storeAdapter, cartAdapter, checkoutAdapter
  product/    ProductPage.js
  store/      StoreListPage.js, StorePage.js
  cart/       CartPage, CartSummary, CheckoutPage, CheckoutAddress, OfflinePaymentPanel
  account/    AccountPage + 13 section bodies, accountApi.js, ledgerRows.js
  serverProps.js   shared getServerSideProps (config fetch)
  aleefshop.css    all new-design styles (prefixed `as-`)
```

**Rules that keep future integrations safe**

1. **Pages never call the API directly.** A route renders a component; the component calls an adapter. If an endpoint changes, only the adapter changes.
2. **Every module is an engine.** `src/aleefshop/engines/registry.js` defines `grocery`, `food`, `ecommerce`, `pharmacy`, `parcel` plus a `default` engine; each carries `capabilities` (variants, toppings, deals, prescription, storeCoupons, ...) and `homeSections`. `useModuleEngine()` reads the selected module from localStorage and always returns a valid engine, so no screen ever renders `undefined`.
3. **Every cross-cutting action fires a hook** before it runs. A subscriber gets a mutable request object; it can change it or set `cancel = true`. A failing subscriber is logged and skipped — one broken integration cannot break navigation.
4. **Brand, currency and zone come from the backend** (`business_settings`), never hard-coded: `business_name` (AleefShop), `currency_symbol`, per-country currency/zone, `guest_checkout_status`, `cash_on_delivery`, `additional_charge`, `tax_included`, etc.
5. **Requests pin the module header** (`moduleId`) so `/product/<slug>` and store calls resolve against the chosen module.

### Hook events (`src/aleefshop/hooks/index.js`)

| Event | Fires |
| --- | --- |
| `product:beforeOpen` / `product:beforeAddToCart` | product card click / quick add |
| `store:beforeOpen` / `store:beforeFollow` | store card click / follow toggle (signed-in follow uses `/api/v1/customer/followed-stores`; guests fall back to device storage) |
| `module:beforeSelect` | module switcher |
| `search:beforeSubmit` | search bar submit |
| `account:beforeTabChange` / `account:sectionChange` | My Account navigation |
| `cart:beforeUpdate` / `cart:beforeCoupon` | quantity change / coupon apply |
| `checkout:beforePlace` | before the order is submitted |

Usage:

```js
import { useHook, HOOK_EVENTS } from "aleefshop/hooks";
useHook(HOOK_EVENTS.checkoutBeforePlace, (request) => {
  if (shouldBlock(request.payload)) request.cancel = true;
});
```

To add a new module: add one entry in `registry.js` (capabilities + home sections) and, if it needs new endpoints, one function in the matching adapter. No page edits required.

---

## Routes built in the new design

| Route | Component | Notes |
| --- | --- | --- |
| `/`, `/home` | `Home.js` | Sectioned home (banners, modules, categories, rails of products/stores, top offers near you). |
| `/product/[id]` | `product/ProductPage.js` | Plain items use the new page; items with variants/toppings keep the legacy detail flow. |
| `/store` | `store/StoreListPage.js` | Filtered list (All / Popular / Top rated / New / Offers), zone-gated. |
| `/store/latest`, `/store/popular`, `/store/top-offer-nearby` | `StoreListPage` with `preset` | Curated lists reusing the same card grid; no filter tabs, "All stores →" link back. |
| `/store/[id]` | `store/StorePage.js` | Seller home: cover + logo, follow (account-backed when signed in), verified-seller pill + followers count from `/api/v1/stores/badges`, facts, seller categories, products, store coupons. |
| `/cart` | `cart/CartPage.js` | New cart page (header cart icon opens `/cart`; legacy drawer no longer used). |
| `/checkout` | `cart/CheckoutPage.js` | New checkout when there is **no** `?page=` query. With `?page=cart|parcel|prescription|campaign|buy_now` the legacy components render inside the shell — those module flows are untouched. |
| `/account` | `account/AccountPage.js` | My Account with 13 sections (below). |
| `/track-order`, `/all-brands`, `/profile`, `/rate-and-review/[id]`, `/terms-and-conditions`, `/campaigns`, `/interest`, `/store-registration` | new shell | Shared AleefShop header/footer/bottom nav. |

Every page keeps a back button (`BackHomeBar`, hidden on home); the AleefShop logo / Home button always returns to the main home from any depth.

### My Account — 13 sections

Overview · Profile & KYC · Wallets & full ledger · Rewards & coupons · Invitation & referral · Rank journey · Pro portfolio · Collaboration team · Vendor subscriptions · Digital ledger (Khatabook) · Returns & refunds · Chat & support · Settings & security.

Each section has its own body component and its own endpoint group in `account/accountApi.js` (`/api/v1/customer/account/*`, `/api/v1/customer/rewards`, `/api/v1/customer/referrals`, `/api/v1/customer/kyc`). A 404 means "not deployed on this server yet" and renders a friendly empty state; a 403 means the feature is disabled for that customer. These endpoints live in the Laravel branch `feature/aleefshop-account-sections-v1` and must be deployed to staging before real data appears.

---

## Cart & Checkout rules (agreed behaviour)

- Money maths reuses `src/utils/CustomFunctions.js` helpers (`getSubTotalPrice`, `getProductDiscount`, `getCouponDiscount`, `getTaxableTotalPrice`, `handleDistance`) so the shown total matches the backend's recomputation, and results are rounded to 2 decimals.
- `tax_included = 1` in config → no separate tax line. `additional_charge_status` on → the configured flat charge (৳10 on staging) is added on checkout. Delivery fee comes from the store's delivery settings.
- Cart page shows Subtotal / Product discount / Total. Checkout summary additionally shows Delivery fee / Additional charge / Total — the order is placed with the checkout figure.
- Applied coupon travels Cart → Checkout in **sessionStorage** (`aleefshop:applied-coupon`).
- Guests: allowed when `guest_checkout_status = 1`. A guest id is ensured before checkout renders and is sent with the order payload; guests see Cash on Delivery only (wallet needs a login). `AuthGuard` with `allowGuest` handles this.
- Offline payment options appear only when `/api/v1/offline_payment_method_list` returns methods; digital gateways come from `active_payment_method_list`.
- After a successful order the cart is cleared and a success card shows Order ID, total, payment method, "Track your order" and "Continue shopping".

### API header gotchas

- `zoneId` header **must be a JSON array string**, e.g. `[26]`. A bare `26` makes the Laravel query builder throw `count()` TypeError → HTTP 500.
- `moduleId` header should be the selected module's numeric id.
- Store list calls need a zone (localStorage `zoneid`); without one the store pages open the zone picker instead of showing a backend error.

---

## Backend (Laravel) integration

- Repository: `https://github.com/AleefMart/admin.git`; working branches pushed to the fork `https://github.com/makadir154/AleefShop_Masteradmin.git`:
  - `feature/aleefshop-master-admin-api`
  - `feature/aleefshop-reward-engine-foundation-v1`
  - `feature/aleefshop-account-sections-v1` — +3 migrations, Customer Profile / Wallet / Loyalty / Affiliate / Pro APIs, My Account 13-section endpoints.
- Still missing on the server (frontend already tolerates it):
  - versioned wishlist endpoint (legacy `/api/v1/customer/wish-list/add` is still used),
  - staging deployment of the new store follow + seller badge APIs (`GET/POST/DELETE /api/v1/customer/followed-stores`, `GET /api/v1/stores/badges?ids=`) and the `store_follows` / `stores.verified` migration; until then the store page silently keeps the device-storage follow fallback and hides the verified pill.
- Known backend issue: `GET /api/v1/module` can return `count()` TypeError in `Vendor Query/Builder.php` — the frontend works around it.

Frontend repo remotes: `origin` = `AleefMart/aleefmart-frontend.git` (read-only for this account), `mine` = `makadir154/AleefShop_Masteradmin.git`. Work is committed and pushed to `mine/aleefshop-customer-frontend-work`; **never to `main`**.

---

## Languages

Bengali, English, Arabic, Hindi, Urdu (`public/locales/*`). New-design strings use the existing `react-i18next` keys and fall back to English. Alert: `hi`/`ur` locale files are missing and `bn` lacks ~45 keys (legacy gap; pages still render in English fallback).

---

## Design docs & verification

- `docs/aleefshop-design/DESIGN-REVIEW.md` — master HTML design review.
- `docs/aleefshop-design/FE-REVIEW-AND-GAP-MATRIX.md`, `docs/aleefshop-design/BACKEND-REVIEW-AND-GAP-MATRIX.md` — feature/API gap matrices.
- Verified on staging API with headless Chromium (desktop 1280px + 360px): home, product, store list/detail, store presets, cart, guest checkout + real COD order placed on staging (then cart emptied), legacy `?page=` checkout branches render, My Account shell renders; no console exceptions, no horizontal overflow at 360px.
- Not verified / pending: logged-in saved-address selection and address save (would write to staging customer data), payment-gateway redirects (no gateway keys on staging), offline payment panel (empty method list on staging), real data for the 13 account sections until the Laravel branch is deployed.
