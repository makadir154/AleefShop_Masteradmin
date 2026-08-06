<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AffiliateTracking extends Model
{
    use HasFactory;

    protected $fillable = [
        'affiliate_link_id',
        'item_id',
        'user_id',
        'visited_at',
        'tracking_identifier',
        'ip_address',
        'user_agent',
        'referrer',
        'country_code',
        'device_type',
        'device_details',
        'converted',
        'converted_at'
    ];

    protected $casts = ['visited_at' => 'datetime', 'device_details' => 'array'];

    public function scopeFindByIdentifier($query, ?int $userId, ?string $trackingIdentifier)
    {
        $query->where(function ($q) use ($userId, $trackingIdentifier) {


            if ($userId) {
                return $q->where('user_id', $userId)
                    ->orWhere('tracking_identifier', $trackingIdentifier);
            } else {
                return $q->where('tracking_identifier', $trackingIdentifier);
            }
        });
    }

    public function orderDetails(): HasMany
    {
        return $this->hasMany(OrderDetail::class, 'affiliate_tracking_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function affiliateLink(): BelongsTo
    {
        return $this->belongsTo(AffiliateLink::class, 'affiliate_link_id');
    }
}