<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Warehouse extends StoreScopedModel
{
    protected $fillable = [
        'store_id',
        'vendor_id',
        'branch_id',
        'name',
        'code',
        'type',
        'country',
        'country_code',
        'currency',
        'currency_code',
        'address',
        'contact_person',
        'phone',
        'email',
        'is_default',
        'is_active',
        'notes',
    ];

    protected $casts = [
        'store_id' => 'integer',
        'vendor_id' => 'integer',
        'branch_id' => 'integer',
        'is_default' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class, 'store_id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendor_id');
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(WarehouseStock::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function batches(): HasMany
    {
        return $this->hasMany(ProductBatch::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOfType($query, string $type)
    {
        return $query->where('type', $type);
    }
}
