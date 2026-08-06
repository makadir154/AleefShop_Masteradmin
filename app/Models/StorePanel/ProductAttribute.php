<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;

class ProductAttribute extends Model
{
    protected $table = 'attributes';

    protected $fillable = [
        'name',
    ];
}