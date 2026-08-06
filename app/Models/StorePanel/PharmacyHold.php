<?php
// app/Models/PharmacyHold.php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;

class PharmacyHold extends StoreScopedModel
{
    protected $fillable = [
        'hold_no',
        'customer_id',
        'held_by',
        'cart',
        'grand_total',
        'note',
        'status',
    ];

    protected $casts = [
        'cart' => 'array',
        'grand_total' => 'decimal:2',
    ];

    public function customer()
    {
        return $this->belongsTo(User::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'held_by');
    }
}
