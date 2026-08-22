<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        foreach (['customer_payments','supplier_payments'] as $table) {
            if (!Schema::hasTable($table)) continue;
            Schema::table($table, function (Blueprint $t) use ($table) {
                if (!Schema::hasColumn($table,'advance_amount')) $t->decimal('advance_amount',14,2)->default(0)->after('amount');
                if (!Schema::hasColumn($table,'mobile_number')) $t->string('mobile_number',40)->nullable();
                if (!Schema::hasColumn($table,'transaction_no')) $t->string('transaction_no',120)->nullable()->index();
                if (!Schema::hasColumn($table,'cheque_no')) $t->string('cheque_no',80)->nullable()->index();
                if (!Schema::hasColumn($table,'cheque_bank_name')) $t->string('cheque_bank_name',120)->nullable();
                if (!Schema::hasColumn($table,'cheque_branch_name')) $t->string('cheque_branch_name',120)->nullable();
                if (!Schema::hasColumn($table,'cheque_issue_date')) $t->date('cheque_issue_date')->nullable();
                if (!Schema::hasColumn($table,'cheque_encash_date')) $t->date('cheque_encash_date')->nullable();
                if (!Schema::hasColumn($table,'attachment_path')) $t->string('attachment_path',255)->nullable();
            });
        }
        if (Schema::hasTable('supplier_payments') && !Schema::hasColumn('supplier_payments','apply_mode')) {
            Schema::table('supplier_payments', fn(Blueprint $t)=>$t->string('apply_mode',20)->default('manual')->after('supplier_id'));
        }
        if (!Schema::hasTable('supplier_payment_allocations')) {
            Schema::create('supplier_payment_allocations', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('supplier_payment_id');
                $t->unsignedBigInteger('supplier_id');
                $t->enum('kind',['opening','purchase'])->default('purchase');
                $t->unsignedBigInteger('purchase_id')->nullable();
                $t->decimal('amount',14,2)->default(0);
                $t->date('alloc_date')->nullable();
                $t->string('note',255)->nullable();
                $t->timestamps();
                $t->index(['supplier_payment_id']);
                $t->index(['supplier_id','kind']);
                $t->index(['purchase_id','kind']);
            });
        }
        if (Schema::hasTable('payment_methods')) {
            DB::table('payment_methods')->updateOrInsert(['store_id'=>0,'code'=>'cheque'],['name'=>'Cheque','type'=>'other','is_active'=>1,'updated_at'=>now(),'created_at'=>now()]);
        }

        // Backfill legacy supplier payments to opening/purchases FIFO so the new
        // Rapid-style allocation screen starts with accurate historical dues.
        if (Schema::hasTable('supplier_payment_allocations')) {
            $suppliers = DB::table('suppliers')->orderBy('id')->get(['id','store_id','opening_balance']);
            foreach ($suppliers as $supplier) {
                $openingAllocated = (float) DB::table('supplier_payment_allocations')->where('supplier_id',$supplier->id)->where('kind','opening')->sum('amount');
                $openingLeft = max(0, (float) ($supplier->opening_balance ?? 0) - $openingAllocated);
                $purchaseLeft = [];
                $purchases = DB::table('store_purchases')->where('store_id',$supplier->store_id)->where('supplier_id',$supplier->id)->where('status','!=','cancelled')->orderBy('purchase_date')->orderBy('id')->get(['id','total']);
                foreach ($purchases as $purchase) {
                    $alreadyAllocated = (float) DB::table('supplier_payment_allocations')->where('supplier_id',$supplier->id)->where('kind','purchase')->where('purchase_id',$purchase->id)->sum('amount');
                    $purchaseLeft[(int)$purchase->id] = max(0,(float)$purchase->total - $alreadyAllocated);
                }
                $payments = DB::table('supplier_payments')->where('store_id',$supplier->store_id)->where('supplier_id',$supplier->id)->orderBy('payment_date')->orderBy('id')->get();
                foreach ($payments as $payment) {
                    $alreadyAllocated = (float) DB::table('supplier_payment_allocations')->where('supplier_payment_id',$payment->id)->sum('amount');
                    $remaining=max(0,(float)$payment->amount - $alreadyAllocated);
                    if ($remaining>0 && $openingLeft>0) {
                        $take=min($remaining,$openingLeft); DB::table('supplier_payment_allocations')->insert(['supplier_payment_id'=>$payment->id,'supplier_id'=>$supplier->id,'kind'=>'opening','purchase_id'=>null,'amount'=>$take,'alloc_date'=>$payment->payment_date,'note'=>'Legacy FIFO opening allocation','created_at'=>now(),'updated_at'=>now()]); $openingLeft-=$take; $remaining-=$take;
                    }
                    foreach ($purchaseLeft as $purchaseId=>&$left) {
                        if ($remaining<=0) break; if ($left<=0) continue; $take=min($remaining,$left); DB::table('supplier_payment_allocations')->insert(['supplier_payment_id'=>$payment->id,'supplier_id'=>$supplier->id,'kind'=>'purchase','purchase_id'=>$purchaseId,'amount'=>$take,'alloc_date'=>$payment->payment_date,'note'=>'Legacy FIFO purchase allocation','created_at'=>now(),'updated_at'=>now()]); $left-=$take; $remaining-=$take;
                    }
                    unset($left);
                    DB::table('supplier_payments')->where('id',$payment->id)->update(['advance_amount'=>round($remaining,2)]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_payment_allocations');
        // Payment metadata columns are intentionally retained to keep downgrade non-destructive.
    }
};
