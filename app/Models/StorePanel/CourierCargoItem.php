<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;

class CourierCargoItem extends Model
{
    protected $guarded = [];

    protected $casts = [
        'loaded_at' => 'datetime',
        'received_at' => 'datetime',
    ];

    public function cargo()
    {
        return $this->belongsTo(CourierCargo::class, 'courier_cargo_id');
    }

    public function shipment()
    {
        return $this->belongsTo(CourierShipment::class, 'courier_shipment_id');
    }
}
