<?php

namespace App\Models\StorePanel;


/**
 * Shared methods use store_id=0; each store may add its own payment methods.
 */
class PaymentMethod extends StoreScopedModel
{
    protected bool $includeGlobalStoreRecords = true;
    protected $fillable = ['name', 'code', 'type', 'is_active', 'store_id'];

    public function accounts()
    {
        return $this->hasMany(Account::class);
    }

    public static function existsRuleForCurrentStore(string $column = 'id')
    {
        return parent::existsRuleForCurrentStore($column);
    }

    public static function existsRuleForCurrentOrGlobalStore(string $column = 'id')
    {
        return parent::existsRuleForCurrentOrGlobalStore($column);
    }
}
