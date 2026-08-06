<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;

class AllCurrency extends Model
{
    protected $table = 'allcurrency';
    public $timestamps = false;

    protected $fillable = [
        'country_id',
        'name',
        'code',
        'precision',
        'symbol',
        'symbol_native',
        'symbol_first',
        'decimal_mark',
        'thousands_separator',
    ];

    protected $casts = [
        'country_id' => 'integer',
        'precision' => 'integer',
        'symbol_first' => 'boolean',
    ];
}
