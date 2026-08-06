<?php

namespace App\Models\StorePanel;


class AddOn extends StoreScopedModel
{
    protected $table = 'add_ons';

    protected $fillable = [
        'name',
        'price',
        'store_id',
        'status',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'status' => 'boolean',
    ];
}