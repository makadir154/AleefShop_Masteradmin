<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\Account;
use App\Models\StorePanel\AccountTransaction;
use App\Models\StorePanel\CustomerPayment;
use App\Models\StorePanel\CustomerPaymentAllocation;
use App\Models\StorePanel\Sale;
use App\Models\StorePanel\SalePayment;
use App\Models\StorePanel\User;
use App\StorePanel\Helpers\storeConfigHelper;
use App\StorePanel\Services\StoreDocumentNumberService;
use App\StorePanel\Services\Accounting\ChartOfAccountsService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class CustomerPaymentController extends Controller
{
    public function index(Request $request)
    {
        app(ChartOfAccountsService::class)->ensureDefaults();
        [$from,$to,$label]=$this->range($request);
        $payments=CustomerPayment::with(['customer','account','paymentMethod','allocations'])
            ->whereBetween('payment_date',[$from,$to])
            ->when($request->integer('customer_id'),fn($q,$id)=>$q->where('customer_id',$id))
            ->when($request->filled('q'),function($q)use($request){$term=trim((string)$request->q);$q->where(fn($x)=>$x->where('payment_no','like',"%{$term}%")->orWhere('reference','like',"%{$term}%")->orWhere('transaction_no','like',"%{$term}%")->orWhereHas('customer',fn($c)=>$c->where('name','like',"%{$term}%")->orWhere('phone','like',"%{$term}%")));})
            ->orderByDesc('payment_date')->orderByDesc('id')->paginate(20)->withQueryString();
        $customers=User::forCurrentStore()->orderBy('name')->get(['id','name','f_name','l_name','code','phone']);
        return view('store-panel::payments.index',['kind'=>'customer','title'=>'Customer Payments','payments'=>$payments,'parties'=>$customers,'partyLabel'=>'Customer','partyField'=>'customer_id','rangeLabel'=>$label]);
    }

    public function create(Request $request){return $this->form(null,(int)$request->get('customer_id'));}
    public function edit(CustomerPayment $customerPayment){return $this->form($customerPayment,(int)$customerPayment->customer_id);}

    private function form(?CustomerPayment $payment,int $partyId=0)
    {
        app(ChartOfAccountsService::class)->ensureDefaults();
        $customers=User::forCurrentStore()->orderBy('name')->get(['id','name','f_name','l_name','code','phone','opening_balance']);
        $accounts=Account::query()->paymentTransaction()->with('method:id,name,code,type')->orderByDesc('is_primary')->orderBy('name')->get(['id','name','code','account_no','provider','payment_method_id','type','is_primary']);
        $documents=$partyId?$this->customerDocuments($partyId,$payment?->id):collect();
        $payment?->load('allocations');
        return view('store-panel::payments.form',compact('payment','accounts','documents')+['kind'=>'customer','title'=>$payment?'Edit Customer Payment':'Receive Customer Payment','parties'=>$customers,'partyLabel'=>'Customer','partyField'=>'customer_id','partyId'=>$partyId]);
    }

    public function documents(Request $request)
    {
        $id=(int)$request->get('customer_id'); abort_unless(User::forCurrentStore()->whereKey($id)->exists(),404);
        return response()->json(['ok'=>true,'items'=>$this->customerDocuments($id,$request->integer('payment_id'))->values()]);
    }

    // compatibility endpoint used by older payment UI
    public function sales(Request $request){return $this->documents($request);}

    public function accounts(Request $request)
    {
        $term=trim((string)$request->get('q',''));
        $items=Account::query()->paymentTransaction()->with('method:id,name,code,type')->when($term,fn($q)=>$q->where(fn($w)=>$w->where('name','like',"%{$term}%")->orWhere('code','like',"%{$term}%")->orWhere('account_no','like',"%{$term}%")->orWhere('provider','like',"%{$term}%")))->orderByDesc('is_primary')->orderBy('name')->get(['id','name','code','account_no','provider','payment_method_id','type','is_primary']);
        return response()->json(['ok'=>true,'items'=>$items]);
    }

    public function fetch(Request $request){return redirect()->route('store-panel.customer_payments.index',$request->query());}

    public function store(Request $request){return $this->persist($request,new CustomerPayment());}
    public function update(Request $request,CustomerPayment $customerPayment){return $this->persist($request,$customerPayment);}

    private function persist(Request $request,CustomerPayment $payment)
    {
        $data=$request->validate([
            'customer_id'=>['required',User::existsRuleForCurrentStore()], 'payment_date'=>['required','date'], 'amount'=>['required','numeric','min:0.01'],
            'account_id'=>['required',Account::existsRuleForCurrentStore()],
            'reference'=>['nullable','string','max:120'],'mobile_number'=>['nullable','string','max:40'],'transaction_no'=>['nullable','string','max:120'],
            'cheque_no'=>['nullable','string','max:80'],'cheque_bank_name'=>['nullable','string','max:120'],'cheque_branch_name'=>['nullable','string','max:120'],
            'cheque_issue_date'=>['nullable','date'],'cheque_encash_date'=>['nullable','date'],'notes'=>['nullable','string','max:1000'],'attachment'=>['nullable','file','max:5120'],
            'allocations'=>['nullable','array'],'allocations.*.key'=>['nullable','string'],'allocations.*.amount'=>['nullable','numeric','min:0'],'allocations.*.discount'=>['nullable','numeric','min:0'],
        ]);
        $account=Account::query()->paymentTransaction()->whereKey($data['account_id'])->first();
        if(!$account) throw ValidationException::withMessages(['account_id'=>'Select a valid cash, bank or mobile bank account.']);
        $data['payment_method_id']=$account->payment_method_id;
        $editing=$payment->exists; $oldId=$editing?$payment->id:null;
        return DB::transaction(function()use($request,$data,$payment,$oldId,$editing){
            if($editing){$this->deleteMirroredSalePayments($payment);CustomerPaymentAllocation::where('customer_payment_id',$payment->id)->delete();AccountTransaction::where('type','customer_payment')->where('reference_table','customer_payments')->where('reference_id',$payment->id)->delete();}
            $docs=$this->customerDocuments((int)$data['customer_id'],$oldId)->keyBy('key');
            $submitted=collect($data['allocations']??[])->filter(fn($x)=>(float)($x['amount']??0)>0||(float)($x['discount']??0)>0);
            if($submitted->isEmpty()) $submitted=$this->autoCustomerAllocations($docs,(float)$data['amount']);
            $cashAllocated=0.0;$discount=0.0;$normalized=[];
            foreach($submitted as $row){$key=(string)($row['key']??'');$doc=$docs->get($key);if(!$doc)throw ValidationException::withMessages(['allocations'=>'One or more selected invoices are invalid.']);$cash=round((float)($row['amount']??0),2);$disc=round((float)($row['discount']??0),2);if($cash+$disc>round((float)$doc['due']+.009,2))throw ValidationException::withMessages(['allocations'=>"Allocation exceeds due for {$doc['label']}."]);$cashAllocated+=$cash;$discount+=$disc;$normalized[]=[$doc,$cash,$disc];}
            $amount=round((float)$data['amount'],2);if($cashAllocated>$amount+.009)throw ValidationException::withMessages(['amount'=>'Allocated amount cannot exceed received amount.']);$advance=round(max(0,$amount-$cashAllocated),2);
            $attachment=$payment->attachment_path;if($request->hasFile('attachment')){if($attachment)Storage::disk('public')->delete($attachment);$attachment=$request->file('attachment')->store('store-panel/payments','public');}
            $payment->fill($data);$payment->payment_no=$payment->payment_no?:$this->generatePaymentNo();$payment->apply_mode='manual';$payment->sale_id=collect($normalized)->first(fn($x)=>$x[0]['kind']==='sale')[0]['sale_id']??null;$payment->amount=$amount;$payment->advance_amount=$advance;$payment->discount=round($discount,2);$payment->attachment_path=$attachment;$payment->save();
            foreach($normalized as [$doc,$cash,$disc]){if($cash+$disc<=0)continue;CustomerPaymentAllocation::create(['customer_payment_id'=>$payment->id,'customer_id'=>$data['customer_id'],'kind'=>$doc['kind'],'sale_id'=>$doc['sale_id'],'amount'=>$cash,'discount'=>$disc,'alloc_date'=>$data['payment_date'],'note'=>'Rapid payment allocation']);}
            $this->syncSalePaymentsFromCustomerPayment($payment);
            AccountTransaction::create(['account_id'=>$data['account_id'],'dc'=>'credit','amount'=>$amount,'type'=>'customer_payment','reference_no'=>$payment->payment_no,'reference_id'=>$payment->id,'reference_table'=>'customer_payments','tx_date'=>$data['payment_date'],'remark'=>'Customer payment '.$payment->payment_no,'created_by'=>storeConfigHelper::actorId()]);
            $url=route('store-panel.customer_payments.print',$payment);if($request->expectsJson())return response()->json(['ok'=>true,'message'=>'Customer payment saved successfully.','print_url'=>$url]);return redirect()->route($request->boolean('save_new') ? 'store-panel.customer_payments.create' : 'store-panel.customer_payments.index')->with('success','Customer payment saved successfully.');
        });
    }

    public function destroy(CustomerPayment $customerPayment)
    {
        DB::transaction(function()use($customerPayment){$this->deleteMirroredSalePayments($customerPayment);CustomerPaymentAllocation::where('customer_payment_id',$customerPayment->id)->delete();AccountTransaction::where('type','customer_payment')->where('reference_table','customer_payments')->where('reference_id',$customerPayment->id)->delete();if($customerPayment->attachment_path)Storage::disk('public')->delete($customerPayment->attachment_path);$customerPayment->delete();});
        return request()->expectsJson()?response()->json(['ok'=>true,'message'=>'Payment deleted.']):back()->with('success','Payment deleted.');
    }

    public function print(CustomerPayment $customerPayment){$customerPayment->load(['customer','account','paymentMethod','allocations.sale']);return view('store-panel::payments.print',['kind'=>'customer','title'=>'Customer Payment Receipt','payment'=>$customerPayment,'party'=>$customerPayment->customer,'allocations'=>$customerPayment->allocations]);}

    private function customerDocuments(int $customerId,?int $excludePaymentId=null)
    {
        $customer=User::forCurrentStore()->findOrFail($customerId);$out=collect();
        $openingPaid=(float)CustomerPaymentAllocation::where('customer_id',$customerId)->where('kind','opening')->when($excludePaymentId,fn($q,$id)=>$q->where('customer_payment_id','!=',$id))->sum(DB::raw('amount+discount'));
        $openingDue=max(0,(float)$customer->opening_balance-$openingPaid);if($openingDue>.009)$out->push(['key'=>'opening','kind'=>'opening','sale_id'=>null,'label'=>'Opening Balance','date'=>'','total'=>(float)$customer->opening_balance,'due'=>round($openingDue,2)]);
        $sales=Sale::where('customer_id',$customerId)->where('status','!=','cancelled')->orderBy('sale_date')->orderBy('id')->get(['id','invoice_no','sale_date','total']);
        foreach($sales as $sale){$paid=(float)SalePayment::where('sale_id',$sale->id)->when($excludePaymentId,fn($q,$id)=>$q->where(fn($w)=>$w->whereNull('source_type')->orWhere('source_type','!=','customer_payment')->orWhere('source_id','!=',$id)))->sum('amount');$disc=(float)CustomerPaymentAllocation::where('sale_id',$sale->id)->where('kind','sale')->when($excludePaymentId,fn($q,$id)=>$q->where('customer_payment_id','!=',$id))->sum('discount');$due=max(0,(float)$sale->total-$paid-$disc);if($due>.009)$out->push(['key'=>'sale_'.$sale->id,'kind'=>'sale','sale_id'=>$sale->id,'label'=>$sale->invoice_no,'date'=>optional($sale->sale_date)->format('Y-m-d'),'total'=>(float)$sale->total,'due'=>round($due,2)]);}
        if($excludePaymentId){$existing=CustomerPaymentAllocation::where('customer_payment_id',$excludePaymentId)->get()->keyBy(fn($a)=>$a->kind==='opening'?'opening':'sale_'.$a->sale_id);$out=$out->map(function($d)use($existing){$a=$existing->get($d['key']);$d['current_amount']=(float)($a?->amount??0);$d['current_discount']=(float)($a?->discount??0);return $d;});}return $out;
    }
    private function autoCustomerAllocations($docs,float $amount){$left=$amount;$rows=collect();foreach($docs as $d){if($left<=0)break;$take=min($left,(float)$d['due']);if($take>0)$rows->push(['key'=>$d['key'],'amount'=>$take,'discount'=>0]);$left-=$take;}return $rows;}
    private function syncSalePaymentsFromCustomerPayment(CustomerPayment $payment){$payment->load('allocations');foreach($payment->allocations as $a)if($a->kind==='sale'&&$a->sale_id&&(float)$a->amount>0)SalePayment::create(['sale_id'=>$a->sale_id,'payment_method_id'=>$payment->payment_method_id,'account_id'=>$payment->account_id,'amount'=>$a->amount,'reference'=>$payment->reference?:$payment->payment_no,'source_type'=>'customer_payment','source_id'=>$payment->id]);}
    private function deleteMirroredSalePayments(CustomerPayment $payment){SalePayment::where('source_type','customer_payment')->where('source_id',$payment->id)->delete();}
    private function generatePaymentNo(){return StoreDocumentNumberService::next(channel:'CPAY',targetTable:'customer_payments',targetColumn:'payment_no',storeId:storeConfigHelper::storeId());}
    private function range(Request $r):array{$now=now();$mode=(string)$r->get('date_mode','monthly');if($mode==='today'){$f=$t=$now->toDateString();$label=$now->format('d M Y');}elseif($mode==='yearly'){$y=(int)$r->get('year',$now->year);$f=Carbon::create($y,1,1)->toDateString();$t=Carbon::create($y,12,31)->toDateString();$label=(string)$y;}elseif($mode==='custom'){$f=(string)$r->get('from',$now->copy()->startOfMonth()->toDateString());$t=(string)$r->get('to',$now->toDateString());$label="$f - $t";}else{$m=(string)$r->get('month',$now->format('Y-m'));try{$d=Carbon::createFromFormat('Y-m',$m); }catch(\Throwable){$d=$now;}$f=$d->copy()->startOfMonth()->toDateString();$t=$d->copy()->endOfMonth()->toDateString();$label=$d->format('F Y');}return[$f,$t,$label];}
}
