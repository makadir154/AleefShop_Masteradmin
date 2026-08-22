<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Brand extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'image',
        'status',
    ];

    protected $casts = [
        'status' => 'boolean',
    ];

    /**
     * Product IDs are linked through ecommerce_item_details.brand_id. The items
     * table intentionally has no brand_id column.
     */
    public function productIds()
    {
        return DB::table('ecommerce_item_details')
            ->where('brand_id', $this->id)
            ->pluck('item_id');
    }
}