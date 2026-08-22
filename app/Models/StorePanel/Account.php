<?php

namespace App\Models\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;
use Illuminate\Database\Eloquent\Builder;

class Account extends StoreScopedModel
{
    protected $guarded = ['id'];

    protected $casts = [
        'opening_balance' => 'decimal:2',
        'journal_opening_balance' => 'decimal:2',
        'current_balance' => 'decimal:2',
        'is_active' => 'boolean',
        'is_primary' => 'boolean',
        'is_system' => 'boolean',
        'allow_posting' => 'boolean',
    ];

    public function method()
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id');
    }

    public function paymentMethod()
    {
        return $this->method();
    }

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function transactions()
    {
        return $this->hasMany(AccountTransaction::class);
    }

    public function journalEntries()
    {
        return $this->hasMany(StoreJournalEntry::class, 'account_id');
    }

    public function scopePosting(Builder $query): Builder
    {
        return $query->where('allow_posting', 1)->where('status', 'active');
    }

    /**
     * Accounts that can receive/pay money from POS screens.
     * Only posting Cash, Bank and Mobile Bank chart accounts are exposed.
     */
    public function scopePaymentTransaction(Builder $query): Builder
    {
        return $query
            ->where('allow_posting', 1)
            ->where('is_active', 1)
            ->where('status', 'active')
            ->whereNotIn('code', ['1000', '1010'])
            ->where(function (Builder $where) {
                $where->whereIn('type', ['cash', 'bank', 'mobile'])
                    ->orWhereIn('code', ['CASH-PETTY', 'BANK-MAIN', 'MOBILE-MAIN'])
                    ->orWhereHas('parent', fn (Builder $parent) => $parent->whereIn('code', [
                        'GROUP-ASSET-CASH',
                        'GROUP-ASSET-BANK',
                        'GROUP-ASSET-MOBILE',
                    ]))
                    ->orWhereHas('method', fn (Builder $method) => $method->whereIn('type', ['cash', 'bank', 'mobile']));
            });
    }

    public function scopeWithBalance(Builder $query): Builder
    {
        return $query->select('accounts.*')->selectRaw('COALESCE(accounts.current_balance, accounts.journal_opening_balance, accounts.opening_balance, 0) as balance');
    }

    public static function balanceOf($accountId): float
    {
        return (float) static::query()
            ->whereKey($accountId)
            ->where('store_id', (int) storeConfigHelper::storeId())
            ->value('current_balance');
    }

    public function normalSide(): string
    {
        return in_array((string) $this->type, ['asset', 'cash', 'bank', 'expense'], true)
            ? 'debit'
            : 'credit';
    }

    public function isGroup(): bool
    {
        return ! (bool) $this->allow_posting;
    }

    public function getDisplayBalanceAttribute(): float
    {
        if ($this->relationLoaded('children') && $this->children->isNotEmpty()) {
            return (float) $this->children->sum('current_balance');
        }

        return (float) ($this->current_balance ?? 0);
    }
}
