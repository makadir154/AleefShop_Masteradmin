<?php

namespace App\Models\StorePanel;

use App\Models\Store;
use App\Models\SubscriptionPackage;
use Illuminate\Database\Eloquent\Model;

class SubscriptionChangeRequest extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'reviewed_at' => 'datetime',
    ];

    public function store()
    {
        return $this->belongsTo(Store::class, 'store_id');
    }

    public function currentPackage()
    {
        return $this->belongsTo(SubscriptionPackage::class, 'current_package_id')->withoutGlobalScopes();
    }

    public function requestedPackage()
    {
        return $this->belongsTo(SubscriptionPackage::class, 'requested_package_id')->withoutGlobalScopes();
    }
}
