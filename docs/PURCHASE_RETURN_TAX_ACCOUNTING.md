# Supplier Purchase Return — Input VAT Reversal

## Existing source masters
- Original supplier bill: existing `store_purchases` / `App\Models\StorePanel\Purchase`.
- Original item cost and returned quantity limits: existing Purchase / PurchaseItem / PurchaseReturnItem records.
- Return header and item ledger: existing `purchase_returns` and PurchaseReturnItem records.
- Accounting: existing Store Journal, Chart of Accounts, `AP-SUPPLIER`, `INVENTORY-RESALE`, `TAX-INPUT`.

No new Purchase, Supplier, Inventory or Tax master is introduced.

## Return calculation
For a Purchase-linked return, Laravel ignores submitted line unit costs and reloads them from the linked PurchaseItem. It also verifies product, unit and Purchase ownership and locks the Purchase during the return operation.

The server derives:
1. Return gross subtotal = sum of returned quantity × original PurchaseItem unit cost.
2. Allocated discount = the remaining original Purchase discount allocated proportionally over the remaining original goods value. The final return receives any remaining discount-rounding cents.
3. Return taxable base = return gross subtotal − allocated discount.
4. Return input VAT = the remaining original Purchase VAT allocated over the remaining original post-discount taxable base. The final return receives any remaining VAT-rounding cents.
5. Supplier return total = return taxable base + allocated input VAT.

Completed prior returns are included in the remaining gross, discount and VAT calculation. The existing quantity-return validation remains active to prevent returning more units than were purchased.

A direct/manual return without a linked Purchase invoice carries zero input VAT and zero source discount. This prevents a browser-submitted amount from fabricating a supplier tax credit.

## Journal posting
For a completed Purchase Return:
- Debit `AP-SUPPLIER` for the supplier payable reduction (net inventory + reversed input VAT).
- Credit `INVENTORY-RESALE` for the returned inventory net of allocated discount.
- Credit `TAX-INPUT` for the original supplier input VAT being reversed.

The journal stays balanced and uses the existing `purchase_return` source key, so repeated event callbacks update the same journal source rather than creating a second ledger.

## Data compatibility
A guarded additive migration adds only missing `discount`, `vat`, `vat_type` and `vat_percent` fields to the existing `purchase_returns` table. Existing historic returns default to zero VAT/discount and remain unchanged.

## Validation
Unit tests cover partial return allocation, final-rounding-cent allocation, full VAT reversal, over-return rejection and direct/manual return tax handling. CI includes syntax checks, full MariaDB migration run and the Laravel test suite.
