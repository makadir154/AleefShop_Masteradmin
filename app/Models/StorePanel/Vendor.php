<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Vendor extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'vendors';

    protected $fillable = [
        'f_name',
        'l_name',
        'phone',
        'email',
        'password',
        'bank_name',
        'branch',
        'holder_name',
        'account_no',
        'image',
        'status',
        'firebase_token',
        'auth_token',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'auth_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'status' => 'boolean',
        ];
    }

    public function store()
    {
        return $this->hasOne(Store::class, 'vendor_id');
    }

    public function stores()
    {
        return $this->hasMany(Store::class, 'vendor_id');
    }

    public function permissions()
    {
        return $this->belongsToMany(
            Permission::class,
            'permission_vendor',
            'vendor_id',
            'permission_id'
        )->withTimestamps();
    }

    public function vendorUsers()
    {
        return $this->hasMany(VendorUser::class);
    }

    public function hasPerm(string $key): bool
    {
        return $this->permissions->contains('key', $key);
    }

    public function hasAnyPerm(array $keys): bool
    {
        return $this->permissions->whereIn('key', array_values($keys))->isNotEmpty();
    }


    public function getNameAttribute()
    {
        return trim($this->f_name . ' ' . $this->l_name);
    }
}