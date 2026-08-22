<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;

class PosRegisterSession extends StoreScopedModel
{
    protected $guarded = ['id'];

    protected $casts = [
        'opened_at' => 'datetime',
        'closed_at' => 'datetime',
        'submitted_at' => 'datetime',
        'opening_cash' => 'decimal:2',
        'closing_cash' => 'decimal:2',
        'sales_total' => 'decimal:2',
        'cash_sales_total' => 'decimal:2',
        'refund_total' => 'decimal:2',
        'cash_in' => 'decimal:2',
        'cash_out' => 'decimal:2',
        'expected_cash' => 'decimal:2',
        'cash_difference' => 'decimal:2',
    ];

    public function register()
    {
        return $this->belongsTo(PosRegister::class, 'pos_register_id');
    }
}

