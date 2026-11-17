<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\SaleReturn;
use App\Models\StorePanel\User;
use App\StorePanel\Helpers\storeConfigHelper;
use App\StorePanel\Services\SaleReturnService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class SaleReturnController extends Controller
{
    public function index()
    {
        // User::forCurrentStore intentionally includes legacy customers whose store_id is NULL.
        $customers = User::forCurrentStore()->orderBy('name')->get(['id','name','phone']);
        return view('store-panel::sale_returns.index', compact('customers'));
    }

    public function fetch(Request $request)
    {
        $storeId = $this->currentStoreId();
        $q = trim((string)$request->get('q',''));
        $customerId = $request->get('customer_id');
        $from = $request->get('from_date');
        $to = $request->get('to_date');
        $mode = $request->get('mode');
        $status = $request->get('status');
        $perPage = (int)$request->get('per_page',10);
        $perPage = in_array($perPage,[10,20,30,40,50,100],true) ? $perPage : 10;

        $query = $this->ownedSaleReturnQuery($storeId)
            ->with([
                'customer:id,name,phone','sale:id,invoice_no','user:id,name','warehouse:id,name,code',
                'items.product:id,name,sku,barcode,product_code','items.variant:id,name,sku,barcode','items.batch:id,batch_no,lot_no,mfg_date,expiry_date',
                'payments.account:id,name,account_no','payments.method:id,name,code,type',
                'exchangeSale:id,invoice_no,total,status','exchangeSale.items.product:id,name,sku','exchangeSale.items.variant:id,name,sku','exchangeSale.items.batch:id,batch_no,lot_no,mfg_date,expiry_date',
            ])
            ->when($from,fn($x)=>$x->whereDate('return_date','>=',Carbon::parse($from)->toDateString()))
            ->when($to,fn($x)=>$x->whereDate('return_date','<=',Carbon::parse($to)->toDateString()))
            ->when($customerId,fn($x)=>$x->where('customer_id',$customerId))
            ->when($mode,fn($x)=>$x->where('mode',$mode))
            ->when($status,fn($x)=>$x->where('status',$status))
            ->when($q !== '', function ($x) use ($q,$storeId) {
                $x->where(function ($w) use ($q,$storeId) {
                    $w->where('return_no','like',"%{$q}%")
                        ->orWhereHas('sale',function($sale) use($q,$storeId){
                            $sale->where('invoice_no','like',"%{$q}%");
                            if ($this->salesTableHasStoreId()) $sale->where('store_id',$storeId);
                        })
                        ->orWhereHas('customer',fn($c)=>$c->where('name','like',"%{$q}%")->orWhere('phone','like',"%{$q}%"))
                        ->orWhereHas('items.product',fn($p)=>$p->where('name','like',"%{$q}%")->orWhere('sku','like',"%{$q}%")->orWhere('barcode','like',"%{$q}%"));
                });
            })->latest('id');

        $data = $query->paginate($perPage)->appends($request->query());
        return response()->json([
            'ok'=>true,
            'rows_html'=>view('store-panel::sale_returns._rows',['q'=>$data])->render(),
            'pagination_html'=>$this->paginationButtons($data),
            'total'=>$data->total(),'per_page'=>$data->perPage(),'current_page'=>$data->currentPage(),'last_page'=>$data->lastPage(),
            'meta'=>['from'=>$data->firstItem() ?: 0,'to'=>$data->lastItem() ?: 0,'total'=>$data->total()],
        ]);
    }

    public function destroy(SaleReturn $saleReturn)
    {
        $this->ensureOwnSaleReturn($saleReturn,$this->currentStoreId());
        if ($saleReturn->status === 'confirmed') {
            return response()->json(['ok'=>false,'message'=>'Confirmed return cannot be deleted. Use Void Return so stock and accounting are reversed safely.'],403);
        }
        $saleReturn->delete();
        return response()->json(['ok'=>true,'message'=>'Sale return deleted.']);
    }

    public function void(Request $request, SaleReturn $saleReturn, SaleReturnService $service)
    {
        $this->ensureOwnSaleReturn($saleReturn,$this->currentStoreId());
        $v = $request->validate([
            'reason'=>['required','string','min:3','max:500'],
            'manager_password'=>['required','string','max:255'],
        ]);
        $this->verifyManagerPassword($v['manager_password']);
        $result = $service->void($saleReturn,$v['reason'],storeConfigHelper::actorId(),storeConfigHelper::authType());
        return response()->json($result);
    }

    public function print(SaleReturn $saleReturn)
    {
        $this->ensureOwnSaleReturn($saleReturn,$this->currentStoreId());
        $saleReturn->load([
            'customer','sale','user','warehouse','items.product','items.variant','items.batch','items.warehouse',
            'payments.method','payments.account','exchangeSale.items.product','exchangeSale.items.variant','exchangeSale.items.batch',
        ]);
        return view('store-panel::pos_returns.print_thermal',[
            'return'=>$saleReturn,'items'=>$saleReturn->items,'payments'=>$saleReturn->payments,
        ]);
    }

    private function verifyManagerPassword(string $password): void
    {
        if (storeConfigHelper::isAdmin()) $manager = storeConfigHelper::admin();
        elseif (storeConfigHelper::vendor()) $manager = storeConfigHelper::vendor();
        else {
            $vendorId = storeConfigHelper::vendorId();
            $manager = $vendorId ? \App\Models\Vendor::query()->find($vendorId) : null;
        }
        if (! $manager || ! Hash::check($password,(string)$manager->password)) {
            throw ValidationException::withMessages(['manager_password'=>'Manager password is incorrect.']);
        }
    }

    private function paginationButtons($paginator): string
    {
        if ($paginator->lastPage() <= 1) return '';
        $current=$paginator->currentPage(); $last=$paginator->lastPage();
        $btn=function($page,$label=null,$active=false,$disabled=false){
            $label=$label??$page; $cls='inline-flex items-center justify-center h-9 px-3 border-2 border-gray-200 hover:bg-gray-50';
            if($active)$cls.=' bg-gray-900 text-white border-gray-900 hover:bg-gray-800';
            if($disabled)$cls.=' opacity-40 pointer-events-none';
            return '<a href="#" data-page="'.$page.'" class="'.$cls.'">'.$label.'</a>';
        };
        $html='<div class="flex flex-wrap gap-2 justify-end">'.$btn(max(1,$current-1),'Prev',false,$current<=1);
        $start=max(1,$current-2); $end=min($last,$current+2);
        if($start>1){$html.=$btn(1,'1',$current===1); if($start>2)$html.='<span class="h-9 px-2 flex items-center text-gray-500">…</span>';}
        for($i=$start;$i<=$end;$i++)$html.=$btn($i,(string)$i,$i===$current);
        if($end<$last){if($end<$last-1)$html.='<span class="h-9 px-2 flex items-center text-gray-500">…</span>'; $html.=$btn($last,(string)$last,$current===$last);}
        return $html.$btn(min($last,$current+1),'Next',false,$current>=$last).'</div>';
    }

    private function ownedSaleReturnQuery(int $storeId)
    {
        $table=(new SaleReturn())->getTable();
        return SaleReturn::withoutStore()->when(
            Schema::hasColumn($table,'store_id'),
            fn($q)=>$q->where($table.'.store_id',$storeId),
            fn($q)=>$this->salesTableHasStoreId() ? $q->whereHas('sale',fn($s)=>$s->where('store_id',$storeId)) : $q
        );
    }

    private function ensureOwnSaleReturn(SaleReturn $saleReturn,int $storeId): void
    {
        abort_unless($this->ownedSaleReturnQuery($storeId)->whereKey($saleReturn->getKey())->exists(),403,'This sale return does not belong to your store.');
    }

    private function salesTableHasStoreId(): bool
    {
        return Schema::hasTable('sales') && Schema::hasColumn('sales','store_id');
    }

    private function currentStoreId(): int
    {
        $id=storeConfigHelper::storeId(); abort_if(!$id,403,'No store assigned.'); return (int)$id;
    }
}
