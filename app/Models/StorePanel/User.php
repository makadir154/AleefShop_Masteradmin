<?php

namespace App\Models\StorePanel;

use App\StorePanel\Services\LoyaltyPointService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Validation\Rule;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'code',
        'f_name',
        'l_name',
        'phone',
        'email',
        'image',
        'is_phone_verified',
        'email_verified_at',
        'is_email_verified',
        'password',
        'store_id',
        'address',
        'area',
        'type',
        'is_default',
        'opening_balance',
        'status',
        'order_count',
        'zone_id',
        'wallet_balance',
        'loyalty_point',
        'ref_code',
        'ref_by',
        'current_language_key',
        'module_ids',
        'interest',
        'cm_firebase_token',
        'login_medium',
        'social_id',
        'temp_token',
        'is_from_pos',
        'pro_activated_at',
        'pro_account_coin',
        'affiliate_requested_at',
        'affiliate_request_approved_at',
        'address_type',
        'contact_person_name',
        'contact_person_number',
        'city',
        'country_code',
        'latitude',
        'longitude',
        'floor',
        'road',
        'house',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'auth_token',
        'temp_token',
        'cm_firebase_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_phone_verified' => 'boolean',
            'is_email_verified' => 'boolean',
            'is_default' => 'boolean',
            'status' => 'boolean',
            'is_from_pos' => 'boolean',
            'opening_balance' => 'decimal:2',
            'wallet_balance' => 'decimal:3',
            'loyalty_point' => 'decimal:3',
            'pro_activated_at' => 'datetime',
            'affiliate_requested_at' => 'datetime',
            'affiliate_request_approved_at' => 'datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Permission Relationships
    |--------------------------------------------------------------------------
    */

    public function permissions()
    {
        return $this->belongsToMany(Permission::class)->withTimestamps();
    }

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'role_user')->withTimestamps();
    }

    public function hasPerm(string $key): bool
    {
        $this->loadMissing(['permissions', 'roles.permissions']);

        if ($this->permissions->contains('key', $key)) {
            return true;
        }

        return $this->roles->contains(function ($role) use ($key) {
            return $role->permissions->contains('key', $key);
        });
    }

    public function hasAnyPerm(array $keys): bool
    {
        foreach ($keys as $key) {
            if ($this->hasPerm((string) $key)) {
                return true;
            }
        }

        return false;
    }

    /*
    |--------------------------------------------------------------------------
    | Customer Query Scopes
    |--------------------------------------------------------------------------
    | Historical AleefMart customers may have a NULL store_id. They remain
    | available as shared legacy customers, while customers explicitly owned by
    | another store are never exposed to the current StorePanel tenant.
    |--------------------------------------------------------------------------
    */

    public function scopeForStore($query, ?int $storeId = null)
    {
        if (! $storeId) {
            return $query->whereNull($this->qualifyColumn('store_id'));
        }

        return $query->where(function ($scope) use ($storeId) {
            $scope->where($this->qualifyColumn('store_id'), $storeId)
                ->orWhereNull($this->qualifyColumn('store_id'));
        });
    }

    public function scopeForCurrentStore($query)
    {
        return $query->forStore(\App\StorePanel\Helpers\storeConfigHelper::storeId());
    }

    public static function existsRuleForCurrentStore(string $column = 'id')
    {
        $storeId = \App\StorePanel\Helpers\storeConfigHelper::storeId();

        return Rule::exists((new static())->getTable(), $column)
            ->where(function ($query) use ($storeId) {
                $query->where('store_id', $storeId)->orWhereNull('store_id');
            });
    }

    /*
    |--------------------------------------------------------------------------
    | Store / Zone
    |--------------------------------------------------------------------------
    */

    public function store()
    {
        return $this->belongsTo(Store::class, 'store_id');
    }

    /*
    |--------------------------------------------------------------------------
    | POS / Sales Customer Relations
    |--------------------------------------------------------------------------
    | sales.customer_id should reference users.id
    |--------------------------------------------------------------------------
    */

    public function sales()
    {
        return $this->hasMany(Sale::class, 'customer_id');
    }

    public function posSales()
    {
        return $this->hasMany(Sale::class, 'customer_id');
    }

    public function createdSales()
    {
        return $this->hasMany(Sale::class, 'user_id');
    }

    /*
    |--------------------------------------------------------------------------
    | E-commerce Customer Relations
    |--------------------------------------------------------------------------
    | ecommerce_orders.customer_id should reference users.id
    |--------------------------------------------------------------------------
    */

    public function ecommerceOrders()
    {
        return $this->hasMany(EcommerceOrder::class, 'customer_id');
    }

    /*
    |--------------------------------------------------------------------------
    | Restaurant Customer Relations
    |--------------------------------------------------------------------------
    | restaurant_orders.customer_id should reference users.id
    |--------------------------------------------------------------------------
    */

    public function restaurantOrders()
    {
        return $this->hasMany(RestaurantOrder::class, 'customer_id');
    }

    /*
    |--------------------------------------------------------------------------
    | Courier Sender Relations
    |--------------------------------------------------------------------------
    | courier_shipments.sender_user_id references users.id
    | Receiver is manual: receiver_name, receiver_phone, receiver_address
    |--------------------------------------------------------------------------
    */

    public function courierShipments()
    {
        return $this->hasMany(CourierShipment::class, 'sender_user_id');
    }

    public function courierShipmentsAsSender()
    {
        return $this->hasMany(CourierShipment::class, 'sender_user_id');
    }

    /*
    |--------------------------------------------------------------------------
    | Loyalty / Point Wallet
    |--------------------------------------------------------------------------
    */

    public function loyaltyPointTransactions()
    {
        return $this->hasMany(LoyaltyPointTransaction::class, 'user_id');
    }

    public function pointTransactions()
    {
        return $this->hasMany(LoyaltyPointTransaction::class, 'user_id');
    }

    public function getPointBalanceAttribute(): float
    {
        if ($this->relationLoaded('loyaltyPointTransactions')) {
            return (float) $this->loyaltyPointTransactions->sum('credit')
                - (float) $this->loyaltyPointTransactions->sum('debit');
        }

        return (float) LoyaltyPointTransaction::where('user_id', $this->id)
            ->selectRaw('COALESCE(SUM(credit),0) - COALESCE(SUM(debit),0) as balance')
            ->value('balance');
    }

    public function getPointValueAttribute(): float
    {
        return LoyaltyPointService::pointsToMoney((float) $this->point_balance);
    }

    /*
    |--------------------------------------------------------------------------
    | Helper Accessors
    |--------------------------------------------------------------------------
    */

    public function getFullNameAttribute(): string
    {
        return trim($this->name ?: trim(($this->f_name ?? '') . ' ' . ($this->l_name ?? '')));
    }

    public function getDisplayNameAttribute(): string
    {
        return $this->full_name ?: ('User #' . $this->id);
    }

    public function getFullAddressAttribute(): string
    {
        return collect([
            $this->address,
            $this->house,
            $this->road,
            $this->floor,
            $this->area,
            $this->city,
        ])->filter()->join(', ');
    }
}
