<?php

namespace App\Models\StorePanel;

class EcommerceOrderStatusHistory extends StoreScopedModel
{
    protected $table = 'ecommerce_order_status_histories';
    protected $guarded = ['id'];
    protected $casts = ['metadata' => 'array'];

    public function order()
    {
        return $this->belongsTo(EcommerceOrder::class, 'order_id');
    }
}
