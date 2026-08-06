<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Factories\HasFactory;

class DeliveryMan extends StoreScopedModel
{
    use HasFactory;

    protected $table = 'delivery_men';

    protected $fillable = [
        'f_name', 'l_name', 'phone', 'email', 'identity_number', 'identity_type',
        'identity_image', 'image', 'password', 'auth_token', 'fcm_token', 'zone_id',
        'status', 'active', 'earning', 'current_orders', 'type', 'store_id',
        'application_status', 'order_count', 'assigned_order_count', 'vehicle_id',
    ];

    protected $hidden = ['password', 'auth_token', 'fcm_token'];

    protected $casts = [
        'status' => 'boolean',
        'active' => 'boolean',
        'earning' => 'boolean',
        'current_orders' => 'integer',
        'order_count' => 'integer',
        'assigned_order_count' => 'integer',
        'zone_id' => 'integer',
        'store_id' => 'integer',
        'vehicle_id' => 'integer',
    ];

    public function getFullNameAttribute(): string
    {
        return trim(($this->f_name ?? '') . ' ' . ($this->l_name ?? '')) ?: 'Delivery Man #' . $this->id;
    }

    public function getImageUrlAttribute(): string
    {
        if (!$this->image || $this->image === 'def.png') {
            return asset('assets/admin/img/160x160/img1.jpg');
        }

        if (str_starts_with($this->image, 'http://') || str_starts_with($this->image, 'https://')) {
            return $this->image;
        }

        return asset('storage/delivery-men/' . $this->image);
    }
}
