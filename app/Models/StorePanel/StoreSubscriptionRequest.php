<?php

namespace App\Models\StorePanel;

use App\Models\SubscriptionPackage;

class StoreSubscriptionRequest extends StoreScopedModel
{
    protected $table = 'store_subscription_requests';
    protected $guarded = ['id'];

    protected $casts = [
        'processed_at' => 'datetime',
    ];

    public function package()
    {
        return $this->belongsTo(SubscriptionPackage::class, 'package_id');
    }
}
