<?php

namespace App\StorePanel\Services\Accounting;

use App\Models\StorePanel\Account;
use App\Models\StorePanel\AccountTransaction;
use App\Models\StorePanel\CourierPayment;
use App\Models\StorePanel\CourierShipment;
use App\Models\StorePanel\CustomerPayment;
use App\Models\StorePanel\EcommerceOrder;
use App\Models\StorePanel\EcommerceOrderRefund;
use App\Models\StorePanel\Expense;
use App\Models\StorePanel\Purchase;
use App\Models\StorePanel\PurchaseReturn;
use App\Models\StorePanel\RestaurantOrder;
use App\Models\StorePanel\SalaryPayment;
use App\Models\StorePanel\Sale;
use App\Models\StorePanel\SaleReturn;
use App\Models\StorePanel\StaffAdvance;
use App\Models\StorePanel\StockAdjustment;
use App\Models\StorePanel\StoreJournal;
use App\Models\StorePanel\StoreJournalEntry;
use App\Models\StorePanel\SupplierPayment;
use App\StorePanel\Helpers\storeConfigHelper;
use Illuminate\Support\Facades\DB;

class AccountingRebuildService
{
    public function __construct(
        private readonly ChartOfAccountsService $coa,
        private readonly AccountingJournalService $journals,
    ) {}

    public function rebuild(?int $storeId = null): array
    {
        $storeId ??= (int) storeConfigHelper::storeId();
        $this->coa->ensureDefaults($storeId);

        $manualIds = StoreJournal::withoutStore()->where('store_id',$storeId)->where('source_type','manual')->pluck('id');
        $systemIds = StoreJournal::withoutStore()->where('store_id',$storeId)->whereNotIn('id',$manualIds)->pluck('id');
        StoreJournalEntry::withoutStore()->where('store_id',$storeId)->whereIn('journal_id',$systemIds)->delete();
        StoreJournal::withoutStore()->where('store_id',$storeId)->whereIn('id',$systemIds)->delete();

        // Historical documents will be replayed, so payment accounts must start
        // from their true configured opening balance rather than the migration cutover balance.
        Account::withoutStore()->where('store_id',$storeId)->get()->each(function(Account $a): void {
            $opening = $a->is_system ? (float)($a->journal_opening_balance ?? 0) : (float)($a->opening_balance ?? 0);
            if (!$a->is_system) $a->journal_opening_balance = $opening;
            $a->current_balance = $opening;
            $a->saveQuietly();
        });

        $counts = [];
        $counts['sales'] = $this->replay(Sale::withoutStore()->where('store_id',$storeId)->orderBy('id')->get(), 'syncSale');
        $counts['sale_returns'] = $this->replay(SaleReturn::withoutStore()->where('store_id',$storeId)->orderBy('id')->get(), 'syncSaleReturn');
        $counts['purchases'] = $this->replay(Purchase::withoutStore()->where('store_id',$storeId)->orderBy('id')->get(), 'syncPurchase');
        $counts['purchase_returns'] = $this->replay(PurchaseReturn::withoutStore()->where('store_id',$storeId)->orderBy('id')->get(), 'syncPurchaseReturn');
        $counts['expenses'] = $this->replay(Expense::withoutStore()->where('store_id',$storeId)->orderBy('id')->get(), 'syncExpense');
        $counts['supplier_payments'] = $this->replay(SupplierPayment::withoutStore()->where('store_id',$storeId)->orderBy('id')->get(), 'syncSupplierPayment');
        $counts['customer_payments'] = $this->replay(CustomerPayment::withoutStore()->where('store_id',$storeId)->orderBy('id')->get(), 'syncCustomerPayment');
        $counts['courier_shipments'] = $this->replay(CourierShipment::withoutStore()->where('store_id',$storeId)->orderBy('id')->get(), 'syncCourierShipment');
        $counts['courier_payments'] = $this->replay(CourierPayment::withoutStore()->where('store_id',$storeId)->orderBy('id')->get(), 'syncCourierPayment');
        $counts['ecommerce_orders'] = $this->replay(EcommerceOrder::withoutStore()->where('store_id',$storeId)->orderBy('id')->get(), 'syncEcommerceOrder');
        $counts['ecommerce_refunds'] = $this->replay(EcommerceOrderRefund::withoutStore()->where('store_id',$storeId)->orderBy('id')->get(), 'syncEcommerceRefund');
        $counts['restaurant_orders'] = $this->replay(RestaurantOrder::withoutStore()->where('store_id',$storeId)->orderBy('id')->get(), 'syncRestaurantOrder');
        $counts['salary_payments'] = $this->replay(SalaryPayment::withoutStore()->where('store_id',$storeId)->orderBy('id')->get(), 'syncSalaryPayment');
        $counts['staff_advances'] = $this->replay(StaffAdvance::withoutStore()->where('store_id',$storeId)->orderBy('id')->get(), 'syncStaffAdvance');
        $counts['stock_adjustments'] = $this->replay(StockAdjustment::withoutStore()->where('store_id',$storeId)->orderBy('id')->get(), 'syncStockAdjustment');

        $cashRows = AccountTransaction::withoutStore()->where('store_id',$storeId)
            ->where(function ($query) {
                $query->whereIn('type', ['cash_deposit', 'cash_withdraw'])
                    ->orWhere(function ($transfer) {
                        $transfer->where('type', 'transfer')->where('dc', 'debit');
                    });
            })
            ->orderBy('id')->get();
        $counts['cash_operations'] = 0;
        foreach ($cashRows as $tx) {
            if ($this->journals->syncAccountCashTransaction($tx)) $counts['cash_operations']++;
        }

        $counts['opening_stock'] = $this->rebuildOpeningStock($storeId);
        $this->journals->recalculateBalances($storeId);
        $counts['journals'] = StoreJournal::withoutStore()->where('store_id',$storeId)->count();
        return $counts;
    }

    private function replay($models, string $method): int
    {
        $count = 0;
        foreach ($models as $model) if ($this->journals->{$method}($model)) $count++;
        return $count;
    }

    private function rebuildOpeningStock(int $storeId): int
    {
        if (!DB::getSchemaBuilder()->hasTable('stock_movements')) return 0;
        $rows = DB::table('stock_movements')->where('store_id',$storeId)->where('movement_type','opening')
            ->select(['id','date','product_id','quantity','cost'])->orderBy('date')->orderBy('id')->get()->groupBy('date');
        if ($rows->isEmpty()) return 0;
        $products = DB::table('items')->where('store_id',$storeId)->whereIn('id',$rows->flatten()->pluck('product_id')->unique())
            ->get(['id','buy_price','cost_price'])->keyBy('id');
        $inventory=$this->coa->byCode('INVENTORY-RESALE'); $equity=$this->coa->byCode('OPENING-STOCK'); if(!$inventory||!$equity) return 0;
        $count=0;
        foreach($rows as $date=>$dayRows){
            $value=round((float)$dayRows->sum(function($r)use($products){$p=$products->get($r->product_id);$cost=(float)($r->cost??0);if($cost<=0)$cost=(float)($p->buy_price??$p->cost_price??0);return (float)$r->quantity*$cost;}),2);
            if($value<=0) continue;
            $sourceId=(int)sprintf('%u',crc32((string)$date));
            if($this->journals->post(['journal_date'=>$date,'source_type'=>'opening_stock','source_id'=>$sourceId,'source_no'=>'OPENING-'.$date,'description'=>'Opening stock '.$date],[
                ['account_id'=>$inventory->id,'debit'=>$value,'narration'=>'Opening inventory'],['account_id'=>$equity->id,'credit'=>$value,'narration'=>'Opening stock equity']
            ]))$count++;
        }
        return $count;
    }
}
