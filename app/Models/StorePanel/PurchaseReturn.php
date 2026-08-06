<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;

class PurchaseReturn extends StoreScopedModel
{
    protected $fillable = [
        'return_no','supplier_id','purchase_id','return_type','return_date','status',
        'subtotal','total','notes','returned_at','user_id'
    ];

    public function items() { return $this->hasMany(PurchaseReturnItem::class); }
    public function supplier() { return $this->belongsTo(Supplier::class); }
    public function user() { return $this->belongsTo(User::class); }
    public function purchase() { return $this->belongsTo(Purchase::class); }

    
}
