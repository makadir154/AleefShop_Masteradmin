<?php
namespace App\Models\StorePanel;
use Illuminate\Database\Eloquent\Model;
class EcommerceShipment extends StoreScopedModel
{
    protected $fillable = ['order_id','ecommerce_order_id','shipment_no','courier_name','tracking_no','shipping_charge','status','shipped_date','delivered_date','note','delivery_status','delivery_man_id','assigned_delivery_man_id','delivery_note','assigned_by','assigned_at'];
    protected $casts = ['shipping_charge'=>'decimal:2','shipped_date'=>'date','delivered_date'=>'date'];

    public function order(){ return $this->belongsTo(EcommerceOrder::class, 'order_id'); }
}
