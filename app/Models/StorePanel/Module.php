<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;

class Module extends Model
{
    protected $table = 'modules';

    protected $fillable = [
        'module_name',
        'module_type',
        'thumbnail',
        'status',
        'stores_count',
        'icon',
        'theme_id',
        'description',
        'all_zone_service',
    ];

    protected $casts = [
        'status' => 'boolean',
        'all_zone_service' => 'boolean',
        'stores_count' => 'integer',
        'theme_id' => 'integer',
    ];

    public function stores()
    {
        return $this->hasMany(Store::class, 'module_id');
    }
}