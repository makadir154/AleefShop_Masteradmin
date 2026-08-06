<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;

class RestaurantSetting extends Model
{
    protected $fillable = [
        'name','address','mobile','email','logo_path'
    ];
}
