<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;

class CourierInquiry extends Model
{
    protected $guarded = [];

    public function shipment()
    {
        return $this->belongsTo(CourierShipment::class, 'courier_shipment_id');
    }
}
