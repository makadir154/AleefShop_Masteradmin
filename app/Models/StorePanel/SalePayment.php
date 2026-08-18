<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;

class SalePayment extends StoreScopedModel
{
    protected $table = 'sale_payments';

    protected $fillable = [
        'sale_id',
        'payment_method_id',
        'account_id',
        'amount',
        'reference',
        'source_type',
        'source_id',
        'store_id'
    ];

    protected $casts = [
        'amount' => 'decimal:2',
    ];

    /* =========================
       Relationships
    ========================= */

    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }

    public function paymentMethod()
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id');
    }

    public function account()
    {
        return $this->belongsTo(Account::class, 'account_id');
    }
}
