<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;

class CourierShipment extends Model
{
    protected $guarded = [];

    protected $casts = [
        'booking_date' => 'date',
        'loaded_at' => 'datetime',
        'destination_received_at' => 'datetime',
        'delivered_at' => 'datetime',
    ];

    public function pickupBranch()
    {
        return $this->belongsTo(CourierBranch::class, 'pickup_branch_id');
    }

    public function destinationBranch()
    {
        return $this->belongsTo(CourierBranch::class, 'destination_branch_id');
    }

    public function service()
    {
        return $this->belongsTo(CourierService::class, 'courier_service_id');
    }

    public function trackingEvents()
    {
        return $this->hasMany(CourierTrackingEvent::class, 'courier_shipment_id');
    }

    public function cargoItems()
    {
        return $this->hasMany(CourierCargoItem::class, 'courier_shipment_id');
    }

    public function currentCargo()
    {
        return $this->belongsTo(CourierCargo::class, 'current_cargo_id');
    }
}
