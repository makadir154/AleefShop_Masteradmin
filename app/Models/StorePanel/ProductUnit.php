<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;

class ProductUnit extends Model
{
    protected $table = 'units';

    protected $fillable = [
        'unit',
    ];
}