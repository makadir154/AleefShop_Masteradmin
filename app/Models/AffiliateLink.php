<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AffiliateLink extends Model
{
    use HasFactory;


    protected $fillable = [
        'user_id',
        'item_id',
        'code',
        'original_url',
        'total_order',
        'total_point',
        'total_view',
        'commission_rate',
        'commission_type',
        'expired_at'
    ];

    protected $casts = ['expired_at' => 'datetime'];


    public function scopeActive($query)
    {
        return $query->where('status', 1)
            ->where(function ($query) {
                $query->whereNull('expired_at')
                    ->orWhere('expired_at', '>', now());
            });
    }

    public function item(): BelongsTo
    {

        return $this->belongsTo(Item::class);
    }

    public function trackings(): HasMany
    {
        return $this->hasMany(AffiliateTracking::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}