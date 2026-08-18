<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CourierPayment extends StoreScopedModel
{
    use HasFactory;

    protected $fillable = [
        'payment_no',
        'sender_id',
        'courier_shipment_id',
        'apply_mode',
        'payment_date',
        'amount',
        'discount',
        'payment_method',
        'account_id',
        'reference',
        'notes',
    ];

    protected $casts = [
        'payment_date' => 'date',
        'amount' => 'decimal:2',
        'discount' => 'decimal:2',
    ];

    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function shipment()
    {
        return $this->belongsTo(CourierShipment::class, 'courier_shipment_id');
    }

    public function account()
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    public function allocations()
    {
        return $this->hasMany(CourierPaymentAllocation::class, 'courier_payment_id');
    }
}
