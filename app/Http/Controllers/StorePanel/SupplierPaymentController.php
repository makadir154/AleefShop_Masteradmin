<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\Account;
use App\Models\StorePanel\AccountTransaction;
use App\Models\StorePanel\Purchase;
use App\Models\StorePanel\Supplier;
use App\Models\StorePanel\SupplierPayment;
use App\Models\StorePanel\SupplierPaymentAllocation;
use App\StorePanel\Helpers\storeConfigHelper;
use App\StorePanel\Services\StoreDocumentNumberService;
use App\StorePanel\Services\Accounting\ChartOfAccountsService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class SupplierPaymentController extends Controller
{
    public function index(Request $request)
    {
        app(ChartOfAccountsService::class)->ensureDefaults();
        [$from,$to,$label]=$this->range($request);
        $payments=SupplierPayment::with(['supplier','account','paymentMethod','allocations'])
            ->whereBetween('payment_date',[$from,$to])
            ->when($request->integer('supplier_id'),fn($q,$id)=>$q->where('supplier_id',$id))
            ->when($request->filled('q'),function($q)use($request){$term=trim((string)$request->q);$q->where(fn($x)=>$x->where('payment_no','like',"%{$term}%")->orWhere('reference','like',"%{$term}%")->orWhere('transaction_no','like',"%{$term}%")->orWhereHas('supplier',fn($s)=>$s->where('name','like',"%{$term}%")->orWhere('code','like',"%{$term}%")));})
            ->orderByDesc('payment_date')->orderByDesc('id')->paginate(20)->withQueryString();
        $suppliers=Supplier::query()->orderBy('name')->get(['id','name','code']);
        return view('store-panel::payments.index',['kind'=>'supplier','title'=>'Supplier Payments','payments'=>$payments,'parties'=>$suppliers,'partyLabel'=>'Supplier','partyField'=>'supplier_id','rangeLabel'=>$label]);
    }
    public function create(Request $r){return $this->form(null,(int)$r->get('supplier_id'));}
    public function edit(SupplierPayment $supplierPayment){return $this->form($supplierPayment,(int)$supplierPayment->supplier_id);}
    private function form(?SupplierPayment $payment,int $partyId=0)
    {
        app(ChartOfAccountsService::class)->ensureDefaults();
        $suppliers=Supplier::query()->orderBy('name')->get(['id','name','code','opening_balance']);$accounts=Account::query()->paymentTransaction()->with('method:id,name,code,type')->orderByDesc('is_primary')->orderBy('name')->get(['id','name','code','account_no','provider','payment_method_id','type','is_primary']);$documents=$partyId?$this->supplierDocuments($partyId,$payment?->id):collect();$payment?->load('allocations');
        return view('store-panel::payments.form',compact('payment','accounts','documents')+['kind'=>'supplier','title'=>$payment?'Edit Supplier Payment':'Pay Supplier','parties'=>$suppliers,'partyLabel'=>'Supplier','partyField'=>'supplier_id','partyId'=>$partyId]);
    }
    public function documents(Request $r){$id=(int)$r->get('supplier_id');abort_unless(Supplier::whereKey($id)->exists(),404);return response()->json(['ok'=>true,'items'=>$this->supplierDocuments($id,$r->integer('payment_id'))->values()]);}
    public function accounts(Request $r){$term=trim((string)$r->get('q',''));$items=Account::query()->paymentTransaction()->with('method:id,name,code,type')->when($term,fn($q)=>$q->where(fn($w)=>$w->where('name','like',"%{$term}%")->orWhere('code','like',"%{$term}%")->orWhere('account_no','like',"%{$term}%")->orWhere('provider','like',"%{$term}%")))->orderByDesc('is_primary')->orderBy('name')->get(['id','name','code','account_no','provider','payment_method_id','type','is_primary']);return response()->json(['ok'=>true,'items'=>$items]);}
    public function fetch(Request $r){return redirect()->route('store-panel.supplier_payments.index',$r->query());}
    public function store(Request $r){return $this->persist($r,new SupplierPayment());}
    public function update(Request $r,SupplierPayment $supplierPayment){return $this->persist($r,$supplierPayment);}
    private function persist(Request $request,SupplierPayment $payment)
    {
        $data=$request->validate(['supplier_id'=>['required',Supplier::existsRuleForCurrentStore()],'payment_date'=>['required','date'],'amount'=>['required','numeric','min:0.01'],'account_id'=>['required',Account::existsRuleForCurrentStore()],'reference'=>['nullable','string','max:120'],'mobile_number'=>['nullable','string','max:40'],'transaction_no'=>['nullable','string','max:120'],'cheque_no'=>['nullable','string','max:80'],'cheque_bank_name'=>['nullable','string','max:120'],'cheque_branch_name'=>['nullable','string','max:120'],'cheque_issue_date'=>['nullable','date'],'cheque_encash_date'=>['nullable','date'],'notes'=>['nullable','string','max:1000'],'attachment'=>['nullable','file','mimes:pdf,doc,docx','max:5120'],'allocations'=>['nullable','array'],'allocations.*.key'=>['nullable','string'],'allocations.*.amount'=>['nullable','numeric','min:0']]);
        $account=Account::query()->paymentTransaction()->whereKey($data['account_id'])->first();if(!$account)throw ValidationException::withMessages(['account_id'=>'Select a valid cash, bank or mobile bank account.']);$data['payment_method_id']=$account->payment_method_id;$editing=$payment->exists;$oldId=$editing?$payment->id:null;
        return DB::transaction(function()use($request,$data,$payment,$oldId,$editing){if($editing){SupplierPaymentAllocation::where('supplier_payment_id',$payment->id)->delete();AccountTransaction::where('type','supplier_payment')->where('reference_table','supplier_payments')->where('reference_id',$payment->id)->delete();}$docs=$this->supplierDocuments((int)$data['supplier_id'],$oldId,true)->keyBy('key');$submitted=collect($data['allocations']??[])->filter(fn($x)=>(float)($x['amount']??0)>0);$allocated=0.0;$normalized=[];foreach($submitted as $row){$key=(string)($row['key']??'');$doc=$docs->get($key);if(!$doc)throw ValidationException::withMessages(['allocations'=>'One or more selected purchases are invalid.']);$cash=round((float)($row['amount']??0),2);if($cash>round((float)$doc['due']+.009,2))throw ValidationException::withMessages(['allocations'=>"Allocation exceeds due for {$doc['label']}."]);$allocated+=$cash;$normalized[]=[$doc,$cash];}$amount=round((float)$data['amount'],2);if($allocated>$amount+.009)throw ValidationException::withMessages(['amount'=>'Allocated amount cannot exceed paid amount.']);$advance=round(max(0,$amount-$allocated),2);
            $attachment=$payment->attachment_path;
            $attachmentOriginalName=$payment->attachment_original_name;
            $oldAttachmentPath=$payment->attachment_path;
            if($request->hasFile('attachment')){
                $uploadedFile=$request->file('attachment');
                $attachment=$uploadedFile->store('store-panel/payments','public');
                $originalName=basename(str_replace('\\','/',$uploadedFile->getClientOriginalName()));
                $attachmentOriginalName=substr($originalName ?: ('attachment.'.$uploadedFile->getClientOriginalExtension()),0,255);
            }
            $payment->fill($data);
            $payment->payment_no=$payment->payment_no?:$this->generatePaymentNo();
            $payment->apply_mode='manual';
            $payment->amount=$amount;
            $payment->advance_amount=$advance;
            $payment->attachment_path=$attachment;
            $payment->attachment_original_name=$attachmentOriginalName;
            $payment->save();
            if($request->hasFile('attachment') && $oldAttachmentPath && $oldAttachmentPath!==$attachment){Storage::disk('public')->delete($oldAttachmentPath);}
            foreach($normalized as [$doc,$cash])if($cash>0)SupplierPaymentAllocation::create(['supplier_payment_id'=>$payment->id,'supplier_id'=>$data['supplier_id'],'kind'=>$doc['kind'],'purchase_id'=>$doc['purchase_id'],'amount'=>$cash,'alloc_date'=>$data['payment_date'],'note'=>'Selected purchase allocation']);
            AccountTransaction::create(['account_id'=>$data['account_id'],'dc'=>'debit','amount'=>$amount,'type'=>'supplier_payment','reference_no'=>$payment->payment_no,'reference_id'=>$payment->id,'reference_table'=>'supplier_payments','tx_date'=>$data['payment_date'],'remark'=>'Supplier payment '.$payment->payment_no,'created_by'=>storeConfigHelper::actorId()]);
            $url=route('store-panel.supplier_payments.print',$payment);
            if($request->expectsJson())return response()->json(['ok'=>true,'message'=>'Supplier payment saved successfully.','print_url'=>$url]);
            return redirect()->route($request->boolean('save_new') ? 'store-panel.supplier_payments.create' : 'store-panel.supplier_payments.index')->with('success','Supplier payment saved successfully.');});
    }
    public function destroy(SupplierPayment $supplierPayment){DB::transaction(function()use($supplierPayment){SupplierPaymentAllocation::where('supplier_payment_id',$supplierPayment->id)->delete();AccountTransaction::where('type','supplier_payment')->where('reference_table','supplier_payments')->where('reference_id',$supplierPayment->id)->delete();if($supplierPayment->attachment_path)Storage::disk('public')->delete($supplierPayment->attachment_path);$supplierPayment->delete();});return request()->expectsJson()?response()->json(['ok'=>true,'message'=>'Payment deleted.']):back()->with('success','Payment deleted.');}
    public function downloadAttachment(SupplierPayment $supplierPayment)
    {
        $path=(string)$supplierPayment->attachment_path;
        abort_if($path==='',404,'No attachment is available for this payment.');
        $disk=Storage::disk('public');
        abort_unless($disk->exists($path),404,'The attachment file could not be found.');
        $downloadName=$supplierPayment->attachment_original_name ?: basename($path);
        $downloadName=basename(str_replace('\\','/',$downloadName));
        return $disk->download($path,$downloadName);
    }

    public function print(SupplierPayment $supplierPayment){$supplierPayment->load(['supplier','account','paymentMethod','allocations.purchase']);return view('store-panel::payments.print',['kind'=>'supplier','title'=>'Supplier Payment Voucher','payment'=>$supplierPayment,'party'=>$supplierPayment->supplier,'allocations'=>$supplierPayment->allocations]);}
    private function supplierDocuments(int $supplierId, ?int $excludePaymentId = null, bool $lock = false)
    {
        $supplierQuery = Supplier::query()->whereKey($supplierId);
        if ($lock) {
            $supplierQuery->lockForUpdate();
        }
        $supplier = $supplierQuery->firstOrFail();

        $out = collect();
        $openingPaid = (float) SupplierPaymentAllocation::where('supplier_id', $supplierId)
            ->where('kind', 'opening')
            ->when($excludePaymentId, fn ($q, $id) => $q->where('supplier_payment_id', '!=', $id))
            ->sum('amount');
        $openingDue = max(0, (float) $supplier->opening_balance - $openingPaid);
        if ($openingDue > .009) {
            $out->push([
                'key' => 'opening',
                'kind' => 'opening',
                'purchase_id' => null,
                'label' => 'Opening Balance',
                'date' => '',
                'total' => (float) $supplier->opening_balance,
                'due' => round($openingDue, 2),
            ]);
        }

        $purchaseQuery = Purchase::query()
            ->where('supplier_id', $supplierId)
            ->where('status', '!=', 'cancelled')
            ->withSum('items as items_sum_line_total', 'line_total')
            ->orderBy('purchase_date')
            ->orderBy('id');
        if ($lock) {
            $purchaseQuery->lockForUpdate();
        }

        foreach ($purchaseQuery->get() as $purchase) {
            $paid = (float) SupplierPaymentAllocation::where('purchase_id', $purchase->id)
                ->where('kind', 'purchase')
                ->when($excludePaymentId, fn ($q, $id) => $q->where('supplier_payment_id', '!=', $id))
                ->sum('amount');
            $total = $purchase->effective_total;
            $due = max(0, $total - $paid);
            if ($due > .009) {
                $out->push([
                    'key' => 'purchase_'.$purchase->id,
                    'kind' => 'purchase',
                    'purchase_id' => $purchase->id,
                    'label' => $purchase->po_number,
                    'date' => optional($purchase->purchase_date)->format('Y-m-d'),
                    'total' => $total,
                    'due' => round($due, 2),
                ]);
            }
        }

        if ($excludePaymentId) {
            $existing = SupplierPaymentAllocation::where('supplier_payment_id', $excludePaymentId)
                ->get()
                ->keyBy(fn ($allocation) => $allocation->kind === 'opening' ? 'opening' : 'purchase_'.$allocation->purchase_id);
            $out = $out->map(function ($document) use ($existing) {
                $allocation = $existing->get($document['key']);
                $document['current_amount'] = (float) ($allocation?->amount ?? 0);
                return $document;
            });
        }

        return $out;
    }
    private function generatePaymentNo(){return StoreDocumentNumberService::next(channel:'SPAY',targetTable:'supplier_payments',targetColumn:'payment_no',storeId:storeConfigHelper::storeId());}
    private function range(Request $r):array{$now=now();$mode=(string)$r->get('date_mode','monthly');if($mode==='today'){$f=$t=$now->toDateString();$label=$now->format('d M Y');}elseif($mode==='yearly'){$y=(int)$r->get('year',$now->year);$f=Carbon::create($y,1,1)->toDateString();$t=Carbon::create($y,12,31)->toDateString();$label=(string)$y;}elseif($mode==='custom'){$f=(string)$r->get('from',$now->copy()->startOfMonth()->toDateString());$t=(string)$r->get('to',$now->toDateString());$label="$f - $t";}else{$m=(string)$r->get('month',$now->format('Y-m'));try{$d=Carbon::createFromFormat('Y-m',$m);}catch(\Throwable){$d=$now;}$f=$d->copy()->startOfMonth()->toDateString();$t=$d->copy()->endOfMonth()->toDateString();$label=$d->format('F Y');}return[$f,$t,$label];}
}
