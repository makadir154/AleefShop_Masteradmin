<?php

namespace App\StorePanel\Services\Accounting;

use App\Models\StorePanel\Account;
use App\Models\StorePanel\AccountingSetting;
use App\Models\StorePanel\PaymentMethod;
use App\StorePanel\Helpers\storeConfigHelper;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ChartOfAccountsService
{
    private const GROUPS = [
        ['tab' => 'asset', 'name' => 'Cash', 'code' => 'GROUP-ASSET-CASH', 'type' => 'asset', 'children' => [
            ['name' => 'Petty Cash', 'code' => 'CASH-PETTY', 'type' => 'cash', 'payment_method' => 'cash'],
        ]],
        ['tab' => 'asset', 'name' => 'Bank', 'code' => 'GROUP-ASSET-BANK', 'type' => 'asset', 'children' => [
            ['name' => 'Main Bank Account', 'code' => 'BANK-MAIN', 'type' => 'bank', 'payment_method' => 'bank'],
        ]],
        ['tab' => 'asset', 'name' => 'Mobile Bank', 'code' => 'GROUP-ASSET-MOBILE', 'type' => 'asset', 'children' => [
            ['name' => 'Mobile Banking', 'code' => 'MOBILE-MAIN', 'type' => 'asset', 'payment_method' => 'mobile'],
        ]],
        ['tab' => 'asset', 'name' => 'Card / Gateway', 'code' => 'GROUP-ASSET-CARD', 'type' => 'asset', 'children' => [
            ['name' => 'Card Clearing', 'code' => 'CARD-CLEARING', 'type' => 'asset', 'payment_method' => 'card'],
            ['name' => 'Online Payment Clearing', 'code' => 'ONLINE-CLEARING', 'type' => 'asset'],
            ['name' => 'Cheque Clearing', 'code' => 'CHEQUE-CLEARING', 'type' => 'asset', 'payment_method' => 'cheque'],
        ]],
        ['tab' => 'asset', 'name' => 'Receivable', 'code' => 'GROUP-ASSET-RECEIVABLE', 'type' => 'asset', 'children' => [
            ['name' => 'Accounts Receivable', 'code' => 'AR-CUSTOMER', 'type' => 'asset'],
            ['name' => 'Courier Receivable', 'code' => 'COURIER-RECEIVABLE', 'type' => 'asset'],
        ]],
        ['tab' => 'asset', 'name' => 'Equipment', 'code' => 'GROUP-ASSET-EQUIPMENT', 'type' => 'asset', 'children' => [
            ['name' => 'Furniture & Equipment', 'code' => 'ASSET-EQUIPMENT', 'type' => 'asset'],
        ]],
        ['tab' => 'asset', 'name' => 'Inventory', 'code' => 'GROUP-ASSET-INVENTORY', 'type' => 'asset', 'children' => [
            ['name' => 'Finished Goods', 'code' => 'INVENTORY-FINISHED', 'type' => 'asset'],
            ['name' => 'Raw Materials', 'code' => 'INVENTORY-RAW', 'type' => 'asset'],
            ['name' => 'Hire Items', 'code' => 'INVENTORY-HIRE', 'type' => 'asset'],
            ['name' => 'Resale Items', 'code' => 'INVENTORY-RESALE', 'type' => 'asset'],
            ['name' => 'Opening Stock', 'code' => 'OPENING-STOCK-ASSET', 'type' => 'asset'],
        ]],
        ['tab' => 'asset', 'name' => 'Staff Advance', 'code' => 'GROUP-ASSET-STAFF', 'type' => 'asset', 'children' => [
            ['name' => 'Staff Advance Receivable', 'code' => 'STAFF-ADVANCE', 'type' => 'asset'],
            ['name' => 'Supplier Advance / Deposit', 'code' => 'SUPPLIER-ADVANCE', 'type' => 'asset'],
        ]],

        ['tab' => 'liability', 'name' => 'Payable', 'code' => 'GROUP-LIABILITY-PAYABLE', 'type' => 'liability', 'children' => [
            ['name' => 'Accounts Payable', 'code' => 'AP-SUPPLIER', 'type' => 'liability'],
            ['name' => 'Customer Advance / Deposit', 'code' => 'CUSTOMER-ADVANCE', 'type' => 'liability'],
        ]],
        ['tab' => 'liability', 'name' => 'Tax', 'code' => 'GROUP-LIABILITY-TAX', 'type' => 'liability', 'children' => [
            ['name' => 'Tax Collected', 'code' => 'TAX-COLLECTED', 'type' => 'liability'],
            ['name' => 'Input Tax Receivable', 'code' => 'TAX-INPUT', 'type' => 'asset'],
        ]],
        ['tab' => 'liability', 'name' => 'Equity', 'code' => 'GROUP-EQUITY', 'type' => 'equity', 'children' => [
            ['name' => 'Owners Equity', 'code' => 'OWNERS-EQUITY', 'type' => 'equity'],
            ['name' => 'Opening Stock Equity', 'code' => 'OPENING-STOCK', 'type' => 'equity'],
            ['name' => 'Retained Earnings', 'code' => 'RETAINED-EARNINGS', 'type' => 'equity'],
        ]],

        ['tab' => 'income', 'name' => 'Sales', 'code' => 'GROUP-INCOME-SALES', 'type' => 'income', 'children' => [
            ['name' => 'Sales', 'code' => 'SALES', 'type' => 'income'],
            ['name' => 'Grocery / POS Sales', 'code' => 'SALES-GROCERY', 'type' => 'income'],
            ['name' => 'Pharmacy Sales', 'code' => 'SALES-PHARMACY', 'type' => 'income'],
            ['name' => 'Restaurant Sales', 'code' => 'SALES-RESTAURANT', 'type' => 'income'],
            ['name' => 'E-commerce Sales', 'code' => 'SALES-ECOMMERCE', 'type' => 'income'],
            ['name' => 'Sales Returns', 'code' => 'SALES-RETURN', 'type' => 'income'],
        ]],
        ['tab' => 'income', 'name' => 'Courier Revenue', 'code' => 'GROUP-INCOME-COURIER', 'type' => 'income', 'children' => [
            ['name' => 'Courier Revenue', 'code' => 'COURIER-REVENUE', 'type' => 'income'],
        ]],
        ['tab' => 'income', 'name' => 'Other Income', 'code' => 'GROUP-INCOME-OTHER', 'type' => 'income', 'children' => [
            ['name' => 'Other Income', 'code' => 'INCOME-OTHER', 'type' => 'income'],
        ]],

        ['tab' => 'expense', 'name' => 'Expense', 'code' => 'GROUP-EXPENSE-GENERAL', 'type' => 'expense', 'children' => [
            ['name' => 'General Expense', 'code' => 'EXPENSE-GENERAL', 'type' => 'expense'],
            ['name' => 'Salary Expense', 'code' => 'SALARY-EXPENSE', 'type' => 'expense'],
            ['name' => 'Courier Expense', 'code' => 'COURIER-EXPENSE', 'type' => 'expense'],
            ['name' => 'Loyalty / Point Expense', 'code' => 'LOYALTY-EXPENSE', 'type' => 'expense'],
            ['name' => 'Card / Banking Charge', 'code' => 'CARD-BANK-CHARGE', 'type' => 'expense'],
            ['name' => 'Supplier Discount / Credit', 'code' => 'SUPPLIER-DISCOUNT', 'type' => 'expense'],
        ]],
        ['tab' => 'expense', 'name' => 'Purchase', 'code' => 'GROUP-EXPENSE-PURCHASE', 'type' => 'expense', 'children' => [
            ['name' => 'Purchases', 'code' => 'PURCHASES', 'type' => 'expense'],
        ]],
        ['tab' => 'expense', 'name' => 'Cost Of Sales', 'code' => 'GROUP-EXPENSE-COS', 'type' => 'expense', 'children' => [
            ['name' => 'Cost of Goods Sold', 'code' => 'COGS', 'type' => 'expense'],
        ]],
        ['tab' => 'expense', 'name' => 'Inventory', 'code' => 'GROUP-EXPENSE-INVENTORY', 'type' => 'expense', 'children' => [
            ['name' => 'Stock Adjustment', 'code' => 'STOCK-ADJUSTMENT', 'type' => 'expense'],
        ]],
    ];

    public function ensureDefaults(?int $storeId = null): void
    {
        $storeId ??= (int) storeConfigHelper::storeId();
        if (! $storeId) {
            return;
        }

        DB::transaction(function () use ($storeId): void {
            $paymentMethods = PaymentMethod::query()
                ->get(['id', 'code', 'type'])
                ->keyBy(fn ($method) => strtolower((string) ($method->code ?: $method->type)));

            $parents = [];
            foreach (self::GROUPS as $group) {
                $parent = Account::withoutStore()->firstOrCreate(
                    ['store_id' => $storeId, 'code' => $group['code']],
                    [
                        'payment_method_id' => null,
                        'name' => $group['name'],
                        'type' => $group['type'],
                        'parent_id' => null,
                        'opening_balance' => 0,
                        'journal_opening_balance' => 0,
                        'current_balance' => 0,
                        'status' => 'active',
                        'is_active' => 1,
                        'is_primary' => 0,
                        'is_system' => 1,
                        'allow_posting' => 0,
                    ]
                );

                if ($parent->allow_posting || ! $parent->is_system) {
                    $parent->forceFill(['allow_posting' => 0, 'is_system' => 1, 'status' => 'active', 'is_active' => 1])->save();
                }
                $parents[$group['code']] = $parent;

                foreach ($group['children'] as $child) {
                    $methodId = null;
                    if (! empty($child['payment_method'])) {
                        $needle = strtolower($child['payment_method']);
                        $method = $paymentMethods->first(fn ($pm) => strtolower((string) $pm->type) === $needle || strtolower((string) $pm->code) === $needle);
                        $methodId = $method?->id;
                    }

                    Account::withoutStore()->firstOrCreate(
                        ['store_id' => $storeId, 'code' => $child['code']],
                        [
                            'payment_method_id' => $methodId,
                            'parent_id' => $parent->id,
                            'name' => $child['name'],
                            'type' => $child['type'],
                            'opening_balance' => 0,
                            'journal_opening_balance' => 0,
                            'current_balance' => 0,
                            'status' => 'active',
                            'is_active' => 1,
                            'is_primary' => 0,
                            'is_system' => 1,
                            'allow_posting' => 1,
                        ]
                    );

                    if ($child['code'] === 'CASH-PETTY') {
                        Account::withoutStore()
                            ->where('store_id', $storeId)
                            ->where('code', 'CASH-PETTY')
                            ->update(['is_primary' => 1]);
                    }
                }
            }

            $this->attachLegacyPaymentAccounts($storeId, $parents);
        });
    }

    private function attachLegacyPaymentAccounts(int $storeId, array $parents): void
    {
        $accounts = Account::withoutStore()
            ->with('paymentMethod')
            ->where('store_id', $storeId)
            ->where('is_system', 0)
            ->whereNull('parent_id')
            ->get();

        foreach ($accounts as $account) {
            $type = strtolower((string) ($account->paymentMethod?->type ?? $account->type));
            $parentCode = match ($type) {
                'cash' => 'GROUP-ASSET-CASH',
                'bank' => 'GROUP-ASSET-BANK',
                'mobile' => 'GROUP-ASSET-MOBILE',
                'card' => 'GROUP-ASSET-CARD',
                default => 'GROUP-ASSET-CASH',
            };

            $account->forceFill([
                'parent_id' => $parents[$parentCode]?->id,
                'type' => match ($type) {
                    'cash' => 'cash',
                    'bank' => 'bank',
                    default => 'asset',
                },
                'status' => $account->is_active ? 'active' : 'inactive',
                'allow_posting' => 1,
            ])->save();
        }
    }

    public function rootsForTab(string $tab): Collection
    {
        $this->ensureDefaults();

        $types = match ($tab) {
            'asset' => ['asset', 'cash', 'bank'],
            'liability' => ['liability', 'equity'],
            'income' => ['income'],
            'expense' => ['expense'],
            default => [$tab],
        };

        $codes = collect(self::GROUPS)
            ->where('tab', $tab)
            ->pluck('code')
            ->values();
        $positions = $codes->flip();

        return Account::query()
            ->with(['children' => fn ($q) => $q->where('allow_posting', 1)->orderBy('code')->orderBy('name')])
            ->whereNull('parent_id')
            ->where('allow_posting', 0)
            ->whereIn('type', $types)
            ->whereIn('code', $codes->all())
            ->get()
            ->sortBy(fn (Account $account) => $positions[$account->code] ?? PHP_INT_MAX)
            ->values();
    }

    public function leafAccounts(bool $activeOnly = true): Collection
    {
        $this->ensureDefaults();

        return Account::query()
            ->where('allow_posting', 1)
            ->when($activeOnly, fn ($q) => $q->where('status', 'active'))
            ->orderBy('name')
            ->get();
    }

    public function byCode(string $code): ?Account
    {
        $this->ensureDefaults();
        return Account::query()->where('code', $code)->first();
    }

    public function configured(string $key, string $fallbackCode): ?Account
    {
        $this->ensureDefaults();
        $setting = AccountingSetting::query()->where('key', $key)->first();
        if ($setting?->account_id) {
            $account = Account::query()->whereKey($setting->account_id)->where('allow_posting', 1)->first();
            if ($account) {
                return $account;
            }
        }

        return $this->byCode($fallbackCode);
    }

    public function settingMap(): array
    {
        return AccountingSetting::query()->pluck('account_id', 'key')->map(fn ($v) => (int) $v)->all();
    }

    public function saveSettings(array $settings): void
    {
        foreach ($settings as $key => $accountId) {
            AccountingSetting::query()->updateOrCreate(
                ['key' => $key],
                ['account_id' => $accountId ?: null]
            );
        }
    }

    public static function accountTabs(): array
    {
        return ['asset' => 'Asset', 'liability' => 'Liability & Equity', 'income' => 'Income', 'expense' => 'Expense'];
    }
}
