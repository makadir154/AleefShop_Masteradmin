<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;

class SaleReturn extends StoreScopedModel
{
    protected $fillable = [
        'return_no',
        'return_date',
        'return_time',
        'returned_at',
        'sale_id',
        'customer_id',
        'pos_register_id',
        'pos_register_session_id',
        'user_id',
        'mode',
        'subtotal',
        'discount',
        'vat',
        'total',
        'refund_amount',
        'adjustment_amount',
        'exchange_sale_total',
        'exchange_sale_id',
        'reason',
        'note',
        'status'
    ];

    protected $casts = [
        'return_date' => 'date',
        'returned_at' => 'datetime',
    ];

    public function items()
    {
        return $this->hasMany(SaleReturnItem::class);
    }
    public function payments()
    {
        return $this->hasMany(SaleReturnPayment::class);
    }

    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }
    public function exchangeSale()
    {
        return $this->belongsTo(Sale::class, 'exchange_sale_id');
    }
    public function customer()
    {
        return $this->belongsTo(User::class);
    }

    public function user()
    {
        return $this->belongsTo(\App\Models\StorePanel\User::class);
    }


    
}
