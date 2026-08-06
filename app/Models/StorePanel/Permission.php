<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;

class Permission extends Model
{
    protected $guarded = ['id'];

    public function users()
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'permission_role')->withTimestamps();
    }

    public function vendors()
    {
        return $this->belongsToMany(Vendor::class, 'permission_vendor')->withTimestamps();
    }

    public function vendorUsers()
    {
        return $this->belongsToMany(VendorUser::class, 'permission_vendor_user')->withTimestamps();
    }
}
