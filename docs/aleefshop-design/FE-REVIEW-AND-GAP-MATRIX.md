# AleefShop — Frontend Repo Review + Integration Gap Matrix

তারিখ: 2026-12-30
রেফারেন্স: `design/aleefmart-locked-master-v20.html`, `design/aleefshop-master-spec-bn.txt`, `docs/DESIGN-REVIEW.md`
সোর্স রিভিউ:
- GitHub: `https://github.com/AleefMart/aleefmart-frontend.git` (public, default branch `main`, commit `63b5bfd`)
- Staging: `https://dev.aleefshop.com` (200, Next.js, title "AleefShop")
- Backend: `https://backstage.aleefshop.com/api/v1/config` (200)
- Laravel Admin repo: workspace-এ নেই (`C:\xampp\htdocs\admin-mostofa-Adnan-28-NOV-26\admin-mostofa-Adnan` — ইউজারের পিসিতে; রিভিউ করা যায়নি)

## ১. রেপো ফ্যাক্ট (রিভিউ করা অবস্থা)

| বিষয় | মান |
|---|---|
| ট্র্যাক করা ফাইল | 1,296 |
| JS ফাইল (`src` + `pages`) | ~909 |
| `src/components` | 120 ফোল্ডার, 697 `.js` |
| স্ট্যাক | Next.js **13.0.6 (Pages Router)**, React 18, MUI 5, Redux Toolkit, TanStack React Query v3, axios, i18next/react-i18next, firebase, google maps, react-slick, formik |
| এন্ট্রি পেজ | `pages/index.js` → `LandingPage` (marketing/landing), `pages/home/index.js` → `ModuleWiseLayout` (আসল শপ হোম) |
| অন্য পেজ | `product/[id]`, `store` (index, `[id]`, latest, popular, top-offer-nearby), `checkout`, `profile`, `flash-sales`, `campaigns`, `all-brands`, `track-order`, `store-registration`, `deliveryman-registration`, `interest`, পলিসি পেজ |
| API রুট | `src/api-manage/ApiRoutes.js`-এ ~94টি `/api/v1/...` রুট; বেস URL `process.env.NEXT_PUBLIC_BASE_URL` |
| ইমেজ | `next.config.js` → `images.domains: ["bjorn66.com"]` (পুরনো 6amMart ডোমেইন); `<img>` 22 ফাইল, `next/image` 5 ফাইল |
| ভাষা | `src/language`: en (228 key), bn (191 key), ar, es — **hi/ur নেই**; en-এর 45টি key bn-এ missing; backend config-এর `language` array-তে এখন শুধু `en` |
| Build/lint | `eslint.ignoreDuringBuilds: true`; `deploy.sh` `git pull → yarn build → pm2` |

## ২. কোড রিভিউ — যা ভালো
- 6amMart ভিত্তিক পরিণত কোডবেস: লগইন, কার্ট, চেকআউট, অর্ডার, ওয়ালেট, কুপন, ক্যাম্পেইন, স্টোর, পার্সেল, ওয়েব-ভিত্তিক সব ফ্লো ইতিমধ্যে API-এর সঙ্গে বসানো।
- React Query দিয়ে সার্ভার ডেটা, Redux slices (`cart`, `configData`, `languageChange`, `wishList`, `searchFilter` ...) মডুলার।
- Zone ভিত্তিক লেআউট (`ZoneGuard`) ও `useGetConfigData` বর্তমান।

## ৩. কোড রিভিউ — সমস্যা / ঝুঁকি
1. **ডিজাইন বনাম বর্তমান সাইট ওলে ভিন্ন**: staging হোমপেজ এখনো 6amMart landing/marketing হিরো ("Start Your Business", "Watch Demo", 50,149+ users...) + টেলিফোন +8801709191428। ডিজাইনের "সব মডিউল মিক্সড মার্কেটপ্লেস হোম" নেই।
2. **বাগ (স্ক্রিনশটে দেখা)**: হেডারে দুইবার "United Arab Emirates" ফ্ল্যাগ সিলেক্টর; হিরোর নিচে একটি ইমেজ ফাঁকা (broken); কুকি ব্যানার প্রথম স্ক্রিন ঢেকে দিচ্ছে; হিরোর প্যাঁচানো ড্যাশড লাইন।
3. **Hero/landing vs shop/home বিভাজন**: `pages/index.js` marketing landing দেখায়, `pages/home/index.js` আসল শপ — ইউজার হোমে এলে ডিজাইনের মতো মিক্সড শপ পাওয়া যায় না।
4. **ব্র্যান্ড inconsistency**: backend `business_name = "AleefShop Trading"`, currency `৳`, country `BD`, language `["en"]`; কিন্তু ডিজাইনে "AleefMart/AED/Dubai Marina"। কোডে পুরনো "sixam-mart" প্যাকেজ নাম, `bjorn66.com` ইমেজ ডোমেইন, pm2 নাম `6ammart-web-next-js-dev` — সব জায়গায় "AleefShop" করা বাকি।
5. **next/image host**: `backstage.aleefshop.com/storage/...` `images.domains`-এ নেই → `next/image` ব্যবহার করলে ছবি আটকে যাবে (তাই বেশিরভাগ জায়গায় `<img>` — LCP/optimization নেই)।
6. **ভাষা**: bn key 45টি কম, hi/ur অনুপস্থিত, ar/se রুটে RTL যাচাই দরকার; `i18n.js`-এ সব ভাষা static import (বান্ডেল ভারী)। "Google Translate API" স্কিম নেই — স্কিমে নতুন layer দরকার।
7. **Accessibility**: `lang="en"` fixed, অনেক `<img>`-এ `alt` খালি/নেই, ফোকাস/কীবোর্ড মডাল যাচাই হয়নি।
8. **SEO**: `pages/index.js` marketing landing-এর index; shop URL `/home` — সার্চ ইঞ্জিনে ভুল পেজ ইনডেক্স হওয়ার ঝুঁকি। JSON-LD (Product/Store/Breadcrumb) দেখিনি।
9. **বড় bundle**: 697 কম্পোনেন্ট + MUI + firebase + maps + slick একসাথে; performance budget দরকার।
10. **কোনো fetch/আপডেট নেই**: রিভিউ শুধু `main` branch (shallow) দেখে — অন্য branch (`feature/multiccurrenncy`, `staging`, `production`...) তুলনা করা হয়নি।

## ৪. Push / Access ব্লকার
- `gh auth status`: লগইন `makadir154`, scope `repo, read:org, gist`।
- `git push --dry-run origin HEAD:refs/heads/lemon-probe` → **`remote: Permission to AleefMart/aleefmart-frontend.git denied to makadir154`** (403); repo permission `{pull:true, push:false}`।
- অর্থাৎ এই অ্যাকাউন্ট থেকে রেপোতে commit/push করা যাবে না যতক্ষণ না org মালিক `makadir154`-কে write access (collaborator) দেন।
  - বিকল্প: org-এ collaborator invite (write) — রিভিউ/মার্জ আপনার হাতে থাকবে।
  - অথবা আপনি অনুমতি দিলে `makadir154/aleefmart-frontend`-এ fork করে branch push + upstream-এ PR।
- Laravel Admin কোড এই workspace-এ নেই (আপনার PC-র `C:\xampp\...` পাথ)। দরকার: GitHub repo link বা zip।

## ৫. Integration Gap Matrix (ডিজাইন/স্কিম → বাস্তব)

| # | ডিজাইন/স্কিম এলিমেন্ট | বর্তমান অবস্থা (প্রমাণ) | স্ট্যাটাস | করণীয় |
|---|---|---|---|---|
| 1 | মিক্সড-মডিউল হোম (মডিউল ট্যাব, ক্যাটাগরি রেল, ডিল, কুপন, স্টোর কার্ড) | `/` = marketing landing; `/home` = `ModuleWiseLayout` (6amMart স্টাইল) | Partial | নতুন হোম কম্পোনেন্ট (টোকেন-ভিত্তিক), `/`-কে শপ হোম করা |
| 2 | ব্র্যান্ড "AleefShop" সর্বত্র | Staging-এ AleefShop হয়েছে; কোডে `sixam-mart`, `bjorn66.com`, `6ammart` | Partial | ব্র্যান্ড কনস্ট্যান্ট + config-driven logo/নাম |
| 3 | Country/zone → currency/FX | `ZoneGuard`, country flag; currency config ৳ (BD); multi-currency branch আছে (`feature/multiccurrenncy`) | Partial | country→zone→currency→FX এক সুতোয়; seller-এর নিজ currency |
| 4 | ভাষা: en/bn/ar/hi/ur + RTL | en/bn/ar/es ফাইল; backend language=[en]; en-এ 45 bn-key missing; hi/ur নেই | Missing | i18n ঘর + backend language + RTL + Google Translate API (নতুন layer) |
| 5 | প্রোডাক্ট কার্ড ক্লিক → মডিউল ফ্লো → প্রোডাক্ট | `product/[id]` আছে; মডিউল-ভিত্তিক রুট আলাদা নেই | Partial | মডিউল-আওয়ার প্রোডাক্ট রুট (`/grocery/product/[slug]`...) |
| 6 | সেলার/ব্র্যান্ড কার্ড → স্টোর হোম (ব্যানার, লোগো, ফলো, রেটিং, রিভিউ, ভেরিফাইড, নিজের ডেইলি কুপন) | `store/[id]` আছে; ফলো/ভেরিফাইড/ডেইলি কুপন রিভিউ-এ পাওয়া যায়নি | Partial | স্টোর হোম নতুন ডিজাইন + follow API |
| 7 | ব্যাক বাটন ধারাবাহিকতা + লোগো = হোম | ব্রাউজার হিস্ট্রি স্বাভাবিক; explicit breadcrumb-flow নেই | Missing | flow-aware back util + লোগো `<Link href="/">` |
| 8 | Rank (bronze/silver/gold/platinum + 9 demo) + editable enable/disable | `profile`/লয়্যালটি আছে; র‍্যাঙ্ক journey নেই | Missing | নতুন API + অ্যাডমিন CRUD + টগল |
| 9 | Affiliate / Referral / Reselling / B2B | `affiliate-program` কম্পোনেন্ট আছে (আংশিক); B2B/reselling নেই | Partial | API audit + নতুন মডিউল |
| 10 | Wallet ledger (balance + history) | wallet slice/API আছে (6amMart); ledger/append-only reversal নেই | Partial | ledger API/মডেল |
| 11 | Khatabook / credit / partial payment | নেই | Missing | নতুন মডিউল (admin+API+UI) |
| 12 | Vendor subscription (vendor-wise plan + payment history) | নেই | Missing | নতুন API |
| 13 | Deals tier / Coupon Market / Daily coupon | কুপন ফ্লো আছে; tier/daily program নেই | Partial | ক্যাম্পেইন API + UI |
| 14 | Social Commerce (7 feed + Creator Studio) | `aleefmart-social-v21-6.html` আলাদা প্রোটোটাইপ; backend-এ `/social` 404 | Missing | পুরো নতুন (Phase C) |
| 15 | Explore & Win (spin/draw/scratch) | `gamification/spins` live-এ 404 | Missing | নতুন API + anti-abuse |
| 16 | Group Buy / Subscribe & Save | `/group-buys`, `/subscriptions` live-এ 404 | Missing | নতুন মডিউল |
| 17 | AleefMate Messenger / AI | `components/chat` আছে; backend `/messenger`, `/ai/assistant` 404 | Partial | নতুন API |
| 18 | Live Shopping / Creator | নেই | Missing | Phase C |
| 19 | KYC (camera + anti-spoof) | নেই; CAMERA permission ফ্লো দরকার | Missing | ব্যাকএন্ড KYC provider |
| 20 | Multi-country/zone Store, Seller portal (seller.aleefmart.com) | ব্র্যান্ড `aleefmart.com` → `aleefshop.com` হতে হবে | Missing | ডোমেইন/ব্র্যান্ড ঠিক করা |
| 21 | Checkout/COD/digital | আছে (`checkout`, `cash_on_delivery`, `digital_payment` true) | আছে | রিস্টাইল + regression test |
| 22 | API versioning (Flutter না ভাঙে) | `api/v1` ব্যবহৃত; নতুন সব কিছু additive/`v2` | সিদ্ধান্ত | নতুন endpoint `v2` বা additive field |
| 23 | Staging | `dev.aleefshop.com` চালু | আছে | এখানেই deploy/verify |
| 24 | Admin (Super Admin → Laravel → Next.js/Flutter) | Admin কোড পাওয়া যায়নি | অজানা | zip/repo দরকার |

## ৬. প্রস্তাবিত বিল্ড ধাপ (কনফার্মড)
- **Phase A (শুরু)**: Header, মিক্সড হোম, Product, Store, Cart, Checkout, Account (বর্তমান Laravel API reuse); ব্র্যান্ড AleefShop; country/zone→currency; en/bn/ar/hi/ur রেডি; ব্যাক-বাটন ফ্লো।
- **Phase B**: My Account পূর্ণ — Rank, Affiliate, Wallet ledger, Vendor subscription, Khatabook।
- **Phase C**: Social/Live/Explore&Win/Group Buy/Subscribe&Save/AI।

## ৭. যা যাচাই করেছি / করিনি
- যাচাই: repo clone (132 MB), 1,296 tracked ফাইল গণনা, `package.json`/`next.config.js`/i18n/API রুট পড়া, `git push --dry-run` refusal, staging 200 + স্ক্রিনশট, live `/api/v1/config` (লোগো/ভাষা/কারেন্সি), Google Doc অংশ ৩টি।
- যাচাই করিনি: অ্যাপটি লোকালি `npm install && next build` করে চালানো, Flutter অ্যাপ/রেপো, Laravel admin কোড, ডিজাইনের প্রতিটি ইন্টারঅ্যাকশন, ৩৬০px মোবাইল রেন্ডার।
