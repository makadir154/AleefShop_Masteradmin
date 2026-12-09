<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Branch extends StoreScopedModel
{
    use SoftDeletes;

    protected $table = 'branches';

    protected $fillable = [
        'store_id',
        'code',
        'name',
        'branch_type',
        'country_id',
        'state_id',
        'city_id',
        'zone_id',
        'country_code',
        'address',
        'phone',
        'email',
        'is_default',
        'is_active',
        'metadata',
    ];

    protected $casts = [
        'store_id' => 'integer',
        'country_id' => 'integer',
        'state_id' => 'integer',
        'city_id' => 'integer',
        'zone_id' => 'integer',
        'is_default' => 'boolean',
        'is_active' => 'boolean',
        'metadata' => 'array',
    ];

    public function store(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Store::class, 'store_id');
    }

    public function warehouses(): HasMany
    {
        return $this->hasMany(Warehouse::class, 'branch_id');
    }
}
