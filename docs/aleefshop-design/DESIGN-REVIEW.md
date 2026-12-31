# AleefShop — Design Doc Review (Google Doc: 1kWdQK81...LrpDc)

সোর্স: Google Doc `https://docs.google.com/document/d/1kWdQK81rqohhDsGqumSpd6oTTcnsqXYvVVIRTYLrpDc/edit`
ডাউনলোড: 929,528 bytes (UTF-8, ~889,740 char)।

## ১. ডকুমেন্টে আসলে কী আছে (৩টি আলাদা জিনিস)

| অংশ | ফাইল (workspace) | সাইজ | কী |
|---|---|---|---|
| A. Standalone prototype | `design/aleefmart-locked-master-v20.html` | ~780 KB (CSS 148 KB, JS 551 KB) | "AleefMart Locked Master V20" — সম্পূর্ণ ক্লিকেবল HTML প্রোটোটাইপ (২১ মডিউল, My Account, Deals, Coupons, Rank, Khatabook, KYC ইত্যাদি) |
| B. Embedded social app | `design/aleefmart-social-v21-6.html` | ~105 KB | `<template id="aleefSocialTemplate">` → `iframe` overlay; আলাদা HTML অ্যাপ "AleefMart Social V21.6" (৭টি ফিড + Creator Studio) |
| C. বাংলা specification | `design/aleefshop-master-spec-bn.txt` | ~109K chars | "ALEEFSHOP Customer Website Master Architecture" (সেকশন ১–২৫) + "MASTER BUILD CONTRACT V1.0" (সেকশন ২৪) |

মোট: ১টি Google Doc-এর ভিতরে ২টি ভিন্ন ব্র্যান্ড/ভার্সনের HTML অ্যাপ + ১টি স্পেক টেক্সট।

## ২. প্রোটোটাইপ রিভিউ

### শক্তি
- ডিজাইন টোকেন (`--s/--i/--v/...`), `.wrap{width:min(1220px,94vw)}`, responsive product grid (2col mobile → 5col 1200px) — পোর্ট করার জন্য পরিষ্কার।
- ফিচার কভারেজ বিশাল: Deals tier, Coupon Market, Rank journey (bronze→silver→gold→platinum), Affiliate, Khatabook/Digital Ledger, Vendor Subscription, Support ticket, Seller portal, KYC camera, Spin & Win, Lucky Draw, Scratch, Group Buy, Subscribe & Save।
- রেন্ডার হয়, JS চলে (আমি ব্রাউজারে চালিয়ে দেখেছি — কোনো ভাঙা UI নেই)।

### সমস্যা ও ঝুঁকি (গুরুত্বপূর্ণ)
1. **ব্র্যান্ড মিসম্যাচ**: পুরো প্রোটোটাইপে "AleefMart" (180 বার), "AleefShop" শূন্য বার। লিংক: `seller.aleefmart.com`, `b2b.aleefmart.com`, `aleefmart.com/p/demo`। ডকুমেন্টের স্পেক বলে AleefShop — live backend-এ `business_name = "AleefShop Trading"`।
2. **মার্কেট মিসম্যাচ**: ডিফল্ট লোকেশন "Dubai Marina", কারেন্সি **AED** (124 বার), পয়েন্ট রুল "100 base points = AED 1" (ব্রাউজারে কনফার্ম করেছি)। live config: country **BD**, currency **৳ (BDT)**, shipping ৳15/km। প্রোটোটাইপে BDT ১৮ বার / ৳ ১ বার — মিক্সড।
3. **100% মক**: `fetch()` / `XMLHttpRequest` = **0**। সব ডেটা `localStorage` (19) + hardcoded demo array + `moduleCatalog`। Backend কানেকশন নেই; কোনো API contract নেই।
4. **ডেমো অ্যাকশন**: `alert('Universal search will route by product, store, service, ride, parcel, B2B or module intent.')`, `alert('Demo support ticket submitted')` — স্পেকের নিজের নিয়ম ("শুধু alert দেখানো Functional নয়") ভাঙে।
5. **কোড স্কেল**: 31 `<script>`, 22 `<style>`, 483 named function, 311 `window.*` গ্লোবাল, 444 id (৩টি duplicate: `releaseMeta`, `spinModal`, `moduleModal`)। একই স্টাইল বারবার override — Next.js-এ পোর্ট করার আগে সাফ করা লাগবে।
6. **XSS/নিরাপত্তা প্যাটার্ন**: 165 `innerHTML`, 17 `insertAdjacentHTML`, 857 inline `onclick`; `printCoupon()` `document.write` করে। ইউজার-ডেটা escape করা থাকে কোথাও কোথাও (`esc`, `escapeHtml`) কিন্তু সব জায়গায় নয় — রিয়েল API ডেটা বসালে অবশ্যই escape বা React rendering ব্যবহার করতে হবে।
7. **অ্যাক্সেসিবিলিটি**: 754 `<button>`-এর বিপরীতে `aria-*` মাত্র 48, `alt=` মাত্র 2 (`<img>` 2)। `viewport`-এ `maximum-scale=1` (জুম বন্ধ — WCAG লঙ্ঘন)। `lang="en"` aunque ডকুমেন্ট বাংলা/ইংরেজি মিক্স।
8. **ডেমো ডেটা**: emoji আইকন (`🛒`, `🍽️`) + ক্যাটাগরি/দোকান demo — স্পেকের "Demo data must be separated from production data" নিয়ম মেনে সরাতে হবে।
9. **ভার্সন/নাম অসঙ্গতি**: বাইরের টাইটেল "Locked Master V20", ভিতরের social অ্যাপ "V21.6", স্পেক "MASTER BUILD CONTRACT V1.0"।

## ৩. স্পেক রিভিউ (সেকশন ১–২৫ + Contract V1.0)

### ভালো দিক
- Layered architecture: Next.js App Router (server component default, TanStack Query + Zustand, Laravel Sanctum) → Laravel 12 REST → MySQL + Redis; Flutter একই API ব্যবহার।
- Additive migration নীতি, transaction-safe, idempotency key, append-only ledger, reversal entry, audit — ফিন্যান্সিয়াল সিস্টেমের জন্য সঠিক নীতি।
- Server-authoritative নিয়ম (spin result backend থেকে, wallet API থেকে, feature flag server-side) স্পষ্ট।
- Phase/Sprint + ২৯ পয়েন্টের acceptance checklist আছে।
- Super Admin control plane-এর তালিকা (homepage section enable/reorder/schedule/rollback, feature flag) ওয়েবসাইট কনফিগের জন্য ভালো বেসলাইন।

### ঝুঁকি ও অসঙ্গতি
1. **API রেজিস্ট্রি বাস্তবের সঙ্গে মেলে না**: স্পেকের اقتراحিত endpoint (`/api/v1/homepage`, `/modules`, `/products`, `/stores`, `/search`, `/social`, `/campaigns`, `/gamification/spins`, `/group-buys`, `/subscriptions`, `/messenger`, `/ai/assistant` ইত্যাদি) live-এ **404**। Live-এ আছে 6amMart-ধাঁচের `/api/v1/config` (200), `/api/v1/categories` (200), `/api/v1/zone/list` (200), `/api/v1/banners` (403 — `zoneId` লাগে), `/api/v1/flash-sales` (403 — `moduleId` লাগে), `/api/v1/customer/order/list` (401)। অর্থাৎ স্পেকের endpoint গুলো নতুন করে বানাতে হবে বা রিয়েল রাউটে ম্যাপ করতে হবে → **Integration Gap Matrix** দরকার (স্পেকেরই শেষ লাইনে এটাই বলা হয়েছে)।
2. **স্কোপ অতিরিক্ত বড়**: ২১টি business module (live-এ ৫টি: grocery, food, pharmacy, ecommerce, parcel), ৭টি social feed + Creator Studio, Live Shopping, ৫টি campaign engine, AleefMate Messenger, AI agent, B2B, Auction, Rental, Khatabook — বর্তমান প্ল্যাটফর্মের তুলনায় এটি অনেক গুণ। ১২–১৪ স্প্রিন্টের প্ল্যানে ₹/সময়ে কিছুই শেষ হবে না, যদি আগে ফেজ-ভিত্তিক MVP ঠিক না হয়।
3. **দুইটি ভিন্ন sprint প্ল্যান**: সেকশন ১৭-এ ১২ স্প্রিন্ট, সেকশন ২২-এ ১৪ স্প্রিন্ট — কোনটি চূড়ান্ত তা ঠিক করতে হবে।
4. **র‍্যাঙ্ক সংখ্যা**: স্পেক/প্রোটোটাইপে "৯টি Rank Demo Login", কিন্তু দৃশ্যমান র‍্যাঙ্ক মাত্র ৪টি (bronze/silver/gold/platinum) + "Pro" আলাদা স্ট্যাটাস। র‍্যাঙ্ক ট্যাক্সোনমি এক জায়গায় লিখিত থাকা দরকার।
5. **ভাষা**: live backend-এ ভাষা শুধু `en`; ডিজাইনে বাংলা/আরবি/হিন্দি/উর্দু অপশন। বাংলা চাইলে backend-এ `bn` ভাষা + Bengali ফন্ট (Hind Siliguri/Noto Sans Bengali) যোগ করতে হবে এবং Flutter অ্যাপেও প্রভাব পড়বে।
6. **লegal/operational**: country-wise legal approval, consent ছাড়া notification নয় — ভালো, কিন্তু data retention/PII (KYC camera, document capture) নীতিমালা আলাদা করা নেই।

## ৪. Live-এর সঙ্গে Gap (সংক্ষেপ)

| এলাকা | Live (আজ) | ডিজাইন/স্পেক | অবস্থা |
|---|---|---|---|
| Modules | ৫টি | ২১টি | বড় gap |
| Storefront/Checkout/Cart | আছে (6amMart API) | নতুন UI + multi-store checkout | UI-layer, API reuse |
| Wallet/Loyalty/Referral | আছে (partial payment, wallet, loyalty) | আলাদা ৪টি লেজার (Reward/Shopping/Pro/Cash) | আংশিক/নতুন |
| Rank/Portfolio/Affiliate | নেই | পুরো journey + seller portal | নতুন |
| Khatabook/Digital Ledger | নেই | পুরো ledger + credit limit + reminder | নতুন |
| Social (feed/live/reels/story/creator) | নেই | ৭ ফিড + Creator Studio | নতুন, বড় |
| Explore & Win (spin/draw/scratch/group buy) | নেই | ৫টি engine | নতুন, ফিন্যান্স-সংবেদনশীল |
| Subscribe & Save | "schedule order" আছে | recurring subscription | নতুন |
| Messenger/AI | support chat আছে | AleefMate + Messenger + AI agents | নতুন |
| Bengali | নেই `en` only | UI-তে বাংলা অপশন | সিদ্ধান্ত দরকার |
| Brand | AleefShop Trading (BDT/BD) | AleefMart / AED / Dubai | **সংশোধন দরকার** |

## ৫. সুপারিশ (পরবর্তী ধাপ)

1. **Brand/Market ঠিক করুন**: প্রোটোটাইপে "AleefMart" → "AleefShop", "Dubai Marina/AED" → "Dhaka/৳" (বা country/zone/currency backend config থেকে আসবে)।
2. **Integration Gap Matrix** বানান: প্রতিটি ডিজাইন-ফিচারের জন্য Existing / Partial / Missing / Upgrade — স্পেকেরই শেষ নির্দেশ।
3. **MVP ফেজিং** (আগে বলুন কোনটি দরকার):
   - Phase A (কম risiko): Header/Mega menu, Homepage sections, Product/Store/Search, Cart/Checkout polish, Account overview — বর্তমান Laravel API reuse করে Next.js UI।
   - Phase B: Rank/Affiliate/Pro + Wallet ledger + Vendor subscription + Khatabook (নতুন API + admin)।
   - Phase C: Social + Live + Creator Studio, Explore & Win, Group Buy, Subscribe & Save, AI/Messenger।
4. **Flutter contract**: সব নতুন API versioned (`/api/v2/...` বা additive fields) — Flutter customer/deliveryman/store অ্যাপ ভাঙবে না।
5. **Staging** লাগবে: COD + digital sandbox, guest checkout, 360px responsive, a11y, SEO/perf যাচাইয়ের জন্য।

## ৬. যেগুলো আমার লাগবে (কনফার্ম করুন)

- Next.js storefront repo, Laravel backend repo, Flutter repo (বা ZIP) — বা staging URL।
- প্রথম ধাপে কোন পেজ/ফিচারগুলো দরকার (Phase A / B / C)।
- বাংলা ভাষা + বাংলা ফন্ট দরকার কি না (backend `bn` language যোগ করতে হবে)।
- "AleefMart" নাম রাখবেন কি না — নাকি সব জায়গায় "AleefShop"।
- পয়েন্ট রুল (১০০ পয়েন্ট = ৳১?) এবং র‍্যাঙ্ক তালিকা চূড়ান্ত।
