<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CourierTrackingEvent extends Model
{
    use HasFactory;

    protected $fillable = [
        'courier_shipment_id',
        'status',
        'location',
        'note',
        'event_time',
    ];

    protected $casts = [
        'event_time' => 'datetime',
    ];

    public function shipment()
    {
        return $this->belongsTo(CourierShipment::class, 'courier_shipment_id');
    }
}
