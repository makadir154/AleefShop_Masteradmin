<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/**
 * Payment methods are a global StorePanel reference table. The physical
 * payment_methods schema has no store_id column, so applying StoreScopedModel
 * would generate invalid SQL (payment_methods.store_id). Accounts remain
 * store-scoped; they simply point to these shared payment channels.
 */
class PaymentMethod extends Model
{
    protected $guarded = ['id'];

    public function accounts()
    {
        return $this->hasMany(Account::class);
    }

    public static function existsRuleForCurrentStore(string $column = 'id')
    {
        return Rule::exists((new static())->getTable(), $column);
    }

    public static function existsRuleForCurrentOrGlobalStore(string $column = 'id')
    {
        return Rule::exists((new static())->getTable(), $column);
    }
}
