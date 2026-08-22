<?php

namespace App\Http\Controllers\StorePanel;

use App\Exports\StorePanel\RapidReportExport;
use App\StorePanel\Helpers\storeConfigHelper;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class RestaurantReportController extends Controller
{
    private const REPORTS = [
        'sales-register'=>'Restaurant Sales Register','menu-sales'=>'Menu-wise Sales','variation-sales'=>'Menu Variation Sales',
        'category-sales'=>'Menu Category Sales','order-type-sales'=>'Order Type Sales','table-sales'=>'Table-wise Sales',
        'waiter-sales'=>'Waiter-wise Sales','production-summary'=>'Production Summary','ingredient-consumption'=>'Ingredient Consumption',
        'direct-product-sales'=>'Direct Product Sales','purchase-register'=>'Ingredient Purchase Register','purchase-return'=>'Purchase Return Register',
        'expense-summary'=>'Restaurant Expense Summary','vat-summary'=>'VAT Summary','profit-summary'=>'Restaurant Profit Summary','daily-closing'=>'Restaurant Daily Closing',
    ];

    public function index(Request $request)
    {
        $this->restaurantOnly();
        return view('store-panel::restaurant_reports.index',['reports'=>self::REPORTS,'selected'=>$request->get('report','sales-register')]);
    }

    public function data(Request $request,string $report)
    {
        $this->restaurantOnly(); $this->title($report);
        $result=$this->generate($request,$report);
        $query=$request->query();
        return response()->json(['ok'=>true,'html'=>view('store-panel::restaurant_reports.partials.paper',['result'=>$result,'title'=>$this->title($report)])->render(),
            'print_url'=>route('store-panel.restaurant.reports.print',['report'=>$report]+$query),
            'export_url'=>route('store-panel.restaurant.reports.export',['report'=>$report]+$query)]);
    }
    public function print(Request $request,string $report){$this->restaurantOnly();$result=$this->generate($request,$report);return view('store-panel::restaurant_reports.print',['result'=>$result,'title'=>$this->title($report)]);}
    public function export(Request $request,string $report){$this->restaurantOnly();$result=$this->generate($request,$report);return Excel::download(new RapidReportExport($result['columns'],array_map('array_values',$result['rows']),$this->title($report)),str_replace('-','_',$report).'_'.now()->format('Ymd_His').'.xlsx');}

    private function generate(Request $request,string $report): array
    {
        [$from,$to]=$this->period($request); $store=(int)storeConfigHelper::storeId();
        $rows=[];$columns=[];
        $orders=DB::table('restaurant_orders')->where('restaurant_orders.store_id',$store)->whereBetween(DB::raw('DATE(restaurant_orders.created_at)'),[$from,$to])->where('restaurant_orders.status','paid');
        switch($report){
            case 'sales-register':
                $columns=['Date','Order','Customer','Type','Subtotal','Discount','VAT','Total','Paid'];
                $rows=(clone $orders)->orderBy('restaurant_orders.created_at')->get()->map(fn($r)=>[$r->created_at,$r->order_no,$r->customer_name ?: 'Walk-in',ucwords(str_replace('_',' ',$r->order_type)),(float)$r->subtotal,(float)$r->discount,(float)$r->vat,(float)$r->total,(float)$r->paid_amount])->all(); break;
            case 'menu-sales': case 'variation-sales': case 'direct-product-sales':
                $q=DB::table('restaurant_order_items as i')->join('restaurant_orders as o','o.id','=','i.restaurant_order_id')->leftJoin('restaurant_menus as m','m.id','=','i.restaurant_menu_id')->leftJoin('restaurant_menu_variations as v','v.id','=','i.restaurant_menu_variation_id')->where('o.store_id',$store)->where('o.status','paid')->whereBetween(DB::raw('DATE(o.created_at)'),[$from,$to]);
                if($report==='direct-product-sales')$q->where('i.source_type','direct_product');
                if($report==='variation-sales'){$columns=['Menu','Variation','Qty','Sales','Cost','Profit'];$rows=$q->groupBy('i.restaurant_menu_id','i.restaurant_menu_variation_id','m.name','v.name')->selectRaw("COALESCE(m.name,i.product_name) menu_name, COALESCE(v.name,i.size,'Regular') variation_name, SUM(i.qty) qty, SUM(i.total) sales, SUM(COALESCE(i.buy_total,0)) cost")->get()->map(fn($r)=>[$r->menu_name,$r->variation_name,(float)$r->qty,(float)$r->sales,(float)$r->cost,(float)$r->sales-(float)$r->cost])->all();}
                else {$columns=['Menu','Qty','Sales','Cost','Profit'];$rows=$q->groupBy('i.restaurant_menu_id','m.name','i.product_name')->selectRaw("COALESCE(m.name,i.product_name) menu_name, SUM(i.qty) qty, SUM(i.total) sales, SUM(COALESCE(i.buy_total,0)) cost")->get()->map(fn($r)=>[$r->menu_name,(float)$r->qty,(float)$r->sales,(float)$r->cost,(float)$r->sales-(float)$r->cost])->all();} break;
            case 'category-sales':
                $columns=['Category','Qty','Sales'];$rows=DB::table('restaurant_order_items as i')->join('restaurant_orders as o','o.id','=','i.restaurant_order_id')->leftJoin('restaurant_menus as m','m.id','=','i.restaurant_menu_id')->leftJoin('categories as c','c.id','=','m.category_id')->where('o.store_id',$store)->where('o.status','paid')->whereBetween(DB::raw('DATE(o.created_at)'),[$from,$to])->groupBy('m.category_id','c.name')->selectRaw("COALESCE(c.name,'Uncategorized') category_name,SUM(i.qty) qty,SUM(i.total) sales")->get()->map(fn($r)=>[$r->category_name,(float)$r->qty,(float)$r->sales])->all(); break;
            case 'order-type-sales':
                $columns=['Order Type','Orders','Sales','VAT'];$rows=(clone $orders)->groupBy('order_type')->selectRaw('order_type,COUNT(*) count,SUM(total) sales,SUM(vat) vat')->get()->map(fn($r)=>[ucwords(str_replace('_',' ',$r->order_type)),(int)$r->count,(float)$r->sales,(float)$r->vat])->all(); break;
            case 'table-sales':
                $columns=['Table','Orders','Sales'];$rows=(clone $orders)->leftJoin('restaurant_tables as t','t.id','=','restaurant_orders.restaurant_table_id')->groupBy('restaurant_table_id','t.name')->selectRaw("COALESCE(t.name,'Takeaway/Delivery') table_name,COUNT(*) count,SUM(total) sales")->get()->map(fn($r)=>[$r->table_name,(int)$r->count,(float)$r->sales])->all(); break;
            case 'waiter-sales':
                $columns=['Waiter','Orders','Sales'];$rows=(clone $orders)->leftJoin('vendor_employees as e','e.id','=','restaurant_orders.waiter_id')->groupBy('waiter_id','e.f_name','e.l_name')->selectRaw("TRIM(CONCAT(COALESCE(e.f_name,''),' ',COALESCE(e.l_name,''))) waiter_name,COUNT(*) count,SUM(total) sales")->get()->map(fn($r)=>[$r->waiter_name?:'Unassigned',(int)$r->count,(float)$r->sales])->all(); break;
            case 'production-summary':
                $columns=['Date','Menu','Variation','Qty Produced','Ingredient Cost','Status'];$rows=DB::table('kitchen_productions as p')->leftJoin('restaurant_menus as m','m.id','=','p.restaurant_menu_id')->leftJoin('restaurant_menu_variations as v','v.id','=','p.restaurant_menu_variation_id')->where('p.store_id',$store)->whereBetween('p.production_date',[$from,$to])->orderBy('p.production_date')->get(['p.production_date','m.name as menu_name','v.name as variation_name','p.quantity','p.total_cost','p.status'])->map(fn($r)=>[$r->production_date,$r->menu_name,$r->variation_name?:'General',(float)$r->quantity,(float)$r->total_cost,$r->status])->all(); break;
            case 'ingredient-consumption':
                $columns=['Ingredient','Qty Used','Cost'];$rows=DB::table('kitchen_production_items as i')->join('kitchen_productions as p','p.id','=','i.kitchen_production_id')->join('items as x','x.id','=','i.product_id')->where('p.store_id',$store)->whereBetween('p.production_date',[$from,$to])->groupBy('i.product_id','x.name')->selectRaw('x.name,SUM(i.quantity) qty,SUM(i.line_cost) cost')->get()->map(fn($r)=>[$r->name,(float)$r->qty,(float)$r->cost])->all(); break;
            case 'purchase-register':
                $columns=['Date','PO','Supplier','Status','Subtotal','Tax','Total'];$rows=DB::table('purchase_orders as p')->leftJoin('suppliers as s','s.id','=','p.supplier_id')->where('p.store_id',$store)->whereBetween('p.order_date',[$from,$to])->orderBy('p.order_date')->get(['p.order_date','p.po_no','s.name as supplier','p.status','p.subtotal','p.tax','p.total_amount'])->map(fn($r)=>[$r->order_date,$r->po_no,$r->supplier,$r->status,(float)$r->subtotal,(float)$r->tax,(float)$r->total_amount])->all(); break;
            case 'purchase-return':
                $columns=['Date','Return No','Supplier','Status','Total'];$rows=DB::table('purchase_returns as r')->leftJoin('suppliers as s','s.id','=','r.supplier_id')->where('r.store_id',$store)->whereBetween('r.return_date',[$from,$to])->get(['r.return_date','r.return_no','s.name as supplier','r.status','r.total'])->map(fn($r)=>[$r->return_date,$r->return_no,$r->supplier,$r->status,(float)$r->total])->all(); break;
            case 'expense-summary':
                $columns=['Date','Description','Paid To','Amount'];$rows=DB::table('expenses')->where('store_id',$store)->whereBetween(DB::raw('COALESCE(expense_date,DATE(created_at))'),[$from,$to])->orderBy('expense_date')->get()->map(fn($r)=>[$r->expense_date?:substr((string)$r->created_at,0,10),$r->description,$r->paid_to,(float)$r->amount])->all(); break;
            case 'vat-summary':
                $columns=['Date','Orders','Taxable Sales','VAT','Gross Sales'];$rows=(clone $orders)->groupBy(DB::raw('DATE(restaurant_orders.created_at)'))->selectRaw('DATE(restaurant_orders.created_at) d,COUNT(*) cnt,SUM(total-vat) taxable,SUM(vat) vat,SUM(total) gross')->get()->map(fn($r)=>[$r->d,(int)$r->cnt,(float)$r->taxable,(float)$r->vat,(float)$r->gross])->all(); break;
            case 'profit-summary':
                $sales=(float)(clone $orders)->sum(DB::raw('total-vat'));$vat=(float)(clone $orders)->sum('vat');$cogs=(float)DB::table('restaurant_order_items as i')->join('restaurant_orders as o','o.id','=','i.restaurant_order_id')->where('o.store_id',$store)->where('o.status','paid')->whereBetween(DB::raw('DATE(o.created_at)'),[$from,$to])->sum('i.buy_total');$exp=(float)DB::table('expenses')->where('store_id',$store)->whereBetween(DB::raw('COALESCE(expense_date,DATE(created_at))'),[$from,$to])->sum('amount');$columns=['Metric','Amount'];$rows=[['Net Sales',$sales],['VAT Collected',$vat],['Cost of Menu / Direct Items',$cogs],['Operating Expenses',$exp],['Estimated Profit',$sales-$cogs-$exp]];break;
            case 'daily-closing':
                $columns=['Date','Orders','Sales','VAT','Paid','Due'];$rows=(clone $orders)->groupBy(DB::raw('DATE(restaurant_orders.created_at)'))->selectRaw('DATE(restaurant_orders.created_at) d,COUNT(*) cnt,SUM(total) sales,SUM(vat) vat,SUM(paid_amount) paid,SUM(due_amount) due')->get()->map(fn($r)=>[$r->d,(int)$r->cnt,(float)$r->sales,(float)$r->vat,(float)$r->paid,(float)$r->due])->all();break;
            default: abort(404);
        }
        return ['columns'=>$columns,'rows'=>array_map(function($row){$out=[];foreach($row as $k=>$v)$out[is_string($k)?$k:count($out)]=$v;return $out;},$rows),'from'=>$from,'to'=>$to];
    }
    private function period(Request $r): array{$from=$r->get('from',now()->startOfMonth()->toDateString());$to=$r->get('to',now()->toDateString());try{$f=Carbon::parse($from)->toDateString();$t=Carbon::parse($to)->toDateString();}catch(\Throwable $e){abort(422,'Invalid date range.');}if($f>$t)[$f,$t]=[$t,$f];return[$f,$t];}
    private function title(string $r): string{return self::REPORTS[$r]??abort(404,'Unknown restaurant report.');}
    private function restaurantOnly(): void{abort_unless(strtolower((string)storeConfigHelper::moduleType())==='restaurant',403);}
}
