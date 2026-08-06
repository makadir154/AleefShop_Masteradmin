<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductVariant extends Model
{
    protected $fillable = [
        'product_id',
        'name',
        'sku',
        'barcode',
        'sell_price',
        'buy_price',
        'stock',
        'b2b_price',
        'pro_user_price',
        'reseller_price',
        'noyyamulyo_price',
        'buyer_earning_point',
        'display_point',
        'pro_upgrade_point',
        'affiliate_commission',
        'affiliate_commission_type',
        'coupon_allowed',
        'boosting_points',
        'reorder_point',
    ];

    protected $casts = [
        'sell_price' => 'decimal:2',
        'buy_price' => 'decimal:2',
        'stock' => 'decimal:3',
        'b2b_price' => 'decimal:2',
        'pro_user_price' => 'decimal:2',
        'reseller_price' => 'decimal:2',
        'noyyamulyo_price' => 'decimal:2',
        'buyer_earning_point' => 'integer',
        'display_point' => 'integer',
        'pro_upgrade_point' => 'integer',
        'affiliate_commission' => 'decimal:2',
        'coupon_allowed' => 'boolean',
        'boosting_points' => 'integer',
        'reorder_point' => 'decimal:6',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function priceTiers(): HasMany
    {
        return $this->hasMany(ProductPriceTier::class, 'product_variant_id');
    }
}
