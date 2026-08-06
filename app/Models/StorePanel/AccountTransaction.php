<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;

class AccountTransaction extends StoreScopedModel
{
    protected $table = 'store_account_transactions';
    protected $guarded = ['id'];

    protected $casts = [
        'tx_date' => 'date',
    ];

    public function account()
    {
        return $this->belongsTo(Account::class);
    }
}
