<?php

namespace App\Models\StorePanel;

class AccountingSetting extends StoreScopedModel
{
    protected $table = 'store_accounting_settings';
    protected $guarded = ['id'];

    public function account()
    {
        return $this->belongsTo(Account::class, 'account_id');
    }
}
