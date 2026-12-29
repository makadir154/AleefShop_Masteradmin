<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerKycProfile extends Model
{
    protected $table = 'customer_kyc_profiles';

    protected $fillable = [
        'user_id',
        'mobile_country_iso2',
        'current_country_id',
        'current_address',
        'home_country_id',
        'permanent_address',
        'status',
        'review_note',
        'submitted_at',
        'verified_at',
        'verified_by',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
        'verified_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function currentCountry(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'current_country_id');
    }

    public function homeCountry(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'home_country_id');
    }
}
