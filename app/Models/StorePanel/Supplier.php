<?php

namespace App\Models\StorePanel;

class Supplier extends StoreScopedModel
{
    protected $fillable = [
        'store_id',
        'created_by',
        'name',
        'code',
        'phone',
        'email',
        'address',
        'opening_balance',
        'is_active',
    ];

    protected $casts = [
        'opening_balance' => 'decimal:2',
        'is_active' => 'boolean',
    ];
}