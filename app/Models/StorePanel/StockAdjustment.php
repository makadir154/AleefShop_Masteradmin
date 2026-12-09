<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;

class StockAdjustment extends StoreScopedModel
{
    protected $fillable = [
        'adjustment_no','adjustment_date','warehouse_id','type','note','user_id',
        'total_in_qty','total_out_qty','total_amount',
    ];

    protected $casts = [
        'adjustment_date' => 'date',
        'total_in_qty' => 'float',
        'total_out_qty' => 'float',
        'total_amount' => 'float',
    ];

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function items()
    {
        return $this->hasMany(StockAdjustmentItem::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
