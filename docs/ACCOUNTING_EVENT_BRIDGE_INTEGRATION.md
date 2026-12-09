# AleefShop Accounting Event Bridge — Storefront and POS Integration

## Existing journal authority
- Journal storage remains the existing `store_journals` and `store_journal_entries`.
- Output VAT posts to the existing `TAX-COLLECTED` liability account.
- Purchase input VAT posts to the existing `TAX-INPUT` asset account.
- Revenue continues to use the existing chart of accounts: `SALES-GROCERY`, `SALES-PHARMACY`, `SALES-RESTAURANT` and `SALES-ECOMMERCE`.
- No new journal, tax ledger, chart-of-accounts or payment master table is introduced.

## Storefront Order model bridge
The public API writes `App\Models\Order`, whereas StorePanel uses `App\Models\StorePanel\EcommerceOrder` for the same existing `orders` table.

The event bridge now:
- listens to API Order updates and delete/void events;
- listens to API OrderDetail and OrderPayment changes and resolves the parent through the existing EcommerceOrder model;
- exposes `AccountingEventBridge::syncOrderTableRecord()` for the checkout completion boundary;
- invokes that explicit sync after all order lines and payment rows have been written, because API checkout bulk-inserts detail rows and those inserts do not emit Eloquent model events;
- uses the same `ecommerce_order` source type and order ID as StorePanel, so it updates the same journal source rather than posting a second parallel journal.

Only Store-owned, non-parcel/non-courier order rows are eligible. Storefront channels are not allowlisted: website, Flutter/mobile, customer-app and future Storefront sources all use the same bridge.

## Revenue and VAT
Online order revenue maps through the existing Store → Module relationship:
- Pharmacy → `SALES-PHARMACY`
- Food / Restaurant → `SALES-RESTAURANT`
- Grocery, Fish-Seafood, Meat and Vegetables-Fruits → `SALES-GROCERY`
- Other module types → existing `SALES-ECOMMERCE` fallback until Finance configures another existing account code.

VAT amount is read from the effective `total_tax_amount` / VAT accessor and posts as a credit to `TAX-COLLECTED`. The source transaction stores the exact Country VAT revision ID and policy version for audit/history.

## Restaurant tenders and items
- Restaurant order items trigger a parent journal rebuild using the existing `restaurant_orders` relation.
- Partial Restaurant tenders are stored in the existing `account_transactions` table. Save/delete events for rows whose `reference_table=restaurant_orders` rebuild the parent Restaurant journal.
- No parallel Restaurant payment table is created.

## POS and online-order conversion
- Grocery, Pharmacy and Restaurant POS sales use the same Country VAT resolver and store VAT amount, rate, mode and policy snapshot.
- When an existing online order is converted to POS, its original VAT, discount, shipping/additional-charge residual and payable total are preserved. The conversion does not re-tax the order.
- Journal sources use the existing source IDs and remain idempotent under the Accounting Journal Service's source-key handling.

## Validation boundary
- Unit tests cover VAT calculations and the existing module-to-revenue mapping.
- The MariaDB CI workflow includes syntax checks for the Accounting Event Bridge and Accounting Journal Service and runs the full Laravel test suite.
- Production/staging migrations and live financial posting have not been executed in this task.


## Idempotency and rebalance
- Journal source identity remains `(store_id, source_type, source_id, source_event)`; `AccountingJournalService::post()` locks and replaces the existing journal entries for that source rather than inserting a second posted journal.
- API Order update, detail and payment model events can request a rebuild; checkout also performs one explicit final sync after all order lines/payment rows exist.
- Restaurant item and account-transaction tender events rebuild the single `restaurant_order` journal using the existing RestaurantOrder and AccountTransaction tables.
- The module revenue mapping is unit-tested and uses exact module_type matches; `fish_seafood` must never be mistaken for Food/Restaurant simply because the word contains the substring `food`.
