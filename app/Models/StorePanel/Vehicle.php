<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Vehicle extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'type',
        'brand',
        'model',
        'color',
        'registration_no',
        'license_plate',
        'chassis_no',
        'engine_no',
        'fuel_type',
        'ownership_type',
        'capacity_kg',
        'max_orders',
        'purchase_date',
        'insurance_expire_date',
        'fitness_expire_date',
        'tax_token_expire_date',
        'image',
        'document_path',
        'note',
        'is_active',
    ];

    protected $casts = [
        'capacity_kg' => 'decimal:2',
        'max_orders' => 'integer',
        'purchase_date' => 'date',
        'insurance_expire_date' => 'date',
        'fitness_expire_date' => 'date',
        'tax_token_expire_date' => 'date',
        'is_active' => 'boolean',
    ];

    public function deliveryMen()
    {
        return $this->hasMany(DeliveryMan::class, 'vehicle_id');
    }

    public function getDisplayNameAttribute(): string
    {
        $parts = array_filter([
            $this->name,
            $this->registration_no,
            $this->license_plate,
        ]);

        return implode(' • ', $parts) ?: 'Vehicle #' . $this->id;
    }
}
