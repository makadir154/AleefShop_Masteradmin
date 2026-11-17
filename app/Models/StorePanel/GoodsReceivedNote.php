<?php

namespace App\Models\StorePanel;

use Illuminate\Support\Facades\Schema;

class GoodsReceivedNote extends StoreScopedModel
{
    protected $table = 'goods_received_notes';

    protected $fillable = [
        'store_id',
        'grn_no',
        'purchase_id',
        'supplier_id',
        'warehouse_id',
        'grn_date',
        'status',
        'notes',
        'user_id',
        'completed_at',
    ];

    protected $casts = [
        'grn_date' => 'date',
        'completed_at' => 'datetime',
    ];

    public function purchase()
    {
        return $this->belongsTo(Purchase::class, 'purchase_id');
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function items()
    {
        return $this->hasMany(GoodsReceivedNoteItem::class, 'grn_id');
    }

    public static function blocksPurchaseChange(int $purchaseId): bool
    {
        if (! Schema::hasTable('goods_received_notes')) {
            return false;
        }

        return static::query()
            ->where('purchase_id', $purchaseId)
            ->where('status', 'completed')
            ->exists();
    }
}
