# AleefShop Subscription, Commission and Growth Revenue Architecture

## Commercial principle

AleefShop earns revenue through multiple independent streams. A Store may owe recurring Platform / POS / system access subscription and per-order commission at the same time. A free initial subscription period never waives the order commission, B2B transaction fee or Stock Partner transaction commission.

## Subscription model

There is one existing Subscription Package master. AleefShop does not create a duplicate package identity. The added plan term describes one existing package with:

- Tier: Basic, Business or Enterprise.
- Billing period: 1, 3, 6 or 12 months.
- Base Store Plan price and currency.
- Optional 0, 3 or 6 initial free subscription months.
- Independent Zone / Nearby / Global service-mode grants.

Recurring price formula:

    Plan Price = Base Store Plan
               + Module Add-ons
               + Feature Packs
               + Capacity Upgrades

Examples:
- Module Add-ons: Grocery ERP, Pharmacy ERP or another existing business module.
- Feature Packs: PO / GRN, Offline POS, Advanced Reports or other billable business workflow.
- Capacity Upgrades: additional Branches, Warehouses, Cash Counters, Staff Seats and other resource quotas.

The pricing calculator quotes components in the plan currency. It subtracts included component quantity before pricing an upgrade. It does not silently convert mixed currencies. A paid conversion must be introduced before supporting mixed-currency component totals.

The calculator accepts the actual subscription start date to determine whether the 3/6 month free period is active. During that period, recurring subscription due is zero; per-order commission remains a separate payable stream.

## Transaction and platform fee streams

Supported revenue streams include:

1. Per-order Store commission: percentage or flat amount.
2. Product promotion / boosting.
3. Store feature-product boosting.
4. Advertisement campaign boosting.
5. Social reach / boosting.
6. Pro Account benefit reversal.
7. B2B platform fee and B2B transaction commission.
8. Stock Partner platform fee and transaction commission.
9. Affiliate product reach / boosting.

Revenue rules can be scoped to Global, Country, Seller Type, Store, Product, Category or Brand. The assessor uses the most-specific matching rule for one revenue stream, then priority and newest rule as tie breakers. This prevents accidental double commission for the same stream. Separate revenue streams can still coexist on one order.

Calculation types:
- percentage: calculation base multiplied by rule percentage.
- flat: fixed amount in the same currency as the transaction.
- credits: fixed Promotion Credit units, not cash or Wallet balance.

Each assessment stores a source idempotency key, source order and order-detail references, rule ID, calculation base, rate/amount, assessed amount, transaction currency and a snapshot of the matched rule. A duplicate event returns the original assessment instead of creating a second assessment.

## Promotion Credits

Promotion Credits are a separately purchased marketing balance. They are not:
- Loyalty Points,
- Action Rewards,
- Pro Shopping / Upgrade Points,
- 10-grade Pro Bonus Points,
- customer wallet cash,
- seller settlement cash,
- ordinary shopping tender.

The new Promotion Credit wallet schema records a unique owner, available balance, lifetime purchase/spend totals and an immutable transaction ledger with idempotency keys. The service releases purchase credits only when called after successful payment-provider settlement; no public API should accept a payment reference as proof of payment. Boost spend is debited under a wallet row lock and fails when the available balance is insufficient. Refunds create a separate positive ledger entry.

Campaign types are Product, Store Feature, Ads, Social and Affiliate Reach. The campaign schema includes draft / submitted / approved / scheduled / active / completed / rejected / cancelled statuses and maker-checker fields. A promotion campaign should not become active until its approval and scheduling workflow is connected to the promotion delivery engine.

## Master Admin workflow

The Global Super Admin controls:
- Existing package's Basic / Business / Enterprise tier, price, billing period, free period and active status.
- Per-package Zone / Nearby / Global access grants.
- Module add-on, feature pack and capacity upgrade price/quantity.
- Revenue streams, scoped target, calculation type, rate, currency, charge basis, priority and effective dates.

Every change includes a reason and writes to the existing AleefShop audit event table when present.

Seller Admin may enable a service mode only if the package explicitly grants it and all higher-level capability policies allow it. Seller Admin cannot add plan features or alter the Master Admin's revenue rule.

## Assessment vs finance posting

A revenue assessment is not a bank transfer or a journal entry. The current PlatformRevenueAssessor creates an idempotent pending assessment and snapshots the selected rule. A later finance-approved settlement integration must:
- verify the order/payment/refund/commission source event,
- reconcile refunds, cancellation and chargebacks,
- convert currencies using the approved rate source where needed,
- post through the existing Finance / Accounting journal service,
- record payment-provider and seller payable settlement references,
- support maker-checker, reversal and reconciliation.

Do not debit Seller wallet, mark a commission paid, or post a journal merely because an order was placed or an assessment exists.

## Current delivery boundary

The Master Admin plan / revenue workspace, plan pricing calculator, revenue rule master, assessment service and Promotion Credit wallet service are added in the development branch. The live payment-provider purchase callback, campaign approval/delivery integration and Finance journal posting are not yet connected. These remain explicit integration gates; they must not be advertised as completed settlement.
