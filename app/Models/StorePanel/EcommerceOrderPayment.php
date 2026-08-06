<?php
namespace App\Models\StorePanel;
use Illuminate\Database\Eloquent\Model;
class EcommerceOrderPayment extends StoreScopedModel
{
    protected $fillable = ['ecommerce_order_id','payment_date','payment_method','amount','reference','note','created_by'];
    protected $casts = ['payment_date'=>'date','amount'=>'decimal:2'];
    public function order(){ return $this->belongsTo(EcommerceOrder::class,'ecommerce_order_id'); }
}
