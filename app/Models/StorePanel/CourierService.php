<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CourierService extends StoreScopedModel
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'base_charge',
        'per_kg_charge',
        'cod_percent',
        'point_per_currency',
        'estimated_days',
        'is_active',
    ];

    protected $casts = [
        'base_charge' => 'decimal:2',
        'per_kg_charge' => 'decimal:2',
        'cod_percent' => 'decimal:2',
        'point_per_currency' => 'decimal:3',
        'is_active' => 'boolean',
    ];

    public function shipments()
    {
        return $this->hasMany(CourierShipment::class, 'courier_service_id');
    }
}
