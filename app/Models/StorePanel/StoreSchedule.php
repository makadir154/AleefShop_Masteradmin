<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;

class StoreSchedule extends StoreScopedModel
{
    protected $table = 'store_schedule';

    protected $fillable = [
        'store_id',
        'day',
        'opening_time',
        'closing_time',
    ];

    public function store()
    {
        return $this->belongsTo(Store::class);
    }
}