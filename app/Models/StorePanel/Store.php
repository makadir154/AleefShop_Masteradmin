<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;

class Store extends Model
{
    protected $table = 'stores';

    protected $fillable = [
        'name',
        'phone',
        'email',
        'logo',
        'latitude',
        'longitude',
        'address',
        'country_code',
        'currency_code',
        'store_category',
        'footer_text',
        'minimum_order',
        'comission',
        'schedule_order',
        'status',
        'vendor_id',
        'free_delivery',
        'rating',
        'cover_photo',
        'delivery',
        'take_away',
        'item_section',
        'tax',
        'zone_id',
        'reviews_section',
        'active',
        'off_day',
        'gst',
        'tin_trn_number',
        'self_delivery_system',
        'pos_system',
        'minimum_shipping_charge',
        'delivery_time',
        'veg',
        'non_veg',
        'order_count',
        'total_order',
        'module_id',
        'order_place_to_schedule_interval',
        'featured',
        'per_km_shipping_charge',
        'prescription_order',
        'slug',
        'maximum_shipping_charge',
        'cutlery',
        'meta_title',
        'meta_description',
        'meta_image',
        'announcement',
        'announcement_message',
        'store_business_model',
        'package_id',
        'coin',
        'refer_percent',
        'refer_by',
        'is_affiliate_enable',
        'store_subscription',
        'store_commision_rate',
        'commison_type',
        'refer_code',
    ];

    protected $casts = [
        'minimum_order' => 'decimal:2',
        'comission' => 'decimal:2',
        'minimum_shipping_charge' => 'decimal:2',
        'tax' => 'decimal:2',
        'coin' => 'decimal:3',

        'schedule_order' => 'boolean',
        'status' => 'boolean',
        'free_delivery' => 'boolean',
        'delivery' => 'boolean',
        'take_away' => 'boolean',
        'item_section' => 'boolean',
        'reviews_section' => 'boolean',
        'active' => 'boolean',
        'self_delivery_system' => 'boolean',
        'pos_system' => 'boolean',
        'veg' => 'boolean',
        'non_veg' => 'boolean',
        'featured' => 'boolean',
        'prescription_order' => 'boolean',
        'cutlery' => 'boolean',
        'announcement' => 'boolean',
        'is_affiliate_enable' => 'boolean',
    ];

    public function vendor()
    {
        return $this->belongsTo(Vendor::class, 'vendor_id');
    }

    public function module()
    {
        return $this->belongsTo(Module::class, 'module_id');
    }

    public function config()
    {
        return $this->hasOne(StoreConfig::class, 'store_id');
    }

    public function schedules()
    {
        return $this->hasMany(StoreSchedule::class, 'store_id');
    }

    public function getGstStatusAttribute()
    {
        $gst = json_decode($this->gst ?? '{}', true);

        return isset($gst['status']) && $gst['status'] == '1';
    }

    public function getGstCodeAttribute()
    {
        $gst = json_decode($this->gst ?? '{}', true);

        return $gst['code'] ?? null;
    }
}