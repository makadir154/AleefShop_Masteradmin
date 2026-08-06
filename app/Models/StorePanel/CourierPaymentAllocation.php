<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CourierPaymentAllocation extends Model
{
    use HasFactory;

    protected $fillable = [
        'courier_payment_id',
        'sender_id',
        'courier_shipment_id',
        'amount',
        'discount',
        'alloc_date',
        'note',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'discount' => 'decimal:2',
        'alloc_date' => 'date',
    ];

    public function payment()
    {
        return $this->belongsTo(CourierPayment::class, 'courier_payment_id');
    }

    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function shipment()
    {
        return $this->belongsTo(CourierShipment::class, 'courier_shipment_id');
    }
}
