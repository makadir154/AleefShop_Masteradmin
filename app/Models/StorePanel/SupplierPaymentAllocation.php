<?php
namespace App\Models\StorePanel;
use Illuminate\Database\Eloquent\Model;
class SupplierPaymentAllocation extends Model
{
    protected $fillable=['supplier_payment_id','supplier_id','kind','purchase_id','amount','alloc_date','note'];
    protected $casts=['amount'=>'decimal:2','alloc_date'=>'date'];
    public function payment(){return $this->belongsTo(SupplierPayment::class,'supplier_payment_id');}
    public function supplier(){return $this->belongsTo(Supplier::class);}
    public function purchase(){return $this->belongsTo(Purchase::class);}
}
