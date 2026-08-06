<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Country extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'iso2',
        'iso3',
        'phone_code',
        'region',
        'subregion',
        'status',
        'currency_code',
        'currency_symbol',
        'flag_url',
        'is_active',
        'is_default'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_default' => 'boolean',
        'status' => 'boolean'
    ];

    /**
     * Scope to get only active countries
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to get default country
     */
    public function scopeDefault($query)
    {
        return $query->where('is_default', true);
    }

    /**
     * Get the default country
     */
    public static function getDefault()
    {
        return static::default()->first();
    }

    /**
     * Get active countries
     */
    public static function getActive()
    {
        return static::where('is_active', true)
                    ->whereNotNull('currency_code')
                    ->whereNotNull('currency_symbol')
                    ->whereNotNull('flag_url')
                    ->orderBy('name')
                    ->get();
    }

    /**
     * Get currency for this country
     */
    public function currency()
    {
        return $this->belongsTo(Currency::class, 'currency_code', 'currency_code');
    }
}
