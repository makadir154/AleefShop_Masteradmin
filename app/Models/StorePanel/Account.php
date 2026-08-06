<?php

namespace App\Models\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Account extends StoreScopedModel
{
    protected $guarded = ['id'];

    public function method()
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id');
    }

    public function transactions()
    {
        return $this->hasMany(AccountTransaction::class);
    }

     public function scopeWithBalance($q)
    {
        return $q->select('accounts.*')->selectRaw("
            (COALESCE(accounts.opening_balance,0)
             + COALESCE((SELECT SUM(amount) FROM store_account_transactions t
                 WHERE t.account_id = accounts.id AND t.store_id = accounts.store_id AND t.dc='credit'),0)
             - COALESCE((SELECT SUM(amount) FROM store_account_transactions t
                 WHERE t.account_id = accounts.id AND t.store_id = accounts.store_id AND t.dc='debit'),0)
            ) as balance
        ");
    }

    // ✅ for single account balance (used in controller checks)
    public static function balanceOf($accountId): float
    {
        $row = DB::table('accounts')
            ->selectRaw("
                (COALESCE(opening_balance,0)
                 + COALESCE((SELECT SUM(amount) FROM store_account_transactions t
                     WHERE t.account_id = accounts.id AND t.store_id = accounts.store_id AND t.dc='credit'),0)
                 - COALESCE((SELECT SUM(amount) FROM store_account_transactions t
                     WHERE t.account_id = accounts.id AND t.store_id = accounts.store_id AND t.dc='debit'),0)
                ) as balance
            ")
            ->where('id', $accountId)
            ->where('store_id', (int) storeConfigHelper::storeId())
            ->first();

        return (float) ($row->balance ?? 0);
    }
    public function paymentMethod()
{
    return $this->method();
}
}
