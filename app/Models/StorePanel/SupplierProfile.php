<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplierProfile extends Model
{
    protected $fillable = [
        'user_id',
        'supplier_id',
        'vendor_id',
        'company_name',
        'brand_name',
        'authorized_person',
        'trade_license',
        'tin',
        'bin',
        'documents',
        'kyc_status',
        'kyc_note',
        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'documents' => 'array',
        'approved_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }
}
