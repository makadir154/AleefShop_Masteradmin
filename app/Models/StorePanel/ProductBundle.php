<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductBundle extends Model
{
    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'bundle_code',
        'barcode',
        'actual_sell_price',
        'sale_price',
        'buy_price',
        'discount_amount',
        'discount_percent',
        'total_coin',
        'status',
        'starts_at',
        'ends_at',
        'image_path',
        'description',
    ];

    protected $casts = [
        'category_id' => 'integer',
        'actual_sell_price' => 'decimal:2',
        'sale_price' => 'decimal:2',
        'buy_price' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'discount_percent' => 'decimal:2',
        'total_coin' => 'integer',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    protected $appends = [
        'profit',
        'profit_percent',
        'available_stock',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ProductBundleItem::class)->orderBy('sort_order')->orderBy('id');
    }

    public function getProfitAttribute(): float
    {
        return round((float) $this->sale_price - (float) $this->buy_price, 2);
    }

    public function getProfitPercentAttribute(): float
    {
        $sale = (float) $this->sale_price;

        if ($sale <= 0) {
            return 0;
        }

        return round(($this->profit / $sale) * 100, 2);
    }

    public function getAvailableStockAttribute(): int
    {
        $items = $this->relationLoaded('items') ? $this->items : $this->items()->with('product')->get();

        if ($items->isEmpty()) {
            return 0;
        }

        $possible = [];

        foreach ($items as $item) {
            $qty = (float) $item->qty;

            if ($qty <= 0 || ! $item->product) {
                return 0;
            }

            $stock = (float) ($item->product->current_stock ?? $item->product->stock ?? 0);
            $possible[] = (int) floor($stock / $qty);
        }

        return max(0, min($possible));
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active')
            ->where(function ($q) {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', now());
            });
    }

    public function recalculateTotals(): void
    {
        $this->loadMissing('items');

        $actual = (float) $this->items->sum('line_sell_total');
        $cost = (float) $this->items->sum('line_buy_total');
        $coin = (int) $this->items->sum('coin');
        $sale = (float) $this->sale_price;

        if ($sale <= 0) {
            $sale = $actual;
        }

        $discountAmount = max(0, $actual - $sale);
        $discountPercent = $actual > 0 ? round(($discountAmount / $actual) * 100, 2) : 0;

        $this->forceFill([
            'actual_sell_price' => round($actual, 2),
            'sale_price' => round($sale, 2),
            'buy_price' => round($cost, 2),
            'discount_amount' => round($discountAmount, 2),
            'discount_percent' => $discountPercent,
            'total_coin' => $coin,
        ])->save();
    }
}
