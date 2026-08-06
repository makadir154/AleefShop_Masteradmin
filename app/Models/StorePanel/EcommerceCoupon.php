<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;

class EcommerceCoupon extends Model
{
    protected $table = 'coupons';

    protected $fillable = [
        'title',
        'code',
        'start_date',
        'expire_date',
        'min_purchase',
        'max_discount',
        'discount',
        'discount_type',
        'coupon_type',
        'limit',
        'status',
        'data',
        'total_uses',
        'module_id',
        'created_by',
        'customer_id',
        'slug',
        'store_id',
    ];

    protected $casts = [
        'start_date' => 'date',
        'expire_date' => 'date',
        'min_purchase' => 'decimal:2',
        'max_discount' => 'decimal:2',
        'discount' => 'decimal:2',
        'total_uses' => 'integer',
        'limit' => 'integer',
        'status' => 'boolean',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function store()
    {
        return $this->belongsTo(Store::class, 'store_id');
    }

    public function module()
    {
        return $this->belongsTo(Module::class, 'module_id');
    }

    /*
    |--------------------------------------------------------------------------
    | Coupon Discount Calculation
    |--------------------------------------------------------------------------
    */

    public function calculateDiscount(float $subtotal): float
    {
        if (! $this->status) {
            return 0;
        }

        if ($subtotal < (float) $this->min_purchase) {
            return 0;
        }

        if ($this->limit && (int) $this->total_uses >= (int) $this->limit) {
            return 0;
        }

        if ($this->start_date && now()->toDateString() < $this->start_date->toDateString()) {
            return 0;
        }

        if ($this->expire_date && now()->toDateString() > $this->expire_date->toDateString()) {
            return 0;
        }

        $type = strtolower((string) $this->discount_type);

        if (in_array($type, ['percent', 'percentage'], true)) {
            $discount = $subtotal * ((float) $this->discount / 100);
        } else {
            $discount = (float) $this->discount;
        }

        if ((float) $this->max_discount > 0) {
            $discount = min($discount, (float) $this->max_discount);
        }

        return round(min($discount, $subtotal), 2);
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeActive($query)
    {
        return $query->where('status', 1);
    }

    public function scopeForStore($query, $storeId)
    {
        return $query->where(function ($q) use ($storeId) {
            $q->whereNull('store_id')
                ->orWhere('store_id', $storeId);
        });
    }

    public function scopeForModule($query, $moduleId)
    {
        return $query->where('module_id', $moduleId);
    }

    public function scopeValidToday($query)
    {
        return $query
            ->where(function ($q) {
                $q->whereNull('start_date')
                    ->orWhereDate('start_date', '<=', now()->toDateString());
            })
            ->where(function ($q) {
                $q->whereNull('expire_date')
                    ->orWhereDate('expire_date', '>=', now()->toDateString());
            });
    }

    /*
    |--------------------------------------------------------------------------
    | Backward Compatibility Accessors
    | Old code: name, type, value, starts_at, expires_at, is_active
    |--------------------------------------------------------------------------
    */

    public function getNameAttribute()
    {
        return $this->title;
    }

    public function setNameAttribute($value): void
    {
        $this->attributes['title'] = $value;
    }

    public function getTypeAttribute()
    {
        return in_array($this->discount_type, ['percent', 'percentage'], true)
            ? 'percent'
            : 'flat';
    }

    public function setTypeAttribute($value): void
    {
        $this->attributes['discount_type'] = $value === 'percent' ? 'percent' : 'flat';
    }

    public function getValueAttribute()
    {
        return $this->discount;
    }

    public function setValueAttribute($value): void
    {
        $this->attributes['discount'] = $value;
    }

    public function getMinimumOrderAmountAttribute()
    {
        return $this->min_purchase;
    }

    public function setMinimumOrderAmountAttribute($value): void
    {
        $this->attributes['min_purchase'] = $value;
    }

    public function getMaximumDiscountAttribute()
    {
        return $this->max_discount;
    }

    public function setMaximumDiscountAttribute($value): void
    {
        $this->attributes['max_discount'] = $value;
    }

    public function getUsageLimitAttribute()
    {
        return $this->limit;
    }

    public function setUsageLimitAttribute($value): void
    {
        $this->attributes['limit'] = $value;
    }

    public function getUsedCountAttribute()
    {
        return $this->total_uses;
    }

    public function setUsedCountAttribute($value): void
    {
        $this->attributes['total_uses'] = $value;
    }

    public function getStartsAtAttribute()
    {
        return $this->start_date;
    }

    public function setStartsAtAttribute($value): void
    {
        $this->attributes['start_date'] = $value;
    }

    public function getExpiresAtAttribute()
    {
        return $this->expire_date;
    }

    public function setExpiresAtAttribute($value): void
    {
        $this->attributes['expire_date'] = $value;
    }

    public function getIsActiveAttribute()
    {
        return (bool) $this->status;
    }

    public function setIsActiveAttribute($value): void
    {
        $this->attributes['status'] = (bool) $value;
    }
}