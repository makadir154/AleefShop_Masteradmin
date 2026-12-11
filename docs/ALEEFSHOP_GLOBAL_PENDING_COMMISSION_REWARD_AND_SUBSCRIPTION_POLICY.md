# AleefShop Global Pending Commission & Reward Protection Policy

Status: implementation on the isolated development branch; not a production release authorization.

## 1. Scope

The same seven-day protection policy applies to:
- Live Website / App orders, after delivery and full payment.
- Store Front POS sales, after the sale is fully paid.
- Every enabled business module. The settlement engine is source-type based, not module-specific.

The POS Sale model now opens or refreshes the shared settlement record, so the common POS flow and module-specific POS flows using the Sale model enter the same protection engine. POS commissions are reassessed at the release boundary from persisted sale lines, so product/category/brand scopes are not lost when the sale header is saved before its line items. The standard StorePanel POS controller may also call the service explicitly; the unique source key makes this safe and idempotent.

## 2. Pending ledger entries

The engine creates a settlement envelope and stores individual pending entries for:
- Master Admin / platform order commission.
- Customer loyalty points.
- Pro progression points.
- Affiliate commission / reward entries.
- Reseller referral commission / points.
- Store referral incentives, cashback and other registered reward incentives.

The individual reward/commission ledger entries can be recorded during the observation period, but their status remains `pending`. The legacy `shopping_rewards` path was also corrected: it no longer credits the customer or debits the Store coin balance immediately, even if an older caller requests immediate account posting. The Store coin transaction is provisional too. A pending entry is not a Wallet credit, available balance, withdrawal, or Finance settlement. Money and points retain their own units, beneficiary and currency; they are never combined into one balance.

Existing legacy reward rows are captured by source reference and idempotency key, including the actual `shopping_rewards` enum plus cashback, affiliate, purchase-referral/reseller and store-referral incentive transaction types. Pro progression is tracked separately from customer loyalty; affiliate, reseller and store-referrer beneficiary types remain distinct. Release processing rechecks legacy order reward calculation functions and refuses to mark the umbrella settlement released while a legacy order reward transaction remains pending.

## 3. Seven-day observation and automatic finalization

The observation clock begins:
- Live order: delivered and fully paid.
- POS sale: fully paid. A POS sale created on credit has no eligible-at timestamp until full payment is observed.

`eligible_at = completed_at + 7 days`

A due queue job and scheduled recovery command both attempt settlement. The service locks the settlement row, checks the due timestamp again, checks all active holds, checks the current order/sale state, refreshes eligible ledger entries, and then releases only after all checks pass. Duplicate jobs are safe because source identity and entry idempotency keys are unique.

## 4. Exception monitoring and holds

Automatic review holds are created for refund, return, replacement and similar review states. A confirmed cancellation, failed order or full refund reverses entries that have not been released. If a financial event occurs after release, the engine creates a review-required state; it does not delete the released history or silently rewrite Wallet/Finance balances.

Seller/Vendor Admin can place a manual hold only on a settlement belonging to the authenticated Vendor's current Store. Global Super Admin can place or remove holds across stores. Holds require a reason and are audit logged with actor, timestamp and release reason. A Vendor can remove only their own Vendor hold; Master Admin can remove Vendor or Admin holds. Removing a hold never bypasses the original seven-day due time, order status checks, or any other active hold.

Customer notification is queued by default. The holding Admin/Vendor may uncheck the notification option when Support will contact the customer manually. Both Admin and Vendor workspaces also provide a separate audited manual-notification form; each message is recorded as an event and queued in the notification outbox. Notification delivery is handled by the notification queue/outbox, not by the browser.

## 5. Subscription Management is a separate shared engine

Subscription Management is independent from the 20 business modules. It is a platform service, not a 21st business module. The engine uses generic subject types (Vendor, Store, Provider, Organization) and a configurable plan/component catalogue.

Pricing is calculated from:
`Base Store Plan + Module Add-ons + Feature Packs + Capacity Upgrades`

The recurring subscription price is separate from per-order commission. A contract may have subscription only, commission only, or both through the Commercial Agreement Engine. The subscription catalogue supports configurable billing intervals, trial duration, grace period, invoice snapshots, billing attempts, payment outcomes, renewal, expiry, cancellation and suspension.

Module add-ons, feature packs, capacity upgrades and service modes map to generic typed entitlements. The same entitlement resolver is used across the canonical 20 modules; it does not require a separate subscription engine per module. Store-specific entitlements may narrow Vendor-wide grants, while higher-level platform/country/zone denials remain authoritative.

## 6. Customer and Vendor multi-wallet display contract (HTML_V4 alignment)

HTML_V4's Customer My Account design shows separate Main Wallet, Loyalty Points, Action Rewards, Shopping Rewards, Grade Incentives, Referral Rewards, Promo Rewards, Prize Rewards, Gift/Refund, Pro Points, Boosting Reward and Leadership Commission assets. Each asset has its own Released, Pending and Hold values, redemption eligibility and ledger. Pro Points and social/boosting progression assets are not ordinary cash or shopping tender.

The Ranking Seller Portal separates Pending Qualification Ledger from Released Earnings Ledger and keeps Loyalty, Affiliate Commission, Pro Upgrade Points, Cashback and Leadership Income as different reward sources. The Laravel presentation follows this asset separation; it does not collapse the assets into a single numeric total.

### Vendor wallet presentation

The existing Vendor Cash Wallet (store_wallets / StoreWallet) remains the money and withdrawal wallet. It is not merged with Store Points. The Vendor Wallet page now adds:
- **Vendor Cash / Earnings**: existing released cash earnings, withdrawable balance, pending withdrawal and cash collected.
- **Store Points Main Wallet**: actual persisted stores.coin across the Vendor's owned Stores.
- **Pending Store Point Debits / Credits**: status-0 store_coin_transactions, split by action and asset direction.
- **Available after pending commitments**: a display-only projection calculated as actual Store Points Main Wallet minus pending debits plus pending credits. It is not saved back to stores.coin.
- **Pending Vendor Store Earnings / Master Admin Commission**: Live Order financial settlement deltas grouped by each Store currency. Currency groups are never summed together.
- **Reward / Commission sub-ledgers**: aleefshop_order_reward_entries grouped by reward key, beneficiary, money/points asset type, currency and effective status. A parent settlement in Held/Review status displays its entries as Held even if the individual staging entry remains Pending.
- **Separate reports**: Store Point transaction ledger, order Reward/Commission ledger and Live Order financial settlement ledger. Each row resolves the parent settlement status so an active Hold/Review appears as Held even while the original point/financial transaction itself remains unreleased.

The Vendor wallet screen links to the separate Order Holds / Review workspace. It does not change existing withdrawal routes or the existing StoreWallet cash balance.

### No early main-balance mutation

For order-linked customer point awards, CoinService writes the legacy loyalty entry as pending and prevents users.loyalty_point from increasing at order time. The matching StoreCoinService debit is also recorded with store_coin_transactions.status = 0; because the account-hit flag is false, stores.coin is not reduced.

The Vendor dashboard may display the amount reserved for pending point funding and calculate projected availability, but the real stores.coin remains unchanged. At seven-day release, the existing OrderService::finalCalculationLoyaltyPointAfterDelivered() marks the customer point ledger released, credits the customer's main points balance, marks the StoreCoin transaction released and applies the actual debit to Store main points. Refund/cancellation before release reverses the pending entries without touching the main point balance.

For Live Order money, aleefshop_order_financial_settlements holds the pending store earning, Master Admin commission and rider earning deltas. These are displayed separately by Store currency and released by the financial settlement process only after the common seven-day gate passes.

## 7. Current implementation boundary / release gates

Implemented on the development branch:
- Seven-day Live Order and POS settlement envelope, entry ledger, active holds, event audit and notification outbox.
- Automatic lifecycle holds/reversals and due-settlement recovery.
- Agreement-based Master Admin commission assessment.
- Vendor-side hold/release-own-hold workspace and Master Admin hold workspace.
- Independent subscription catalogue, component pricing, contracts, invoices, entitlements and billing lifecycle service.
- Tests for Vendor hold blocking, Master Admin hold release without bypassing the timer, reversal of pending entries, and optional customer notification.

Still required before production enablement:
- Complete integration verification for every module-specific POS and return/replacement workflow.
- Confirm all affiliate, reseller, Pro and incentive source ledgers are captured with correct beneficiary/type and idempotency mapping in each module.
- Finance posting for released money entries, immutable journal/reversal linkage and reconciliation sign-off.
- Notification worker/provider delivery verification and customer-facing notification templates in all supported languages.
- Vendor and Master Admin authorization tests against real role/store fixtures.
- Vendor multi-wallet page query/ledger tests across pending and held Store points, reward entries and currency-scoped financial settlement rows.
- Full CI run and business/finance acceptance testing in staging.

No production payout, point release or subscription provider charge should be enabled until the above release gates are signed off.
