<?php
namespace App\Models\StorePanel;
use Illuminate\Database\Eloquent\Model;
class EcommerceShipment extends StoreScopedModel
{
    protected $fillable = ['ecommerce_order_id','shipment_no','courier_name','tracking_no','shipping_charge','status','shipped_date','delivered_date','note'];
    protected $casts = ['shipping_charge'=>'decimal:2','shipped_date'=>'date','delivered_date'=>'date'];
}
