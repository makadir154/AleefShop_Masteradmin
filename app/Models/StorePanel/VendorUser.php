<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class VendorUser extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'vendor_id',
        'store_id',
        'name',
        'phone',
        'email',
        'password',
        'role_id',
        'designation',
        'image',
        'status',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'status' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }

    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'role_vendor_user')->withTimestamps();
    }

    public function directPermissions()
    {
        return $this->belongsToMany(Permission::class, 'permission_vendor_user')->withTimestamps();
    }

    public function hasPerm(string $key): bool
    {
        $this->loadMissing(['directPermissions', 'role.permissions', 'roles.permissions']);

        if ($this->directPermissions->contains('key', $key)) {
            return true;
        }

        if ($this->role && $this->role->permissions->contains('key', $key)) {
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
}
