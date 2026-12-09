<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;

class PurchaseReturn extends StoreScopedModel
{
    protected $fillable = [
        'return_no','supplier_id','purchase_id','return_type','return_date','status',
        'subtotal','discount','vat','vat_type','vat_percent','total','notes','returned_at','user_id'
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'discount' => 'decimal:2',
        'vat' => 'decimal:2',
        'vat_percent' => 'decimal:3',
        'total' => 'decimal:2',
        'returned_at' => 'datetime',
    ];

    public function items() { return $this->hasMany(PurchaseReturnItem::class); }
    public function supplier() { return $this->belongsTo(Supplier::class); }
    public function user() { return $this->belongsTo(User::class); }
    public function purchase() { return $this->belongsTo(Purchase::class); }

    
}
