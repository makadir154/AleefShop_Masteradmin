# AleefShop — Live API Check রিপোর্ট

তারিখ: ৮ ডিসেম্বর ২০২৬
টার্গেট হোস্ট: `https://core-sys.aleefshop.com` (দ্বিতীয় হোস্ট `https://backstage.aleefshop.com`-ও একই ফল)
কনসোল: `aleefshop-master-admin.html` (v3.0)

---

## ১. এক নজরে ফলাফল

| প্রশ্ন | উত্তর |
|---|---|
| হোস্ট কি লাইভ? | **হ্যাঁ** — Laravel চলছে, রিয়াল ডেটা ফিরছে |
| আমাদের কনসোলের contract (`/api/v1/aleefshop/*`, `/api/v1/admin/*`) আছে? | **না** — ১৯টি রিড-রুটের সবগুলোই `404 route not found` |
| হোস্টে আসলে কী API আছে? | 6amtech-স্টাইলের ভেন্ডর/স্টোর API — `config`, `module`, `zone/list`, `auth/login` |
| তাই কনসোল এখন কী দেখাবে? | হলুদ ব্যানার: “Host answers, contract does not” — সব ব্লক fixture |

অর্থাৎ সংযোগ **সফল**, কিন্তু API **সংস্করণ মিলছে না**। এটা নেটওয়ার্ক সমস্যা নয় — রুট টেবিলের সমস্যা।

---

## ২. কনসোলের ২৫টি endpoint-এর লাইভ ফল

| রুট | ফল |
|---|---|
| `/api/v1/aleefshop/health` | 404 |
| `/api/v1/aleefshop/context` | 404 |
| `/api/v1/aleefshop/rates` | 404 |
| `/api/v1/aleefshop/countries` | 404 |
| `/api/v1/aleefshop/convert` | 404 |
| `/api/v1/admin/global/dashboard` | 404 |
| `/api/v1/admin/countries` (+ `/BD/dashboard`, `/hierarchy`, `/modules`) | 404 |
| `/api/v1/admin/modules/grocery/settings` | 404 |
| `/api/v1/admin/stores`, `/stores/ST-1042/overview`, `/workspaces` | 404 |
| `/api/v1/admin/fx/rates`, `/audit`, `/approvals` | 404 |
| `/api/v1/orders`, `/api/v1/rewards` | 404 |
| ৬টি মিউটেটিং রুট (PUT/POST) | ইচ্ছাকৃতভাবে পাঠানো হয়নি — প্রোডাকশনে write কল ঝুঁকিপূর্ণ |

`404` মানে Laravel নিজেই উত্তর দিচ্ছে “The route … could not be found” — অর্থাৎ অ্যাপ live, কিন্তু রুটগুলো `routes/api.php`-তে নেই।

---

## ৩. হোস্টে বাস্তবে যা চলছে

| পথ | স্টেটাস | কী দেয় |
|---|---|---|
| `/api/v1/config` | 200 | business_name `AleefShop`, country `BD`, currency `৳` |
| `/api/v1/module` | 200 | ৮টি মডিউল — Grocery (৯ স্টোর), Ecommerce (৮), Food Gallery (৩), Pharmacy, Parcel & Delivery, Restaurant, Courier, B2B Market |
| `/api/v1/zone/list` | 200 | ১১টি জোন — Demo Zone, Sylhet, Agrabad, Pakistan, India, Kerala… |
| `/api/v1/auth/login` | 405 (GET) | রুট আছে, শুধু POST |
| `/api/v1/vendor/profile` | 401 | টোকেন গার্ড কাজ করছে |
| `/api/v1/customer/info` | 401 / 500 | গার্ড আছে, এক হোস্টে server error |
| `/api/v1/delivery-man/profile` | 401 | টোকেন গার্ড |
| `/api/v1/admin/*` | 404 | **মাস্টার অ্যাডমিন API নেই** |

---

## ৪. যে দুটি বিষয় এখনই দেখা দরকার

1. **`/storage/logs/laravel.log` পাবলিকলি পড়া যাচ্ছে** (`backstage.aleefshop.com`, HTTP 200, text/plain)। লগে ইউজার ডেটা, SQL, টোকেন থাকতে পারে — এখনই বন্ধ করুন (nginx/apache-এ `location ~ /storage/logs` deny)।
2. **`/horizon` লগইন ছাড়াই খোলা** (`backstage`-এ 200)। Horizon-এ প্রোডাকশনে `Horizon::auth()` গেট বসানো উচিত।
3. ছোটটা: `core-sys`-এ `/admin/` রিডাইরেক্ট `/public/admin` দেখাচ্ছে — ডকুমেন্ট রুট প্রজেক্ট রুটে সেট, `public/`-এ সরানো ভালো।

---

## ৫. এখন দুটি পথ

**পথ ক — নতুন contract ডিপ্লয় (সুপারিশকৃত)**
কনসোল যে ২৫টি রুট আশা করে, সেগুলো `routes/api.php` + controller হিসেবে core-sys-এ বসাতে হবে। তখনই কনসোল পুরোদমে Live verified হবে, FX auto-approval, maker-checker, vendor doc gating — সব আসল ডেটায় চলবে। ডিপ্লয় প্যাকেজ বানিয়ে দিতে পারি।

**পথ খ — কনসোলকে চলমান API-তে রিম্যাপ**
`/api/v1/config`, `/module`, `/zone/list` দিয়ে যেগুলো আসলে পাওয়া যায় (দেশ, জোন, মডিউল, স্টোর সংখ্যা) সেগুলো লাইভ দেখাবে; FX, approval, reward, ledger যেহেতু ওই ব্যাকএন্ডে নেই, সেগুলো fixture-ই থাকবে। দ্রুত ফল, কিন্তু অর্ধেক প্যানেল লাইভ হবে না।

---

## ৬. নিজে যাচাই করার নিয়ম

ব্রাউজারে (একই ফোল্ডারে সার্ভ করে):

```
aleefshop-master-admin.html?api=https://core-sys.aleefshop.com
```

তারপর **Backend & API** পেজে “Test all” — প্রতিটি রুটের আসল স্টেটাস দেখাবে।

কমান্ড লাইন থেকে (রিড-অনলি):

```
node probe.js https://core-sys.aleefshop.com --json out.json
```

---

## ৭. যা ইচ্ছাকৃতভাবে করা হয়নি

- কোনো write/approve কল লাইভ হোস্টে পাঠানো হয়নি।
- কোনো `.env`, লগ বা ইউজার ডেটা পড়া হয়নি — শুধু রুট আছে/নেই তা দেখা হয়েছে।
- কনসোলের ফিক্সচার ডেটা লাইভ বলে দেখানো হয়নি; provenance চিপ আগের মতোই সত্য বলে।
