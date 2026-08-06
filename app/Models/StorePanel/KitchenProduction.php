<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KitchenProduction extends Model
{
    use HasFactory;

    protected $fillable = [
        'production_date',
        'amount',
        'status',
        'notes',
    ];

    protected $casts = [
        'production_date' => 'date',
        'amount' => 'decimal:2',
    ];
}
