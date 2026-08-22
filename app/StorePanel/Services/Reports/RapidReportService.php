<?php

namespace App\StorePanel\Services\Reports;

use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\StorePanel\Account;
use App\Models\StorePanel\CustomerPayment;
use App\Models\StorePanel\CustomerPaymentAllocation;
use App\Models\StorePanel\Expense;
use App\Models\StorePanel\ExpenseType;
use App\Models\StorePanel\Product;
use App\Models\StorePanel\ProductBatch;
use App\Models\StorePanel\Purchase;
use App\Models\StorePanel\PurchaseItem;
use App\Models\StorePanel\PurchaseReturn;
use App\Models\StorePanel\Sale;
use App\Models\StorePanel\SaleItem;
use App\Models\StorePanel\SalePayment;
use App\Models\StorePanel\SaleReturn;
use App\Models\StorePanel\SalarySheet;
use App\Models\StorePanel\StockMovement;
use App\Models\StorePanel\StockTransfer;
use App\Models\StorePanel\StoreJournal;
use App\Models\StorePanel\StoreJournalEntry;
use App\Models\StorePanel\Supplier;
use App\Models\StorePanel\SupplierPayment;
use App\Models\StorePanel\SupplierPaymentAllocation;
use App\Models\StorePanel\User;
use App\Models\StorePanel\VendorEmployee;
use App\Models\StorePanel\Warehouse;
use App\Models\StorePanel\WarehouseStock;
use App\StorePanel\Helpers\storeConfigHelper;
use App\StorePanel\Support\RapidReportCatalog;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class RapidReportService
{
    public function title(string $slug): string { return RapidReportCatalog::title($slug); }

    public function generate(string $slug, Request $request): array
    {
        [$from,$to] = $this->dates($request,$slug);
        $title = $this->title($slug);
        $data = match ($slug) {
            'customer-statement','customer-detail-statement' => $this->customerStatement($title,$from,$to,$request,$slug==='customer-detail-statement'),
            'supplier-statement','supplier-detail-statement' => $this->supplierStatement($title,$from,$to,$request,$slug==='supplier-detail-statement'),
            'customer-collection' => $this->customerCollection($title,$from,$to,$request),
            'aged-accounts-receivable' => $this->agedReceivable($title,$to),
            'aged-accounts-payable' => $this->agedPayable($title,$to),
            'customer-ledger' => $this->customerLedger($title,$to,$request),
            'supplier-ledger' => $this->supplierLedger($title,$to,$request),
            'receivable-report' => $this->receivableMovement($title,$from,$to,$request),
            'payable-report' => $this->payableMovement($title,$from,$to,$request),
            'sales-register' => $this->salesRegister($title,$from,$to,$request),
            'month-to-date-sales' => $this->monthSales($title,$from,$to),
            'sale-wise-profit-loss' => $this->saleProfit($title,$from,$to,$request),
            'item-wise-sales' => $this->itemWiseSales($title,$from,$to,$request),
            'representative-wise-sales' => $this->representativeSales($title,$from,$to,$request),
            'supplier-wise-sales' => $this->supplierWiseSales($title,$from,$to,$request),
            'item-sale-summary' => $this->itemSaleSummary($title,$from,$to,$request),
            'warehouse-wise-item-sale-summary' => $this->warehouseItemSaleSummary($title,$from,$to,$request),
            'customer-wise-item-profit' => $this->customerItemProfit($title,$from,$to,$request),
            'top-sold-items' => $this->topSold($title,$from,$to,$request),
            'order-top-sold-items' => $this->onlineTopSold($title,$from,$to,$request),
            'purchase-register' => $this->purchaseRegister($title,$from,$to,$request),
            'supplier-wise-purchase' => $this->supplierWisePurchase($title,$from,$to,$request),
            'item-wise-purchase' => $this->itemWisePurchase($title,$from,$to,$request),
            'profit-loss-statement' => $this->profitLoss($title,$from,$to),
            'todays-transaction' => $this->todaysTransaction($title,$from,$to),
            'cash-book' => $this->cashBook($title,$from,$to,$request),
            'day-closing' => $this->dayClosing($title,$from,$to),
            'cashier-wise-cash-summary' => $this->cashierSummary($title,$from,$to,$request),
            'balance-sheet' => $this->balanceSheet($title,$to),
            'trial-balance' => $this->trialBalance($title,$to),
            'expense-detail','expense-summary' => $this->expenseReport($title,$slug,$from,$to,$request),
            'stock-report' => $this->stockReport($title,$request),
            'stock-batch-report' => $this->stockBatch($title,$request),
            'stock-item-summary' => $this->stockSummary($title,$request),
            'stock-transaction-report' => $this->stockTransactions($title,$from,$to,$request),
            'stock-transfer-report' => $this->stockTransfers($title,$from,$to,$request),
            'tax-computation' => $this->taxComputation($title,$from,$to),
            'income-report' => $this->incomeReport($title,$from,$to),
            'account-statement' => $this->accountStatement($title,$from,$to,$request),
            'employee-report' => $this->employeeReport($title,$to,$request),
            'salary-report' => $this->salaryReport($title,$from,$to),
            'asset-value-report' => $this->assetValueReport($title,$to),
            default => abort(404,'Unknown report.'),
        };
        $data['title']=$title; $data['slug']=$slug; $data['range']=$this->rangeLabel($request,$from,$to,$slug);
        $data['orientation']=$data['orientation']??'landscape';
        $this->flattenExport($data);
        return $data;
    }

    /** @return array{0:Carbon,1:Carbon} */
    private function dates(Request $request,string $slug): array
    {
        $now=now();
        if($request->filled('month')){ try{$m=Carbon::createFromFormat('Y-m',(string)$request->month); return [$m->copy()->startOfMonth(),$m->copy()->endOfMonth()];}catch(\Throwable){} }
        if($request->filled('as_of')){ $d=$this->date($request,'as_of',$now); return [Carbon::create(2000,1,1)->startOfDay(),$d->copy()->endOfDay()]; }
        if($request->filled('date')){ $d=$this->date($request,'date',$now); return [$d->copy()->startOfDay(),$d->copy()->endOfDay()]; }
        $mode=(string)$request->input('date_mode');
        if($mode==='today') return [$now->copy()->startOfDay(),$now->copy()->endOfDay()];
        if($mode==='yearly'){ $y=max(2000,min(2100,(int)$request->input('year',$now->year))); $d=Carbon::create($y,1,1); return [$d->copy()->startOfYear(),$d->copy()->endOfYear()]; }
        if($mode==='monthly'){ try{$m=Carbon::createFromFormat('Y-m',(string)$request->input('month',$now->format('Y-m')));}catch(\Throwable){$m=$now->copy();} return [$m->copy()->startOfMonth(),$m->copy()->endOfMonth()]; }
        if($mode==='custom'||$request->filled('from')||$request->filled('to')){ $f=$this->date($request,'from',$now->copy()->startOfMonth())->startOfDay(); $t=$this->date($request,'to',$now)->endOfDay(); if($f->gt($t))[$f,$t]=[$t->copy()->startOfDay(),$f->copy()->endOfDay()]; return [$f,$t]; }
        if(in_array($slug,['aged-accounts-receivable','aged-accounts-payable','customer-ledger','supplier-ledger','balance-sheet','trial-balance','stock-batch-report'],true)) return [Carbon::create(2000,1,1)->startOfDay(),$now->copy()->endOfDay()];
        return [$now->copy()->startOfMonth(),$now->copy()->endOfDay()];
    }
    private function date(Request $r,string $key,Carbon $fallback): Carbon { try{return $r->date($key)?->copy()??$fallback->copy();}catch(\Throwable){return $fallback->copy();} }
    private function rangeLabel(Request $r,Carbon $from,Carbon $to,string $slug): string
    {
        if($slug==='stock-batch-report') return 'Current stock position';
        if(in_array($slug,['aged-accounts-receivable','aged-accounts-payable','customer-ledger','supplier-ledger','balance-sheet','trial-balance','employee-report','asset-value-report'],true)) return 'As of '.$to->format('d M Y');
        if($slug==='month-to-date-sales'||$r->filled('month')) return 'Month: '.$from->format('F Y');
        return $from->isSameDay($to)?'Date: '.$from->format('d M Y'):'From '.$from->format('d M Y').' to '.$to->format('d M Y');
    }

    private function table(array $headings,iterable $rows,array $summary=[],array $money=[]): array
    { return ['layout'=>'table','headings'=>$headings,'rows'=>collect($rows)->values(),'summary'=>$summary,'money_headings'=>$money]; }
    private function sections(iterable $sections,array $summary=[]): array
    { return ['layout'=>'sections','sections'=>collect($sections)->values(),'summary'=>$summary,'headings'=>[],'rows'=>collect(),'money_headings'=>[]]; }

    private function sales(Carbon $from,Carbon $to,Request $r): Collection
    {
        return Sale::query()->with(['customer','user','items.product.category','payments'])
            ->where('status','!=','cancelled')->whereBetween('sale_date',[$from->toDateString(),$to->toDateString()])
            ->when($r->integer('customer_id'),fn($q,$id)=>$q->where('customer_id',$id))->orderBy('sale_date')->orderBy('id')->get();
    }
    private function purchases(Carbon $from,Carbon $to,Request $r): Collection
    {
        return Purchase::query()->with(['supplier','user','items.product'])->where('status','!=','cancelled')
            ->whereBetween('purchase_date',[$from->toDateString(),$to->toDateString()])
            ->when($r->integer('supplier_id'),fn($q,$id)=>$q->where('supplier_id',$id))->orderBy('purchase_date')->orderBy('id')->get();
    }
    private function saleItemRows(Collection $sales,Request $r): Collection
    {
        return $sales->flatMap(function(Sale $sale)use($r){ return $sale->items->filter(fn($i)=>!$r->integer('product_id')||(int)$i->product_id===$r->integer('product_id'))->map(fn($i)=>[
            'sale_id'=>$sale->id,'date'=>optional($sale->sale_date)->format('d-M-Y'),'invoice'=>$sale->invoice_no,'customer'=>$sale->customer?->display_name??$sale->customer?->name??'Walk-in','cashier'=>$sale->user?->display_name??$sale->user?->name??'-','product_id'=>$i->product_id,'item'=>$i->product?->name??'#'.$i->product_id,'category'=>$i->product?->category?->name??'-','qty'=>(float)$i->qty,'rate'=>(float)$i->unit_price,'sales'=>(float)$i->line_total,'cost'=>(float)$i->buy_total,'profit'=>(float)$i->line_total-(float)$i->buy_total,
        ]); });
    }

    private function customerStatement(string $title,Carbon $from,Carbon $to,Request $r,bool $detail): array
    {
        $customers=User::forCurrentStore()->when($r->integer('customer_id'),fn($q,$id)=>$q->whereKey($id))->orderBy('name')->get();
        $sections=$customers->map(function(User $c)use($from,$to,$detail){
            $opening=$this->customerBalanceAt($c,$from->copy()->subDay()); $running=$opening; $rows=collect();
            Sale::query()->where('customer_id',$c->id)->where('status','!=','cancelled')->whereBetween('sale_date',[$from->toDateString(),$to->toDateString()])->with('items.product')->get()->each(function($s)use($rows,$detail){
                if($detail){ foreach($s->items as $i)$rows->push(['_date'=>$s->sale_date,'_sort'=>1,'Date'=>optional($s->sale_date)->format('d-M-Y'),'Invoice / Payment'=>$s->invoice_no,'Description'=>$i->product?->name??'Sale item','Qty'=>(float)$i->qty,'Rate'=>(float)$i->unit_price,'Charge'=>(float)$i->line_total,'Payment / Return'=>0]); }
                else $rows->push(['_date'=>$s->sale_date,'_sort'=>1,'Date'=>optional($s->sale_date)->format('d-M-Y'),'Invoice / Payment'=>$s->invoice_no,'Description'=>'Sale','Charge'=>(float)$s->total,'Payment / Return'=>0]);
            });
            SaleReturn::query()->where('customer_id',$c->id)->where('status','!=','cancelled')->whereBetween('return_date',[$from->toDateString(),$to->toDateString()])->get()->each(fn($x)=>$rows->push(['_date'=>$x->return_date,'_sort'=>2,'Date'=>optional($x->return_date)->format('d-M-Y'),'Invoice / Payment'=>$x->return_no,'Description'=>'Sales Return','Qty'=>'','Rate'=>'','Charge'=>0,'Payment / Return'=>(float)$x->total]));
            CustomerPayment::query()->where('customer_id',$c->id)->whereBetween('payment_date',[$from->toDateString(),$to->toDateString()])->get()->each(fn($p)=>$rows->push(['_date'=>$p->payment_date,'_sort'=>3,'Date'=>optional($p->payment_date)->format('d-M-Y'),'Invoice / Payment'=>$p->payment_no,'Description'=>'Payment','Qty'=>'','Rate'=>'','Charge'=>0,'Payment / Return'=>max(0,(float)$p->amount-(float)$p->advance_amount)+(float)$p->discount]));
            $rows=$rows->sortBy(fn($x)=>[(string)$x['_date'],$x['_sort']])->values()->map(function($x)use(&$running){$running+=(float)$x['Charge']-(float)$x['Payment / Return'];$x['Balance']=$running;unset($x['_date'],$x['_sort']);return $x;});
            $heads=$detail?['Date','Invoice / Payment','Description','Qty','Rate','Charge','Payment / Return','Balance']:['Date','Invoice / Payment','Description','Charge','Payment / Return','Balance'];
            return ['title'=>$c->display_name??$c->name??'Customer #'.$c->id,'meta'=>['Opening Balance'=>$opening],'headings'=>$heads,'money_headings'=>['Rate','Charge','Payment / Return','Balance'],'rows'=>$rows,'summary'=>['Closing Balance'=>$running]];
        });
        return $this->sections($sections,['Customers'=>$sections->count()]);
    }

    private function supplierStatement(string $title,Carbon $from,Carbon $to,Request $r,bool $detail): array
    {
        $suppliers=Supplier::query()->when($r->integer('supplier_id'),fn($q,$id)=>$q->whereKey($id))->orderBy('name')->get();
        $sections=$suppliers->map(function(Supplier $s)use($from,$to,$detail){
            $opening=$this->supplierBalanceAt($s,$from->copy()->subDay());$running=$opening;$rows=collect();
            Purchase::query()->where('supplier_id',$s->id)->where('status','!=','cancelled')->whereBetween('purchase_date',[$from->toDateString(),$to->toDateString()])->with('items.product')->get()->each(function($p)use($rows,$detail){
                if($detail){foreach($p->items as $i)$rows->push(['_date'=>$p->purchase_date,'_sort'=>1,'Date'=>optional($p->purchase_date)->format('d-M-Y'),'Invoice / Payment'=>$p->po_number,'Description'=>$i->product?->name??'Purchase item','Qty'=>(float)$i->qty,'Rate'=>(float)$i->unit_cost,'Charge'=>(float)$i->line_total,'Payment / Return'=>0]);}
                else $rows->push(['_date'=>$p->purchase_date,'_sort'=>1,'Date'=>optional($p->purchase_date)->format('d-M-Y'),'Invoice / Payment'=>$p->po_number,'Description'=>'Purchase','Charge'=>(float)$p->total,'Payment / Return'=>0]);
            });
            PurchaseReturn::query()->where('supplier_id',$s->id)->where('status','!=','cancelled')->whereBetween('return_date',[$from->toDateString(),$to->toDateString()])->get()->each(fn($x)=>$rows->push(['_date'=>$x->return_date,'_sort'=>2,'Date'=>optional($x->return_date)->format('d-M-Y'),'Invoice / Payment'=>$x->return_no,'Description'=>'Purchase Return','Qty'=>'','Rate'=>'','Charge'=>0,'Payment / Return'=>(float)$x->total]));
            SupplierPayment::query()->where('supplier_id',$s->id)->whereBetween('payment_date',[$from->toDateString(),$to->toDateString()])->get()->each(fn($p)=>$rows->push(['_date'=>$p->payment_date,'_sort'=>3,'Date'=>optional($p->payment_date)->format('d-M-Y'),'Invoice / Payment'=>$p->payment_no,'Description'=>'Payment','Qty'=>'','Rate'=>'','Charge'=>0,'Payment / Return'=>max(0,(float)$p->amount-(float)$p->advance_amount)]));
            $rows=$rows->sortBy(fn($x)=>[(string)$x['_date'],$x['_sort']])->values()->map(function($x)use(&$running){$running+=(float)$x['Charge']-(float)$x['Payment / Return'];$x['Balance']=$running;unset($x['_date'],$x['_sort']);return $x;});
            $heads=$detail?['Date','Invoice / Payment','Description','Qty','Rate','Charge','Payment / Return','Balance']:['Date','Invoice / Payment','Description','Charge','Payment / Return','Balance'];
            return ['title'=>$s->name,'meta'=>['Opening Balance'=>$opening],'headings'=>$heads,'money_headings'=>['Rate','Charge','Payment / Return','Balance'],'rows'=>$rows,'summary'=>['Closing Balance'=>$running]];
        });
        return $this->sections($sections,['Suppliers'=>$sections->count()]);
    }

    private function customerCollection(string $title,Carbon $from,Carbon $to,Request $r): array
    {
        $rows=CustomerPayment::query()->with('customer')->whereBetween('payment_date',[$from->toDateString(),$to->toDateString()])->get()->groupBy('customer_id')->map(function($g){$p=$g->first();return ['Customer'=>$p->customer?->display_name??$p->customer?->name??'#'.$p->customer_id,'Payments'=>$g->count(),'Collected'=>(float)$g->sum('amount'),'Discount'=>(float)$g->sum('discount'),'Advance'=>(float)$g->sum('advance_amount')];})->values();
        return $this->table(['Customer','Payments','Collected','Discount','Advance'],$rows,['Total Collection'=>$rows->sum('Collected'),'Total Advance'=>$rows->sum('Advance')],['Collected','Discount','Advance']);
    }

    private function agedReceivable(string $title,Carbon $asOf): array
    {
        $rows=User::forCurrentStore()->orderBy('name')->get()->map(function($c)use($asOf){$balance=$this->customerBalanceAt($c,$asOf);$b=$this->agingCustomer($c,$asOf,$balance);return ['Customer'=>$c->display_name??$c->name,'Current'=>$b['current'],'1-30 Days'=>$b['30'],'31-60 Days'=>$b['60'],'61-90 Days'=>$b['90'],'90+ Days'=>$b['older'],'Total'=>$balance];})->filter(fn($r)=>abs($r['Total'])>.009)->values();
        return $this->table(['Customer','Current','1-30 Days','31-60 Days','61-90 Days','90+ Days','Total'],$rows,['Total Receivable'=>$rows->sum('Total')],['Current','1-30 Days','31-60 Days','61-90 Days','90+ Days','Total']);
    }
    private function agedPayable(string $title,Carbon $asOf): array
    {
        $rows=Supplier::orderBy('name')->get()->map(function($s)use($asOf){$balance=$this->supplierBalanceAt($s,$asOf);$b=$this->agingSupplier($s,$asOf,$balance);return ['Supplier'=>$s->name,'Current'=>$b['current'],'1-30 Days'=>$b['30'],'31-60 Days'=>$b['60'],'61-90 Days'=>$b['90'],'90+ Days'=>$b['older'],'Total'=>$balance];})->filter(fn($r)=>abs($r['Total'])>.009)->values();
        return $this->table(['Supplier','Current','1-30 Days','31-60 Days','61-90 Days','90+ Days','Total'],$rows,['Total Payable'=>$rows->sum('Total')],['Current','1-30 Days','31-60 Days','61-90 Days','90+ Days','Total']);
    }
    private function customerLedger(string $title,Carbon $asOf,Request $r): array
    { $rows=User::forCurrentStore()->when($r->integer('customer_id'),fn($q,$id)=>$q->whereKey($id))->orderBy('name')->get()->map(fn($c)=>['Customer'=>$c->display_name??$c->name,'Phone'=>$c->phone,'Balance'=>$this->customerBalanceAt($c,$asOf)])->when(!$r->boolean('include_zero_balance'),fn($c)=>$c->filter(fn($x)=>abs($x['Balance'])>.009))->values(); return $this->table(['Customer','Phone','Balance'],$rows,['Total Receivable'=>$rows->sum('Balance')],['Balance']); }
    private function supplierLedger(string $title,Carbon $asOf,Request $r): array
    { $rows=Supplier::query()->when($r->integer('supplier_id'),fn($q,$id)=>$q->whereKey($id))->orderBy('name')->get()->map(fn($s)=>['Supplier'=>$s->name,'Phone'=>$s->phone,'Balance'=>$this->supplierBalanceAt($s,$asOf)])->when(!$r->boolean('include_zero_balance'),fn($c)=>$c->filter(fn($x)=>abs($x['Balance'])>.009))->values(); return $this->table(['Supplier','Phone','Balance'],$rows,['Total Payable'=>$rows->sum('Balance')],['Balance']); }

    private function receivableMovement(string $title,Carbon $from,Carbon $to,Request $r): array
    {
        $rows=User::forCurrentStore()->orderBy('name')->get()->map(function($c)use($from,$to){$opening=$this->customerBalanceAt($c,$from->copy()->subDay());$sales=(float)Sale::where('customer_id',$c->id)->where('status','!=','cancelled')->whereBetween('sale_date',[$from->toDateString(),$to->toDateString()])->sum('total');$returns=(float)SaleReturn::where('customer_id',$c->id)->where('status','!=','cancelled')->whereBetween('return_date',[$from->toDateString(),$to->toDateString()])->sum('total');$payments=(float)CustomerPayment::where('customer_id',$c->id)->whereBetween('payment_date',[$from->toDateString(),$to->toDateString()])->selectRaw('COALESCE(SUM((amount-advance_amount)+discount),0) t')->value('t');$closing=$opening+$sales-$returns-$payments;return ['Customer'=>$c->display_name??$c->name,'Opening'=>$opening,'Sales'=>$sales,'Return'=>$returns,'Collection'=>$payments,'Closing'=>$closing];})->when(!$r->boolean('include_zero_balance'),fn($c)=>$c->filter(fn($x)=>abs($x['Closing'])>.009))->values();
        return $this->table(['Customer','Opening','Sales','Return','Collection','Closing'],$rows,['Closing Receivable'=>$rows->sum('Closing')],['Opening','Sales','Return','Collection','Closing']);
    }
    private function payableMovement(string $title,Carbon $from,Carbon $to,Request $r): array
    {
        $rows=Supplier::orderBy('name')->get()->map(function($s)use($from,$to){$opening=$this->supplierBalanceAt($s,$from->copy()->subDay());$p=(float)Purchase::where('supplier_id',$s->id)->where('status','!=','cancelled')->whereBetween('purchase_date',[$from->toDateString(),$to->toDateString()])->sum('total');$ret=(float)PurchaseReturn::where('supplier_id',$s->id)->where('status','!=','cancelled')->whereBetween('return_date',[$from->toDateString(),$to->toDateString()])->sum('total');$pay=(float)SupplierPayment::where('supplier_id',$s->id)->whereBetween('payment_date',[$from->toDateString(),$to->toDateString()])->selectRaw('COALESCE(SUM(amount-advance_amount),0) as t')->value('t');$closing=$opening+$p-$ret-$pay;return ['Supplier'=>$s->name,'Opening'=>$opening,'Purchase'=>$p,'Return'=>$ret,'Payment'=>$pay,'Closing'=>$closing];})->when(!$r->boolean('include_zero_balance'),fn($c)=>$c->filter(fn($x)=>abs($x['Closing'])>.009))->values();
        return $this->table(['Supplier','Opening','Purchase','Return','Payment','Closing'],$rows,['Closing Payable'=>$rows->sum('Closing')],['Opening','Purchase','Return','Payment','Closing']);
    }

    private function salesRegister(string $title,Carbon $from,Carbon $to,Request $r): array
    { $showTax=$r->boolean('show_tax',true);$showDue=$r->boolean('show_due',true);$showNote=$r->boolean('show_narration',true);$heads=['Date','Invoice No','Customer','Source','Subtotal','Discount'];if($showTax)$heads[]='Tax';$heads[]='Total';$heads[]='Paid';if($showDue)$heads[]='Due';if($showNote)$heads[]='Narration';$rows=$this->sales($from,$to,$r)->map(function($s)use($showTax,$showDue,$showNote){$x=['Date'=>optional($s->sale_date)->format('d-M-Y'),'Invoice No'=>$s->invoice_no,'Customer'=>$s->customer?->display_name??$s->customer?->name??'Walk-in','Source'=>$s->source?:'POS','Subtotal'=>(float)$s->subtotal,'Discount'=>(float)$s->discount];if($showTax)$x['Tax']=(float)$s->vat;$x['Total']=(float)$s->total;$x['Paid']=(float)$s->paid_amount;if($showDue)$x['Due']=(float)$s->due_amount;if($showNote)$x['Narration']=$s->note?:$s->remark;return $x;}); return $this->table($heads,$rows,['Total Sales'=>$rows->sum('Total'),'Total Paid'=>$rows->sum('Paid'),'Total Due'=>$showDue?$rows->sum('Due'):0],['Subtotal','Discount','Tax','Total','Paid','Due']); }
    private function monthSales(string $title,Carbon $from,Carbon $to): array
    { $sales=$this->sales($from,$to,new Request());$rows=$sales->groupBy(fn($s)=>optional($s->sale_date)->format('Y-m-d'))->map(fn($g,$d)=>['Date'=>Carbon::parse($d)->format('d-M-Y'),'Invoices'=>$g->count(),'Sales'=>(float)$g->sum('total'),'Paid'=>(float)$g->sum('paid_amount'),'Due'=>(float)$g->sum('due_amount')])->values();return $this->table(['Date','Invoices','Sales','Paid','Due'],$rows,['Month Sales'=>$rows->sum('Sales')],['Sales','Paid','Due']); }
    private function saleProfit(string $title,Carbon $from,Carbon $to,Request $r): array
    { $rows=$this->saleItemRows($this->sales($from,$to,$r),$r)->map(fn($x)=>['Date'=>$x['date'],'Invoice No'=>$x['invoice'],'Customer'=>$x['customer'],'Item'=>$x['item'],'Qty'=>$x['qty'],'Sales'=>$x['sales'],'Cost'=>$x['cost'],'Profit'=>$x['profit'],'Margin %'=>$x['sales']?round($x['profit']/$x['sales']*100,2):0]);return $this->table(['Date','Invoice No','Customer','Item','Qty','Sales','Cost','Profit','Margin %'],$rows,['Total Sales'=>$rows->sum('Sales'),'Total Cost'=>$rows->sum('Cost'),'Total Profit'=>$rows->sum('Profit')],['Sales','Cost','Profit']); }
    private function itemWiseSales(string $title,Carbon $from,Carbon $to,Request $r): array
    { $rows=$this->saleItemRows($this->sales($from,$to,$r),$r)->map(fn($x)=>['Date'=>$x['date'],'Invoice No'=>$x['invoice'],'Item'=>$x['item'],'Customer'=>$x['customer'],'Qty'=>$x['qty'],'Rate'=>$x['rate'],'Amount'=>$x['sales']]);return $this->table(['Date','Invoice No','Item','Customer','Qty','Rate','Amount'],$rows,['Total Qty'=>$rows->sum('Qty'),'Total Amount'=>$rows->sum('Amount')],['Rate','Amount']); }
    private function representativeSales(string $title,Carbon $from,Carbon $to,Request $r): array
    { $rows=$this->saleItemRows($this->sales($from,$to,$r),$r)->when($r->integer('representative_id'),fn($c)=>$c->filter(fn($x)=>Sale::find($x['sale_id'])?->user_id===$r->integer('representative_id')));if($r->input('group_by')==='item')$out=$rows->groupBy('item')->map(fn($g,$k)=>['Item'=>$k,'Qty'=>$g->sum('qty'),'Sales'=>$g->sum('sales'),'Profit'=>$g->sum('profit')])->values();else $out=$rows->groupBy('cashier')->map(fn($g,$k)=>['Representative'=>$k,'Invoices'=>$g->pluck('sale_id')->unique()->count(),'Qty'=>$g->sum('qty'),'Sales'=>$g->sum('sales'),'Profit'=>$g->sum('profit')])->values();$heads=array_keys($out->first()??['Representative'=>null,'Invoices'=>null,'Qty'=>null,'Sales'=>null,'Profit'=>null]);return $this->table($heads,$out,['Total Sales'=>$out->sum('Sales'),'Total Profit'=>$out->sum('Profit')],['Sales','Profit']); }

    private function supplierWiseSales(string $title,Carbon $from,Carbon $to,Request $r): array
    {
        $latest=$this->latestSupplierMap();$detail=$this->saleItemRows($this->sales($from,$to,$r),$r)->map(function($x)use($latest){$x['supplier_id']=$latest[$x['product_id']]['id']??null;$x['supplier']=$latest[$x['product_id']]['name']??'Unassigned';return $x;})->when($r->integer('supplier_id'),fn($c)=>$c->filter(fn($x)=>(int)$x['supplier_id']===$r->integer('supplier_id')));
        $rows=$detail->groupBy('supplier')->map(fn($g,$name)=>['Supplier'=>$name,'Qty'=>$g->sum('qty'),'Sales'=>$g->sum('sales'),'Cost'=>$g->sum('cost'),'Profit'=>$g->sum('profit')])->values();return $this->table(['Supplier','Qty','Sales','Cost','Profit'],$rows,['Total Sales'=>$rows->sum('Sales'),'Total Profit'=>$rows->sum('Profit')],['Sales','Cost','Profit']);
    }
    private function itemSaleSummary(string $title,Carbon $from,Carbon $to,Request $r): array
    { $rows=$this->saleItemRows($this->sales($from,$to,$r),$r)->when($r->integer('category_id'),fn($c)=>$c->filter(fn($x)=>Product::find($x['product_id'])?->category_id===$r->integer('category_id')))->groupBy('item')->map(fn($g,$n)=>['Item'=>$n,'Category'=>$g->first()['category'],'Qty'=>$g->sum('qty'),'Sales'=>$g->sum('sales'),'Profit'=>$g->sum('profit')])->values();return $this->table(['Item','Category','Qty','Sales','Profit'],$rows,['Total Sales'=>$rows->sum('Sales'),'Total Profit'=>$rows->sum('Profit')],['Sales','Profit']); }
    private function warehouseItemSaleSummary(string $title,Carbon $from,Carbon $to,Request $r): array
    { $query=StockMovement::query()->with(['warehouse','product'])->where('type','out')->whereIn('movement_type',['sale','pos_sale','pharmacy_sale','restaurant_sale','ecommerce_sale'])->whereBetween('date',[$from->toDateString(),$to->toDateString()])->when($r->integer('warehouse_id'),fn($q,$id)=>$q->where('warehouse_id',$id));$rows=$query->get()->groupBy(fn($m)=>($m->warehouse?->name??'Default').'|'.($m->product?->name??'#'.$m->product_id))->map(function($g,$k){[$w,$p]=explode('|',$k,2);return ['Warehouse'=>$w,'Item'=>$p,'Qty'=>(float)$g->sum('quantity'),'Value'=>(float)$g->sum(fn($m)=>(float)$m->quantity*(float)($m->cost??0))];})->values();return $this->table(['Warehouse','Item','Qty','Value'],$rows,['Total Qty'=>$rows->sum('Qty'),'Cost Value'=>$rows->sum('Value')],['Value']); }
    private function customerItemProfit(string $title,Carbon $from,Carbon $to,Request $r): array
    { $rows=$this->saleItemRows($this->sales($from,$to,$r),$r)->groupBy(fn($x)=>$x['customer'].'|'.$x['item'])->map(function($g,$k){[$c,$i]=explode('|',$k,2);return ['Customer'=>$c,'Item'=>$i,'Qty'=>$g->sum('qty'),'Sales'=>$g->sum('sales'),'Cost'=>$g->sum('cost'),'Profit'=>$g->sum('profit')];})->values();return $this->table(['Customer','Item','Qty','Sales','Cost','Profit'],$rows,['Total Profit'=>$rows->sum('Profit')],['Sales','Cost','Profit']); }
    private function topSold(string $title,Carbon $from,Carbon $to,Request $r): array
    { $rows=$this->saleItemRows($this->sales($from,$to,$r),$r)->groupBy('item')->map(fn($g,$i)=>['Item'=>$i,'Qty'=>$g->sum('qty'),'Sales'=>$g->sum('sales'),'Profit'=>$g->sum('profit')])->sortByDesc('Qty')->values();return $this->table(['Item','Qty','Sales','Profit'],$rows,['Total Qty'=>$rows->sum('Qty'),'Total Sales'=>$rows->sum('Sales')],['Sales','Profit']); }
    private function onlineTopSold(string $title,Carbon $from,Carbon $to,Request $r): array
    { $storeId=(int)storeConfigHelper::storeId();$productId=$r->integer('product_id');$rows=OrderDetail::query()->selectRaw('item_id, SUM(quantity) qty, SUM((price*quantity)+total_add_on_price-discount_on_item+tax_amount) amount')->whereHas('order',fn($q)=>$q->where('store_id',$storeId)->where('order_status','!=','canceled')->whereBetween('created_at',[$from,$to]))->when($productId,fn($q)=>$q->where('item_id',$productId))->groupBy('item_id')->with('item:id,name')->get()->map(fn($x)=>['Item'=>$x->item?->name??'#'.$x->item_id,'Qty'=>(float)$x->qty,'Sales'=>(float)$x->amount])->sortByDesc('Qty')->values();return $this->table(['Item','Qty','Sales'],$rows,['Total Qty'=>$rows->sum('Qty'),'Total Sales'=>$rows->sum('Sales')],['Sales']); }

    private function purchaseRegister(string $title,Carbon $from,Carbon $to,Request $r): array
    { $showTax=$r->boolean('show_tax',true);$showDue=$r->boolean('show_due',true);$heads=['Date','Purchase No','Supplier','Status','Subtotal','Discount'];if($showTax)$heads[]='Tax';$heads[]='Total';if($showDue)$heads[]='Due';$rows=$this->purchases($from,$to,$r)->map(function($p)use($showTax,$showDue){$allocated=(float)SupplierPaymentAllocation::where('purchase_id',$p->id)->sum('amount');$due=max(0,(float)$p->total-$allocated);$x=['Date'=>optional($p->purchase_date)->format('d-M-Y'),'Purchase No'=>$p->po_number,'Supplier'=>$p->supplier?->name??'-','Status'=>ucfirst($p->status),'Subtotal'=>(float)$p->subtotal,'Discount'=>(float)$p->discount];if($showTax)$x['Tax']=(float)$p->vat;$x['Total']=(float)$p->total;if($showDue)$x['Due']=$due;return $x;});return $this->table($heads,$rows,['Total Purchase'=>$rows->sum('Total'),'Total Due'=>$showDue?$rows->sum('Due'):0],['Subtotal','Discount','Tax','Total','Due']); }
    private function supplierWisePurchase(string $title,Carbon $from,Carbon $to,Request $r): array
    { $rows=$this->purchases($from,$to,$r)->groupBy(fn($p)=>$p->supplier?->name??'Unknown')->map(fn($g,$n)=>['Supplier'=>$n,'Purchases'=>$g->count(),'Qty'=>$g->sum(fn($p)=>$p->items->sum('qty')),'Amount'=>$g->sum('total')])->values();return $this->table(['Supplier','Purchases','Qty','Amount'],$rows,['Total Purchase'=>$rows->sum('Amount')],['Amount']); }
    private function itemWisePurchase(string $title,Carbon $from,Carbon $to,Request $r): array
    { $rows=$this->purchases($from,$to,$r)->flatMap(fn($p)=>$p->items->filter(fn($i)=>!$r->integer('product_id')||(int)$i->product_id===$r->integer('product_id'))->map(fn($i)=>['Date'=>optional($p->purchase_date)->format('d-M-Y'),'Purchase No'=>$p->po_number,'Supplier'=>$p->supplier?->name??'-','Item'=>$i->product?->name??'#'.$i->product_id,'Qty'=>(float)$i->qty,'Rate'=>(float)$i->unit_cost,'Amount'=>(float)$i->line_total]));return $this->table(['Date','Purchase No','Supplier','Item','Qty','Rate','Amount'],$rows,['Total Qty'=>$rows->sum('Qty'),'Total Amount'=>$rows->sum('Amount')],['Rate','Amount']); }

    private function journalTotals(Carbon $from,Carbon $to): Collection
    { return StoreJournalEntry::query()->join('store_journals as j','j.id','=','store_journal_entries.journal_id')->where('j.status','posted')->whereBetween('j.journal_date',[$from->toDateString(),$to->toDateString()])->groupBy('store_journal_entries.account_id')->selectRaw('store_journal_entries.account_id,SUM(debit) debit,SUM(credit) credit')->get()->keyBy('account_id'); }
    private function balancesAt(Carbon $asOf): Collection
    { $accounts=Account::query()->where('allow_posting',1)->orderBy('code')->get();$t=StoreJournalEntry::query()->join('store_journals as j','j.id','=','store_journal_entries.journal_id')->where('j.status','posted')->whereDate('j.journal_date','<=',$asOf->toDateString())->groupBy('store_journal_entries.account_id')->selectRaw('store_journal_entries.account_id,SUM(debit) debit,SUM(credit) credit')->get()->keyBy('account_id');return $accounts->map(function($a)use($t){$x=$t->get($a->id);$dr=(float)($x->debit??0);$cr=(float)($x->credit??0);$open=(float)$a->journal_opening_balance;$a->report_balance=$a->normalSide()==='debit'?$open+$dr-$cr:$open+$cr-$dr;return $a;}); }
    private function profitLoss(string $title,Carbon $from,Carbon $to): array
    { $t=$this->journalTotals($from,$to);$acc=Account::query()->where('allow_posting',1)->whereIn('type',['income','expense'])->orderBy('code')->get();$income=$acc->where('type','income')->map(fn($a)=>['Particular'=>$a->name,'Amount'=>(float)($t->get($a->id)?->credit??0)-(float)($t->get($a->id)?->debit??0)]);$expense=$acc->where('type','expense')->map(fn($a)=>['Particular'=>$a->name,'Amount'=>(float)($t->get($a->id)?->debit??0)-(float)($t->get($a->id)?->credit??0)]);$i=$income->sum('Amount');$e=$expense->sum('Amount');return $this->sections([['title'=>'Income','headings'=>['Particular','Amount'],'money_headings'=>['Amount'],'rows'=>$income,'summary'=>['Total Income'=>$i]],['title'=>'Expense','headings'=>['Particular','Amount'],'money_headings'=>['Amount'],'rows'=>$expense,'summary'=>['Total Expense'=>$e]]],['Net Profit / Loss'=>$i-$e]); }
    private function todaysTransaction(string $title,Carbon $from,Carbon $to): array
    { $journals=StoreJournal::with('entries.account')->where('status','posted')->whereBetween('journal_date',[$from->toDateString(),$to->toDateString()])->orderBy('journal_date')->orderBy('id')->get();$rows=$journals->flatMap(fn($j)=>$j->entries->map(fn($e)=>['Date'=>optional($j->journal_date)->format('d-M-Y'),'Voucher No'=>$j->journal_no,'Type'=>ucwords(str_replace('_',' ',$j->source_type??$j->journal_type)),'Account'=>$e->account?->name??'-','Description'=>$e->narration?:$j->description,'Debit'=>(float)$e->debit,'Credit'=>(float)$e->credit]));return $this->table(['Date','Voucher No','Type','Account','Description','Debit','Credit'],$rows,['Total Debit'=>$rows->sum('Debit'),'Total Credit'=>$rows->sum('Credit')],['Debit','Credit']); }
    private function cashBook(string $title,Carbon $from,Carbon $to,Request $r): array
    { $accounts=Account::query()->where('allow_posting',1)->where(function($q){$q->whereIn('type',['cash','bank'])->orWhereNotNull('payment_method_id');})->when($r->integer('account_id'),fn($q,$id)=>$q->whereKey($id))->orderBy('name')->get();$sections=$accounts->map(function($a)use($from,$to){$before=StoreJournalEntry::query()->join('store_journals as j','j.id','=','store_journal_entries.journal_id')->where('account_id',$a->id)->where('j.status','posted')->whereDate('j.journal_date','<',$from->toDateString())->selectRaw('COALESCE(SUM(debit),0) debit,COALESCE(SUM(credit),0) credit')->first();$run=(float)$a->journal_opening_balance+(float)$before->debit-(float)$before->credit;$opening=$run;$rows=StoreJournalEntry::with('journal')->where('account_id',$a->id)->whereHas('journal',fn($q)=>$q->where('status','posted')->whereBetween('journal_date',[$from->toDateString(),$to->toDateString()]))->get()->sortBy(fn($e)=>[(string)$e->journal?->journal_date,$e->id])->map(function($e)use(&$run){$run+=(float)$e->debit-(float)$e->credit;return ['Date'=>optional($e->journal?->journal_date)->format('d-M-Y'),'Voucher / Reference No'=>$e->journal?->journal_no,'Description'=>$e->narration?:$e->journal?->description,'Debit'=>(float)$e->debit,'Credit'=>(float)$e->credit,'Balance'=>$run];});return ['title'=>$a->name,'meta'=>['Account Code'=>$a->code,'Opening Balance'=>$opening],'headings'=>['Date','Voucher / Reference No','Description','Debit','Credit','Balance'],'money_headings'=>['Debit','Credit','Balance'],'rows'=>$rows,'summary'=>['Closing Balance'=>$run]];});return $this->sections($sections); }
    private function dayClosing(string $title,Carbon $from,Carbon $to): array
    { $sales=(float)Sale::where('status','!=','cancelled')->whereBetween('sale_date',[$from->toDateString(),$to->toDateString()])->sum('total');$collections=(float)CustomerPayment::whereBetween('payment_date',[$from->toDateString(),$to->toDateString()])->sum('amount');$purchase=(float)Purchase::where('status','!=','cancelled')->whereBetween('purchase_date',[$from->toDateString(),$to->toDateString()])->sum('total');$supplierPay=(float)SupplierPayment::whereBetween('payment_date',[$from->toDateString(),$to->toDateString()])->sum('amount');$expense=(float)Expense::active()->whereBetween('expense_date',[$from->toDateString(),$to->toDateString()])->sum('amount');$rows=collect([['Particular'=>'Sales','Amount'=>$sales],['Particular'=>'Customer Collection','Amount'=>$collections],['Particular'=>'Purchase','Amount'=>$purchase],['Particular'=>'Supplier Payment','Amount'=>$supplierPay],['Particular'=>'Expenses','Amount'=>$expense]]);return $this->table(['Particular','Amount'],$rows,['Net Cash Movement'=>$collections-$supplierPay-$expense],['Amount']); }
    private function cashierSummary(string $title,Carbon $from,Carbon $to,Request $r): array
    { $sales=Sale::with('user')->where('status','!=','cancelled')->whereBetween('sale_date',[$from->toDateString(),$to->toDateString()])->when($r->integer('user_id'),fn($q,$id)=>$q->where('user_id',$id))->get();$rows=$sales->groupBy('user_id')->map(function($g){$u=$g->first()->user;return ['Cashier'=>$u?->display_name??$u?->name??'System','Invoices'=>$g->count(),'Sales'=>$g->sum('total'),'Paid'=>$g->sum('paid_amount'),'Due'=>$g->sum('due_amount')];})->values();return $this->table(['Cashier','Invoices','Sales','Paid','Due'],$rows,['Total Sales'=>$rows->sum('Sales'),'Total Paid'=>$rows->sum('Paid')],['Sales','Paid','Due']); }
    private function balanceSheet(string $title,Carbon $asOf): array
    { $rows=$this->balancesAt($asOf);$asset=$rows->filter(fn($a)=>in_array($a->type,['asset','cash','bank'],true))->map(fn($a)=>['Code'=>$a->code,'Particular'=>$a->name,'Amount'=>$a->report_balance]);$liab=$rows->where('type','liability')->map(fn($a)=>['Code'=>$a->code,'Particular'=>$a->name,'Amount'=>$a->report_balance]);$equity=$rows->where('type','equity')->map(fn($a)=>['Code'=>$a->code,'Particular'=>$a->name,'Amount'=>$a->report_balance]);$pl=$this->profitLoss('',Carbon::create(2000,1,1),$asOf);$profit=(float)($pl['summary']['Net Profit / Loss']??0);$equity->push(['Code'=>'','Particular'=>'Current Earnings','Amount'=>$profit]);return $this->sections([['title'=>'Assets','headings'=>['Code','Particular','Amount'],'money_headings'=>['Amount'],'rows'=>$asset,'summary'=>['Total Assets'=>$asset->sum('Amount')]],['title'=>'Liabilities','headings'=>['Code','Particular','Amount'],'money_headings'=>['Amount'],'rows'=>$liab,'summary'=>['Total Liabilities'=>$liab->sum('Amount')]],['title'=>'Equity','headings'=>['Code','Particular','Amount'],'money_headings'=>['Amount'],'rows'=>$equity,'summary'=>['Total Equity'=>$equity->sum('Amount')]]],['Assets'=>$asset->sum('Amount'),'Liabilities + Equity'=>$liab->sum('Amount')+$equity->sum('Amount')]); }
    private function trialBalance(string $title,Carbon $asOf): array
    { $rows=$this->balancesAt($asOf)->map(function($a){$b=(float)$a->report_balance;return ['Code'=>$a->code,'Account'=>$a->name,'Debit'=>$a->normalSide()==='debit'?max(0,$b):max(0,-$b),'Credit'=>$a->normalSide()==='credit'?max(0,$b):max(0,-$b)];})->filter(fn($r)=>$r['Debit']+$r['Credit']>.009)->values();return $this->table(['Code','Account','Debit','Credit'],$rows,['Total Debit'=>$rows->sum('Debit'),'Total Credit'=>$rows->sum('Credit')],['Debit','Credit']); }
    private function expenseReport(string $title,string $slug,Carbon $from,Carbon $to,Request $r): array
    { $q=Expense::with('ledgerAccount:id,name,code')->active()->whereBetween('expense_date',[$from->toDateString(),$to->toDateString()])->when($r->integer('ledger_account_id'),fn($q,$id)=>$q->where('ledger_account_id',$id));if($slug==='expense-summary'){$rows=$q->get()->groupBy(fn($e)=>$e->ledgerAccount?->name??'Unassigned Expense Account')->map(fn($g,$n)=>['Expense Account'=>$n,'Transactions'=>$g->count(),'Amount'=>$g->sum('amount')])->values();return $this->table(['Expense Account','Transactions','Amount'],$rows,['Total Expense'=>$rows->sum('Amount')],['Amount']);}$rows=$q->orderBy('expense_date')->get()->map(fn($e)=>['Date'=>optional($e->expense_date)->format('d-M-Y'),'Reference'=>$e->reference_no,'Expense Account'=>$e->ledgerAccount?->name??'Unassigned','Paid To'=>$e->paid_to,'Description'=>$e->description,'Amount'=>(float)$e->amount]);return $this->table(['Date','Reference','Expense Account','Paid To','Description','Amount'],$rows,['Total Expense'=>$rows->sum('Amount')],['Amount']); }

    private function stockReport(string $title,Request $r): array
    { $products=Product::with(['category','warehouseStocks.warehouse'])->when($r->integer('product_id'),fn($q,$id)=>$q->whereKey($id))->when($r->integer('category_id'),fn($q,$id)=>$q->where('category_id',$id))->orderBy('name')->get();$rows=$products->flatMap(function($p)use($r){$stocks=$p->warehouseStocks->when($r->integer('warehouse_id'),fn($c,$id)=>$c->where('warehouse_id',$id));if($stocks->isEmpty())return collect([['Item'=>$p->name,'Category'=>$p->category?->name??'-','Warehouse'=>'Unassigned','Qty'=>(float)$p->stock,'Avg Cost'=>(float)($p->cost_price?:$p->buy_price),'Value'=>(float)$p->stock*(float)($p->cost_price?:$p->buy_price)]]);return $stocks->map(fn($s)=>['Item'=>$p->name,'Category'=>$p->category?->name??'-','Warehouse'=>$s->warehouse?->name??'-','Qty'=>(float)$s->qty,'Avg Cost'=>(float)$s->avg_cost,'Value'=>(float)$s->qty*(float)$s->avg_cost]);})->when(!$r->boolean('include_zero_stock'),fn($c)=>$c->filter(fn($x)=>abs($x['Qty'])>.000001))->values();return $this->table(['Item','Category','Warehouse','Qty','Avg Cost','Value'],$rows,['Total Qty'=>$rows->sum('Qty'),'Stock Value'=>$rows->sum('Value')],['Avg Cost','Value']); }
    private function stockBatch(string $title,Request $r): array
    { $rows=ProductBatch::with(['product','warehouse'])->when($r->integer('product_id'),fn($q,$id)=>$q->where('product_id',$id))->when($r->integer('category_id'),fn($q,$id)=>$q->whereHas('product',fn($p)=>$p->where('category_id',$id)))->when($r->integer('warehouse_id'),fn($q,$id)=>$q->where('warehouse_id',$id))->get()->when(!$r->boolean('include_zero_stock'),fn($c)=>$c->filter(fn($b)=>(float)$b->qty>0))->map(fn($b)=>['Item'=>$b->product?->name??'#'.$b->product_id,'Warehouse'=>$b->warehouse?->name??'-','Batch No'=>$b->batch_no,'MFG'=>optional($b->mfg_date)->format('d-M-Y'),'Expiry'=>optional($b->expiry_date)->format('d-M-Y'),'Qty'=>(float)$b->qty,'Cost'=>(float)$b->cost,'Value'=>(float)$b->qty*(float)$b->cost]);return $this->table(['Item','Warehouse','Batch No','MFG','Expiry','Qty','Cost','Value'],$rows,['Stock Value'=>$rows->sum('Value')],['Cost','Value']); }
    private function stockSummary(string $title,Request $r): array
    { $data=$this->stockReport($title,$r);$rows=collect($data['rows'])->groupBy('Item')->map(fn($g,$i)=>['Item'=>$i,'Qty'=>$g->sum('Qty'),'Value'=>$g->sum('Value'),'Avg Cost'=>$g->sum('Qty')?($g->sum('Value')/$g->sum('Qty')):0])->values();return $this->table(['Item','Qty','Avg Cost','Value'],$rows,['Stock Value'=>$rows->sum('Value')],['Avg Cost','Value']); }
    private function stockTransactions(string $title,Carbon $from,Carbon $to,Request $r): array
    { $rows=StockMovement::with(['warehouse','product'])->whereBetween('date',[$from->toDateString(),$to->toDateString()])->when($r->integer('product_id'),fn($q,$id)=>$q->where('product_id',$id))->when($r->integer('warehouse_id'),fn($q,$id)=>$q->where('warehouse_id',$id))->orderBy('date')->orderBy('id')->get()->map(fn($m)=>['Date'=>optional($m->date)->format('d-M-Y'),'Item'=>$m->product?->name??'#'.$m->product_id,'Warehouse'=>$m->warehouse?->name??'-','Type'=>ucwords(str_replace('_',' ',$m->movement_type?:$m->type)),'In'=>$m->type==='in'?(float)$m->quantity:0,'Out'=>$m->type==='out'?(float)$m->quantity:0,'Cost'=>(float)$m->cost,'Reference'=>$m->reference_id?:$m->source_id,'Note'=>$m->note]);return $this->table(['Date','Item','Warehouse','Type','In','Out','Cost','Reference','Note'],$rows,['Total In'=>$rows->sum('In'),'Total Out'=>$rows->sum('Out')],['Cost']); }
    private function stockTransfers(string $title,Carbon $from,Carbon $to,Request $r): array
    { $rows=StockTransfer::with(['fromWarehouse','toWarehouse','items.product'])->whereBetween('transfer_date',[$from->toDateString(),$to->toDateString()])->when($r->integer('warehouse_id'),fn($q,$id)=>$q->where(fn($w)=>$w->where('from_warehouse_id',$id)->orWhere('to_warehouse_id',$id)))->orderBy('transfer_date')->get()->flatMap(fn($t)=>$t->items->filter(fn($i)=>!$r->integer('product_id')||(int)$i->product_id===$r->integer('product_id'))->map(fn($i)=>['Date'=>optional($t->transfer_date)->format('d-M-Y'),'Transfer No'=>$t->transfer_no,'From'=>$t->fromWarehouse?->name??'-','To'=>$t->toWarehouse?->name??$t->destination_name,'Item'=>$i->product?->name??'#'.$i->product_id,'Qty'=>(float)$i->qty,'Cost'=>(float)$i->cost,'Amount'=>(float)$i->line_total,'Status'=>ucfirst($t->status)]));return $this->table(['Date','Transfer No','From','To','Item','Qty','Cost','Amount','Status'],$rows,['Total Qty'=>$rows->sum('Qty'),'Total Amount'=>$rows->sum('Amount')],['Cost','Amount']); }
    private function taxComputation(string $title,Carbon $from,Carbon $to): array
    { $salesTax=(float)Sale::where('status','!=','cancelled')->whereBetween('sale_date',[$from->toDateString(),$to->toDateString()])->sum('vat');$purchaseTax=(float)Purchase::where('status','!=','cancelled')->whereBetween('purchase_date',[$from->toDateString(),$to->toDateString()])->sum('vat');$saleReturnTax=(float)SaleReturn::where('status','!=','cancelled')->whereBetween('return_date',[$from->toDateString(),$to->toDateString()])->sum('vat');$rows=collect([['Particular'=>'Output Tax on Sales','Amount'=>$salesTax],['Particular'=>'Less: Sales Return Tax','Amount'=>-$saleReturnTax],['Particular'=>'Input Tax on Purchases','Amount'=>-$purchaseTax]]);$net=$salesTax-$saleReturnTax-$purchaseTax;return $this->table(['Particular','Amount'],$rows,['Net Tax Payable / (Receivable)'=>$net],['Amount']); }

    private function incomeReport(string $title, Carbon $from, Carbon $to): array
    {
        $totals = $this->journalTotals($from, $to);
        $rows = Account::query()->where('allow_posting', 1)->where('type', 'income')->orderBy('code')->get()->map(function ($account) use ($totals) {
            $entry = $totals->get($account->id);
            return [
                'Code' => $account->code,
                'Income Account' => $account->name,
                'Amount' => (float) ($entry?->credit ?? 0) - (float) ($entry?->debit ?? 0),
            ];
        })->filter(fn ($row) => abs((float) $row['Amount']) > .00001)->values();

        return $this->table(['Code','Income Account','Amount'], $rows, ['Total Income' => $rows->sum('Amount')], ['Amount']);
    }

    private function accountStatement(string $title, Carbon $from, Carbon $to, Request $request): array
    {
        $accounts = Account::query()->where('allow_posting', 1)
            ->when($request->integer('account_id'), fn ($q, $id) => $q->whereKey($id))
            ->orderBy('code')->get();

        $sections = $accounts->map(function (Account $account) use ($from, $to) {
            $before = StoreJournalEntry::query()
                ->join('store_journals as j', 'j.id', '=', 'store_journal_entries.journal_id')
                ->where('store_journal_entries.account_id', $account->id)
                ->where('j.status', 'posted')
                ->whereDate('j.journal_date', '<', $from->toDateString())
                ->selectRaw('COALESCE(SUM(store_journal_entries.debit),0) debit, COALESCE(SUM(store_journal_entries.credit),0) credit')
                ->first();

            $debitNormal = $account->normalSide() === 'debit';
            $running = (float) $account->journal_opening_balance
                + ($debitNormal ? ((float) $before->debit - (float) $before->credit) : ((float) $before->credit - (float) $before->debit));
            $opening = $running;

            $rows = StoreJournalEntry::with('journal')
                ->where('account_id', $account->id)
                ->whereHas('journal', fn ($q) => $q->where('status', 'posted')->whereBetween('journal_date', [$from->toDateString(), $to->toDateString()]))
                ->get()->sortBy(fn ($entry) => [(string) $entry->journal?->journal_date, $entry->id])
                ->map(function ($entry) use (&$running, $debitNormal) {
                    $debit = (float) $entry->debit;
                    $credit = (float) $entry->credit;
                    $running += $debitNormal ? ($debit - $credit) : ($credit - $debit);
                    return [
                        'Date' => optional($entry->journal?->journal_date)->format('d-M-Y'),
                        'Voucher No' => $entry->journal?->journal_no,
                        'Description' => $entry->narration ?: $entry->journal?->description,
                        'Debit' => $debit,
                        'Credit' => $credit,
                        'Balance' => $running,
                    ];
                });

            return [
                'title' => trim(($account->code ? $account->code.' - ' : '').$account->name),
                'meta' => ['Opening Balance' => $opening, 'Normal Side' => ucfirst($account->normalSide())],
                'headings' => ['Date','Voucher No','Description','Debit','Credit','Balance'],
                'money_headings' => ['Debit','Credit','Balance'],
                'rows' => $rows,
                'summary' => ['Closing Balance' => $running],
            ];
        });

        return $this->sections($sections);
    }

    private function employeeReport(string $title, Carbon $asOf, Request $request): array
    {
        $rows = VendorEmployee::query()->with('designation')
            ->when($request->integer('designation_id'), fn ($q, $id) => $q->where('designation_id', $id))
            ->when($request->filled('staff_status'), fn ($q) => $q->where('staff_status', $request->input('staff_status')))
            ->where(function ($q) use ($asOf) {
                $q->whereNull('joining_date')->orWhereDate('joining_date', '<=', $asOf->toDateString());
            })
            ->orderBy('f_name')->orderBy('l_name')->get()->map(fn ($staff) => [
                'Code' => $staff->employee_code,
                'Employee' => $staff->full_name ?: trim(($staff->f_name ?? '').' '.($staff->l_name ?? '')),
                'Designation' => $staff->designation?->name ?? '-',
                'Phone' => $staff->phone,
                'Status' => ucfirst(str_replace('_', ' ', $staff->staff_status_text)),
                'Joining Date' => optional($staff->joining_date)->format('d-M-Y'),
                'Monthly Salary' => (float) $staff->monthly_salary,
            ]);

        return $this->table(['Code','Employee','Designation','Phone','Status','Joining Date','Monthly Salary'], $rows, [
            'Total Employees' => $rows->count(),
            'Monthly Payroll' => $rows->sum('Monthly Salary'),
        ], ['Monthly Salary']);
    }

    private function salaryReport(string $title, Carbon $from, Carbon $to): array
    {
        $sheets = SalarySheet::query()->with(['items.staff.designation'])
            ->whereBetween('sheet_date', [$from->toDateString(), $to->toDateString()])
            ->orderBy('sheet_date')->get();

        $rows = $sheets->flatMap(function ($sheet) {
            return $sheet->items->map(function ($item) use ($sheet) {
                $staff = $item->staff;
                return [
                    'Date' => optional($sheet->sheet_date)->format('d-M-Y'),
                    'Salary Month' => $sheet->salary_month,
                    'Employee' => $staff?->full_name ?: trim(($staff?->f_name ?? '').' '.($staff?->l_name ?? '')),
                    'Designation' => $staff?->designation?->name ?? '-',
                    'Basic' => (float) $item->basic_salary,
                    'Bonus' => (float) $item->bonus,
                    'Deduction' => (float) $item->deduction,
                    'Advance' => (float) $item->advance_amount,
                    'Gross' => (float) $item->gross_salary,
                    'Paid' => (float) $item->paid_amount,
                    'Due' => (float) $item->due_salary,
                ];
            });
        })->values();

        return $this->table(['Date','Salary Month','Employee','Designation','Basic','Bonus','Deduction','Advance','Gross','Paid','Due'], $rows, [
            'Gross Salary' => $rows->sum('Gross'),
            'Paid Salary' => $rows->sum('Paid'),
            'Due Salary' => $rows->sum('Due'),
        ], ['Basic','Bonus','Deduction','Advance','Gross','Paid','Due']);
    }

    private function assetValueReport(string $title, Carbon $asOf): array
    {
        $rows = $this->balancesAt($asOf)
            ->filter(fn ($account) => in_array($account->type, ['asset','cash','bank'], true))
            ->map(fn ($account) => [
                'Code' => $account->code,
                'Asset Account' => $account->name,
                'Value' => (float) $account->report_balance,
            ])->filter(fn ($row) => abs((float) $row['Value']) > .00001)->values();

        return $this->table(['Code','Asset Account','Value'], $rows, ['Total Asset Value' => $rows->sum('Value')], ['Value']);
    }

    private function customerBalanceAt(User $c,Carbon $asOf): float
    { $sales=(float)Sale::where('customer_id',$c->id)->where('status','!=','cancelled')->whereDate('sale_date','<=',$asOf->toDateString())->sum('total');$ret=(float)SaleReturn::where('customer_id',$c->id)->where('status','!=','cancelled')->whereDate('return_date','<=',$asOf->toDateString())->sum('total');$pay=(float)CustomerPayment::where('customer_id',$c->id)->whereDate('payment_date','<=',$asOf->toDateString())->selectRaw('COALESCE(SUM((amount-advance_amount)+discount),0) t')->value('t');return round((float)($c->opening_balance??0)+$sales-$ret-$pay,2); }
    private function supplierBalanceAt(Supplier $s,Carbon $asOf): float
    { $p=(float)Purchase::where('supplier_id',$s->id)->where('status','!=','cancelled')->whereDate('purchase_date','<=',$asOf->toDateString())->sum('total');$r=(float)PurchaseReturn::where('supplier_id',$s->id)->where('status','!=','cancelled')->whereDate('return_date','<=',$asOf->toDateString())->sum('total');$pay=(float)SupplierPayment::where('supplier_id',$s->id)->whereDate('payment_date','<=',$asOf->toDateString())->selectRaw('COALESCE(SUM(amount-advance_amount),0) as t')->value('t');return round((float)$s->opening_balance+$p-$r-$pay,2); }
    private function agingCustomer(User $c,Carbon $asOf,float $target): array
    { $b=['current'=>0.0,'30'=>0.0,'60'=>0.0,'90'=>0.0,'older'=>0.0];$remaining=max(0,$target);$debts=Sale::where('customer_id',$c->id)->where('status','!=','cancelled')->whereDate('sale_date','<=',$asOf->toDateString())->orderByDesc('sale_date')->get(['sale_date','total']);foreach($debts as $d){if($remaining<=0)break;$amount=min($remaining,(float)$d->total);$age=$d->sale_date?->diffInDays($asOf)??0;$key=$age<=30?'30':($age<=60?'60':($age<=90?'90':'older'));$b[$key]+=$amount;$remaining-=$amount;}if($remaining>0)$b['older']+=$remaining;return $b; }
    private function agingSupplier(Supplier $s,Carbon $asOf,float $target): array
    { $b=['current'=>0.0,'30'=>0.0,'60'=>0.0,'90'=>0.0,'older'=>0.0];$remaining=max(0,$target);$debts=Purchase::where('supplier_id',$s->id)->where('status','!=','cancelled')->whereDate('purchase_date','<=',$asOf->toDateString())->orderByDesc('purchase_date')->get(['purchase_date','total']);foreach($debts as $d){if($remaining<=0)break;$amount=min($remaining,(float)$d->total);$age=$d->purchase_date?->diffInDays($asOf)??0;$key=$age<=30?'30':($age<=60?'60':($age<=90?'90':'older'));$b[$key]+=$amount;$remaining-=$amount;}if($remaining>0)$b['older']+=$remaining;return $b; }
    private function latestSupplierMap(): array
    { $storeId=(int)storeConfigHelper::storeId();$rows=DB::table('purchase_items as pi')->join('store_purchases as p','p.id','=','pi.purchase_id')->join('suppliers as s','s.id','=','p.supplier_id')->where('p.store_id',$storeId)->orderByDesc('p.purchase_date')->orderByDesc('p.id')->get(['pi.product_id','s.id','s.name']);$map=[];foreach($rows as $x)if(!isset($map[$x->product_id]))$map[$x->product_id]=['id'=>(int)$x->id,'name'=>$x->name];return $map; }

    private function flattenExport(array &$data): void
    {
        if(($data['layout']??'table')==='sections'){
            $heads=['Section'];foreach(collect($data['sections']??[])->pluck('headings')->flatten()->unique()->values() as $h)$heads[]=$h;
            $rows=[];foreach($data['sections']??[] as $section){foreach(collect($section['rows']??[]) as $row){$out=[$section['title']??''];foreach(array_slice($heads,1) as $h)$out[]=$row[$h]??'';$rows[]=$out;}}
            $data['export_headings']=$heads;$data['export_rows']=$rows;return;
        }
        $heads=array_values($data['headings']??[]);$data['export_headings']=$heads;$data['export_rows']=collect($data['rows']??[])->map(fn($row)=>collect($heads)->map(fn($h)=>$row[$h]??'')->all())->all();
    }
}
