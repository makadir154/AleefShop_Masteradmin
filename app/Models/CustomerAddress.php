<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerAddress extends Model
{
    protected $fillable = [
        'user_id',
        'contact_person_name',
        'contact_person_number',
        'address_type',
        'address',
        'floor',
        'road',
        'house',
        'longitude',
        'latitude',
        'zone_id',
        'country_code'
    ];

    protected $casts = [
        'user_id' => 'integer',
        'zone_id' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    /**
     * Get the country for this address
     */
    public function country()
    {
        return $this->belongsTo(Country::class, 'country_code', 'iso2');
    }

    /**
     * Get the user that owns the address
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
