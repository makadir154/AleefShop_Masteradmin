<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CourierBranch extends StoreScopedModel
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'phone',
        'address',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function pickupShipments()
    {
        return $this->hasMany(CourierShipment::class, 'pickup_branch_id');
    }

    public function destinationShipments()
    {
        return $this->hasMany(CourierShipment::class, 'destination_branch_id');
    }
}
