# AleefShop — Laravel Admin Backend রিভিউ ও Gap Matrix

রেপো: https://github.com/AleefMart/admin.git (public, default branch `mostofa-Adnan`, HEAD `abe4331`)
কোড-বেস: Laravel 12 (PHP ^8.2), 4,396 ফাইল, `app/` 901 PHP ফাইল, 135 মডেল, 259 মাইগ্রেশন, `routes/api/v1/api.php`-এ **327টি API রুট**, 38টি API V1 কন্ট্রোলার।
নোট: `routes/api/v2/api.php`-এ মাত্র ১টি রুট (`ls-lib-update`) → v2 কার্যত খালি, তাই নতুন API `/api/v2` বা additive fields দিয়ে যাবে।

## ১. বর্তমানে কী আছে (নিশ্চিত, কোড থেকে)

| ক্ষেত্র | প্রমাণ |
|---|---|
| Multi-currency (পূর্ণাঙ্গ) | `Currency`, `CurrencyExchangeHistory`, `CurrencyPricingRule`, `UserCurrencyPreference`, `UserCurrencyWallet` মডেল; `/currencies`, `/currencies/exchange-rates`, `/currencies/convert`, `/currencies/multi-price`, `/currencies/payment-methods/{code}`, `/currencies/suggest`, `/customer/currency/preference` |
| Country/Zone/Module | `/zone/list`, `/zone/check`, `/module`, `/config/get-zone-id`; Zone/Module admin কন্ট্রোলার |
| Referral / Affiliate | `/customer/affiliate/generate-link`, `request`, `link/list`, `link/details/{id}`; `AffiliateLinkController`, `RefererPointService` (১০-লেভেল রেফারার চেইন), `ref_earning_*` সেটিং |
| Rank/Level | `LevelPoint` মডেল (`level_1..level_10`, type = `shopping` \| `account_upgrade`), admin `LevelPointController`; **কাস্টমার-ফেসিং API নেই** |
| Account Pro / Coin | `/customer/pro/upgrade-account`, `buy-point`, `upgrade-account-by-wallet`, `point/list`, `status`; `AccountProController` |
| Wallet + Loyalty | `/customer/wallet/transactions`, `bonuses`, `add-fund`; `/customer/loyalty-point/balance`, `point-transfer`, `transactions` |
| Cart / Checkout / Order | `customer/cart/*`, `customer/order/place`, `list`, `details`, `cancel`, `track`, `refund-request`, `offline-payment`, `partial_payment_status`, guest checkout |
| Vendor subscription | `/vendor/package-view`, `business_plan`, `subscription/payment/api`, `package-renew`, `cancel-subscription`, `subscription-transaction` |
| Flash sale / campaign / coupon / cashback | `/flash-sales`, `/campaigns/basic`, `/coupon/list`, `/coupon/apply`, `/cashback/list` |
| Messenger (basic) | `/customer/message/list`, `details`, `send`, `search-list` (ConversationController) |
| StorePanel (ERP/POS) | `app/Http/Controllers/StorePanel`-এ 86 কন্ট্রোলার, 108 মডেল — সাপ্লায়ার, পার্চেজ, GRN, খতিয়ান, খরচ, রিটার্ন |

## ২. ডিজাইন/স্পেক বনাম বেকেন্ড Gap Matrix

| # | ফিচার (ডিজাইন) | অবস্থা | প্রমাণ/নোট |
|---|---|---|---|
| 1 | Brand config (AleefShop, ৳, BD) | আছে | `ConfigController@configuration` → `business_name`, `currency_code`, `default_currency`, `multi_currency_status`, `directional` |
| 2 | Multi-language (en/bn/ar/hi/ur) | আংশিক | কোড `language` অ্যারে সাপোর্ট করে; live config-এ শুধু `["en"]` → admin-এ bn/ar/hi/ur যোগ করতে হবে (system_language টেবিল) |
| 3 | Multi-country zone + currency | আছে (কোডে) | live `/api/v1/currencies` এখনো **404** → deploy বাকি |
| 4 | Rank (৯/১০ স্তর) | আংশিক | `level_point` টেবিল আছে, কাস্টমার peek/portfolio API নেই; `/api/v1/customer/pro/status` live-এ 500 |
| 5 | Points rules (enable/disable, editable) | আছে | `loyalty_point_*`, `point_per_currency`, `LevelPoint.status`, admin settings |
| 6 | Affiliate link + earning | আছে | `/customer/affiliate/*`, `RefererPointService` |
| 7 | Wallet ledger | আছে | `/customer/wallet/transactions` (ledger) + `bonuses` + `add-fund` |
| 8 | Vendor subscription plan + payment history | আছে (ভেন্ডরের জন্য) | `/vendor/package-view`, `subscription-transaction` — ডিজাইনের "কাস্টমার ভেন্ডর সাবস্ক্রিপশন কেনে" আলাদা কিছু হলে নতুন API |
| 9 | Khatabook / বাকি খতিয়ান (credit ledger) | নেই (কাস্টমার-ফেসিং) | StorePanel-এ ledger/credit আছে শুধু দোকানের ERP-তে; কাস্টমার credit/due/partial API নেই |
| 10 | Vendor daily coupon programme | নেই | Coupon আছে, কিন্তু per-store "daily coupon" নেই |
| 11 | Store follow / verified seller / seller page | নেই | `follow` = payment gateway callback; verified badge নেই |
| 12 | Social commerce feed / reels / creator studio | নেই | `SocialMedia` = সোশ্যাল লগইন সেটিং, কনটেন্ট ফিড নয় |
| 13 | Live Shopping | নেই | — |
| 14 | Explore & Win (spin/scratch/draw) | নেই | spin/scratch/draw মডেল/রুট শূন্য |
| 15 | Group Buy | নেই | — |
| 16 | Subscribe & Save (কাস্টমার) | নেই | subscription শুধু ভেন্ডর প্যাকেজ |
| 17 | AI Assistant | নেই | — |
| 18 | Reselling / B2B marketplace | নেই | `b2b` শব্দ আছে শুধু StorePanel POS/ERP-তে |
| 19 | KYC (ক্যামেরা + anti-spoof) | নেই | `SupplyProfile`-এ ১টি রেফারেন্স; কাস্টমার KYC API/প্রোভাইডার নেই |
| 20 | Collaboration messenger / meetings | নেই | শুধু সাপোর্ট conversation |
| 21 | Parcel / Deliveryman | আছে | `/parcel-category`, delivery-man routes |
| 22 | API versioning | আংশিক | v2 রুট ১টি; নতুন সব v2-তে যোগ হবে (Flutter ভাঙবে না) |
| 23 | Live deploy ↔ repo সমতা | অমিল | live: `/currencies` 404, `/customer/affiliate/link/list` 302 (লগইন রিডাইরেক্ট), `/order/list` 401; repo: সবই আছে → live-এ পুরনো build |

## ৩. সিদ্ধান্ত / পরের কাজ

1. **Phase A** (Header/Home/Product/Store/Cart/Checkout/Account) — বেকেন্ডে /*প্রায় সবই আছে*/, নতুন দরকার:
   - `GET /api/v1/homepage` (মিক্সড-মডিউল হোম পেলোড) — নতুন, additive
   - `GET /api/v1/stores/{id}/profile` (banner, logo, rating, verified, follow status) + `POST /api/v1/customer/store/{id}/follow` + `GET .../follows`
   - seller "নিজের ডেইলি কুপন": `GET /api/v1/stores/{id}/coupons?date=today` + admin CRUD
   - `GET /api/v1/customer/rank/current` (LevelPoint থেকে, read-only)
2. **Phase B** — Rank/Portfolio, Affiliate (আছে, UI বাকি), Wallet ledger (আছে), Vendor subscription (আছে), **Khatabook API নতুন** (credit/due/partial ledger)।
3. **Phase C** — Social/Live/Explore&Win/Group Buy/Subscribe&Save/AI — সব নতুন ডোমেইন (মাইগ্রেশন + admin + API v2)।
4. **Deploy mismatch**: live backstage.aleefshop.com পুরনো build → repo-র `mostofa-Adnan` deploy না হওয়া পর্যন্ত multi-currency/affiliate API live-এ কাজ করবে না।
5. **Access**: এই রেপোতেও `makadir154`-এর `push:false` (pull only) — কোড push করতে Write access দরকার।

## ৪. যাচাই / যাচাই নয়
- যাচাই: shallow clone + sparse checkout (routes/app/config/migrations), রুট গণনা, 327 রুট, 38 কন্ট্রোলার, 135 মডেল, 259 মাইগ্রেশন, keyword grep, live ৭টি endpoint curl।
- যাচাই নয়: PHPUnit চালানো (php/composer ইনস্টল নেই), `vendor` সহ পুরো কোড, DB সিড ডেটা, admin প্যানেল রেন্ডার, migration-এর প্রকৃত DB state, Flutter অ্যাপের ব্যবহার।
