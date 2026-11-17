<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends StoreScopedModel
{
    protected $table = 'items';

    protected $fillable = [
        // Main item fields
        'name',
        'description',
        'image',
        'images',
        'video',
        'slug',

        // Relations
        'category_id',
        'category_ids',
        'store_id',
        'module_id',
        'unit_id',
        'medicin_form_id',
        'generic_id',

        // Item JSON/string fields
        'variations',
        'add_ons',
        'attributes',
        'choice_options',
        'food_variations',

        // Pricing
        'price',
        'currency_code',
        'buy_price',
        'cost_price',
        'retail_price',
        'b2b_price',
        // Tax / discount
        'tax',
        'tax_type',
        'discount',
        'discount_type',
        'is_taxable',

        // POS identity fields
        'product_code',
        'sku',
        'barcode',

        // Stock
        'stock',
        'min_stock',
        'track_stock',
        'restaurant_direct_menu',
        'maximum_cart_quantity',

        // Batch / expiry
        'batch_no',
        'manufactured_at',
        'expiry_date',

        // Availability
        'available_time_starts',
        'available_time_ends',

        // Flags
        'veg',
        'recommended',
        'organic',
        'is_approved',
        'is_halal',

        // Rating / order
        'order_count',
        'avg_rating',
        'rating_count',
        'rating',

        // Coin / affiliate
        'coin',
        'point',
        'is_affiliate',
        'affiliate_commission_rate',
        'affiliate_expires_at',
        'affiliate_type',
        'affiliate_commission',
        'affiliate_commission_type',
        // Status
        'status',
    ];

    protected $casts = [
        // Decimal
        'price' => 'decimal:2',
        'buy_price' => 'decimal:2',
        'cost_price' => 'decimal:2',
        'retail_price' => 'decimal:2',
        'b2b_price' => 'decimal:2',
        'tax' => 'decimal:2',
        'discount' => 'decimal:2',
        'min_stock' => 'decimal:3',
        'affiliate_commission_rate' => 'decimal:2',
        'affiliate_commission' => 'decimal:2',
        // Integer
        'store_id' => 'integer',
        'module_id' => 'integer',
        'category_id' => 'integer',
        'unit_id' => 'integer',
        'medicin_form_id' => 'integer',
        'generic_id' => 'integer',
        'stock' => 'decimal:6',
        'maximum_cart_quantity' => 'integer',
        'order_count' => 'integer',
        'rating_count' => 'integer',
        'coin' => 'integer',
        'point' => 'decimal:3',
        // Boolean
        'status' => 'boolean',
        'track_stock' => 'boolean',
        'restaurant_direct_menu' => 'boolean',
        'is_taxable' => 'boolean',
        'veg' => 'boolean',
        'recommended' => 'boolean',
        'organic' => 'boolean',
        'is_approved' => 'boolean',
        'is_halal' => 'boolean',
        'is_affiliate' => 'boolean',
        // Dates
        'manufactured_at' => 'date',
        'expiry_date' => 'date',
        'affiliate_expires_at' => 'date',

        // JSON / array fields
        'category_ids' => 'array',
        'variations' => 'array',
        'add_ons' => 'array',
        'attributes' => 'array',
        'choice_options' => 'array',
        'food_variations' => 'array',
        'images' => 'array',
    ];

    protected $appends = [
        'current_stock',
        'effective_price',
        'is_low_stock',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(ProductUnit::class, 'unit_id');
    }

    public function productUnit(): BelongsTo
    {
        return $this->belongsTo(ProductUnit::class, 'unit_id');
    }

    public function medicinForm(): BelongsTo
    {
        return $this->belongsTo(MedicinForm::class, 'medicin_form_id');
    }

    public function generic(): BelongsTo
    {
        return $this->belongsTo(Generic::class, 'generic_id');
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class, 'store_id');
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class, 'module_id');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class, 'product_id');
    }


    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class, 'product_id');
    }

    public function warehouseStocks(): HasMany
    {
        return $this->hasMany(WarehouseStock::class, 'product_id');
    }

    public function priceTiers(): HasMany
    {
        return $this->hasMany(ProductPriceTier::class, 'product_id');
    }

    public function batches(): HasMany
    {
        return $this->hasMany(ProductBatch::class, 'product_id');
    }

    /*
    |--------------------------------------------------------------------------
    | Compatibility Accessors / Mutators
    |--------------------------------------------------------------------------
    */

    // New AleefMart pricing: retail_price mirrors items.price for old POS compatibility.
    public function getRetailPriceAttribute($value)
    {
        return $value !== null ? $value : $this->price;
    }

    public function setRetailPriceAttribute($value): void
    {
        $this->attributes['retail_price'] = $value;
        $this->attributes['price'] = $value;
    }

    // Old POS code: sell_price -> items.price
    public function getSellPriceAttribute()
    {
        return $this->price;
    }

    public function setSellPriceAttribute($value): void
    {
        $this->attributes['price'] = $value;
        $this->attributes['retail_price'] = $value;
    }

    // Old POS code: image_path -> items.image
    public function getImagePathAttribute()
    {
        return $this->image;
    }

    public function setImagePathAttribute($value): void
    {
        $this->attributes['image'] = $value;
    }

    // Old POS code: vat_percent -> items.tax
    public function getVatPercentAttribute()
    {
        return $this->tax;
    }

    public function setVatPercentAttribute($value): void
    {
        $this->attributes['tax'] = $value;
    }

    // Old POS code: product_unit_id -> items.unit_id
    public function getProductUnitIdAttribute()
    {
        return $this->unit_id;
    }

    public function setProductUnitIdAttribute($value): void
    {
        $this->attributes['unit_id'] = $value;
    }

    // Convert old status values into items.status tinyint
    public function setStatusAttribute($value): void
    {
        $this->attributes['status'] = in_array($value, ['active', '1', 1, true], true) ? 1 : 0;
    }

    public function getStatusTextAttribute(): string
    {
        return $this->status ? 'active' : 'inactive';
    }

    /*
    |--------------------------------------------------------------------------
    | Accessors
    |--------------------------------------------------------------------------
    */

    public function getCurrentStockAttribute(): float
    {
        // items.stock is the aggregate on-hand mirror used by both storefront and ERP.
        // Warehouse stock/movements are the detailed ledger and must not be added again.
        return (float) ($this->stock ?? 0);
    }

    public function getEffectivePriceAttribute(): float
    {
        return (float) ($this->retail_price ?: $this->price);
    }

    public function priceFor(float $qty = 1, string $priceType = 'retail', ?string $variationType = null, ?int $warehouseId = null): float
    {
        $priceType = $priceType === 'b2b' ? 'b2b' : 'retail';

        return (float) match ($priceType) {
            'b2b' => $this->b2b_price ?: $this->effective_price,
            default => $this->effective_price,
        };
    }

    public function getIsLowStockAttribute(): bool
    {
        if (! $this->track_stock) {
            return false;
        }

        return $this->current_stock <= (float) $this->min_stock;
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeActive($query)
    {
        return $query->where('status', 1)
            ->where('is_approved', 1);
    }

    public function scopeInactive($query)
    {
        return $query->where('status', 0);
    }

    public function scopeDraft($query)
    {
        return $query->where('status', 0);
    }

    public function scopeByStore($query, $storeId)
    {
        return $query->where('store_id', $storeId);
    }

    public function scopeByModule($query, $moduleId)
    {
        return $query->where('module_id', $moduleId);
    }

    public function scopeByCurrency($query, string $currencyCode)
    {
        return $query->where('currency_code', strtoupper($currencyCode));
    }

    public function scopeRecommended($query)
    {
        return $query->where('recommended', 1);
    }

    public function scopeOrganic($query)
    {
        return $query->where('organic', 1);
    }

    public function scopeAffiliate($query)
    {
        return $query->where('is_affiliate', 1);
    }

    public function scopeLowStock($query)
    {
        return $query->where('track_stock', 1)
            ->whereColumn('stock', '<=', 'min_stock');
    }
}