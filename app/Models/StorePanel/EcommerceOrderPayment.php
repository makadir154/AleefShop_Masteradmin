<?php
namespace App\Models\StorePanel;
use Illuminate\Database\Eloquent\Model;
class EcommerceOrderPayment extends Model
{
    protected $table = 'order_payments';
    protected $guarded = ['id'];
    protected $casts = ['amount'=>'decimal:3','exchange_rate'=>'decimal:6','original_amount'=>'decimal:3'];
    public function order(){ return $this->belongsTo(EcommerceOrder::class,'order_id'); }
}
