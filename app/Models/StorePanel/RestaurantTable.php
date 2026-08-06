<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;

class RestaurantTable extends StoreScopedModel
{
    protected $fillable = ['name','floor','seats','status','running_amount','note','sort_order'];

    protected $casts = [
        'seats' => 'integer',
        'running_amount' => 'decimal:2',
        'sort_order' => 'integer',
    ];

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'available' => 'Available',
            'occupied'  => 'Occupied',
            'reserved'  => 'Reserved',
            'cleaning'  => 'Cleaning',
            'inactive'  => 'Inactive',
            default     => ucfirst((string) $this->status),
        };
    }
}
