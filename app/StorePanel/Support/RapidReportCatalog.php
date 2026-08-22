<?php

namespace App\StorePanel\Support;

use Illuminate\Http\Request;

final class RapidReportCatalog
{
    public static function groups(): array
    {
        return [
            'Trader Reports' => [
                'customer-statement' => 'Customer Statement',
                'customer-detail-statement' => 'Customer Detail Statement',
                'supplier-statement' => 'Supplier Statement',
                'supplier-detail-statement' => 'Supplier Detail Statement',
                'customer-collection' => 'Customer Collection',
                'aged-accounts-receivable' => 'Aged Accounts Receivable',
                'aged-accounts-payable' => 'Aged Accounts Payable',
                'customer-ledger' => 'Customer Ledger',
                'supplier-ledger' => 'Supplier Ledger',
                'receivable-report' => 'Receivable Report',
                'payable-report' => 'Payable Report',
            ],
            'Sales Reports' => [
                'sales-register' => 'Sales Register',
                'month-to-date-sales' => 'Month to Date Sales',
                'sale-wise-profit-loss' => 'Sale-wise Profit Loss Report',
                'item-wise-sales' => 'Item-wise Sales Report',
                'representative-wise-sales' => 'Representative-wise Sales Report',
                'supplier-wise-sales' => 'Supplier-wise Sales Report',
                'item-sale-summary' => 'Item Sale Summary',
                'warehouse-wise-item-sale-summary' => 'Warehouse-wise Item Sale Summary',
                'customer-wise-item-profit' => 'Customer-wise Item Profit Report',
                'top-sold-items' => 'Top Sold Items',
            ],
            'Order Reports' => [
                'order-top-sold-items' => 'Top Sold Items',
            ],
            'Purchase Reports' => [
                'purchase-register' => 'Purchase Register Report',
                'supplier-wise-purchase' => 'Supplier-wise Purchase Report',
                'item-wise-purchase' => 'Item-wise Purchase Report',
            ],
            'Financial Reports' => [
                'profit-loss-statement' => 'Profit Loss Statement',
                'todays-transaction' => 'Todays Transaction Report',
                'cash-book' => 'Cash Book Report',
                'day-closing' => 'Day Closing',
                'cashier-wise-cash-summary' => 'Cashier Wise Cash Summary Report',
                'balance-sheet' => 'Balance Sheet',
                'trial-balance' => 'Trial Balance',
                'expense-detail' => 'Expense Detail Report',
                'expense-summary' => 'Expense Summary Report',
            ],
            'Inventory Reports' => [
                'stock-report' => 'Stock Report',
                'stock-batch-report' => 'Stock Batch Report',
                'stock-item-summary' => 'Stock Item Summary Report',
                'stock-transaction-report' => 'Stock Transaction Report',
                'stock-transfer-report' => 'Stock Transfer Report',
            ],
            'Tax Reports' => [
                'tax-computation' => 'Tax Computation',
            ],
            'Custom Reports' => [
                'income-report' => 'Income Report',
                'account-statement' => 'Account Statement',
                'employee-report' => 'Employee Report',
                'salary-report' => 'Salary Report',
                'asset-value-report' => 'Asset Value Report',
            ],
        ];
    }

    public static function titles(): array
    {
        $out = [];
        foreach (self::groups() as $reports) $out += $reports;
        return $out;
    }

    public static function title(string $slug): string
    {
        return self::titles()[$slug] ?? abort(404, 'Unknown report.');
    }

    public static function fields(string $report): array
    {
        $period = self::period();
        return match ($report) {
            'customer-statement', 'customer-detail-statement' => [$period, self::select('customer_id','Customer','customers','All Customers')],
            'supplier-statement', 'supplier-detail-statement' => [$period, self::select('supplier_id','Supplier','suppliers','All Suppliers')],
            'customer-collection' => [$period, self::check('only_due_collection','Is Due Collection?', true)],
            'aged-accounts-receivable', 'aged-accounts-payable' => [self::date('as_of','Balance On')],
            'customer-ledger' => [self::date('as_of','Balance On'), self::select('customer_id','Customer / Group','customers','All Customers'), self::check('include_zero_balance','Include customer with zero/advance balance?')],
            'supplier-ledger' => [self::date('as_of','Balance On'), self::select('supplier_id','Supplier','suppliers','All Suppliers'), self::check('include_zero_balance','Include supplier with zero/advance balance?')],
            'receivable-report' => [$period, self::check('include_zero_balance','Include customer with zero/advance balance?')],
            'payable-report' => [$period, self::check('include_zero_balance','Include supplier with zero/advance balance?', true)],
            'sales-register' => [$period, self::select('customer_id','Customer','customers','All Customers'), self::check('show_tax','Want to show tax in sale register?',true), self::check('show_due','Want to show due amount in sale register?',true), self::check('show_narration','Want to show narration in sales register?',true)],
            'month-to-date-sales' => [self::month('month','Month')],
            'sale-wise-profit-loss' => [$period, self::select('product_id','Item','products','All Items'), self::select('customer_id','Customer','customers','All Customers')],
            'item-wise-sales' => [$period, self::select('product_id','Item','products','All Items'), self::select('customer_id','Customer','customers','All Customers')],
            'representative-wise-sales' => [$period, self::select('representative_id','Representative','representatives','All Representatives'), self::radio('group_by','Group By',['representative'=>'Representative','item'=>'Item'],'representative')],
            'supplier-wise-sales' => [$period, self::select('supplier_id','Supplier','suppliers','All Suppliers')],
            'item-sale-summary' => [$period, self::select('category_id','Category','categories','All Categories')],
            'warehouse-wise-item-sale-summary' => [$period, self::select('warehouse_id','Warehouse','warehouses','All Warehouses')],
            'customer-wise-item-profit' => [$period, self::select('customer_id','Customer','customers','All Customers')],
            'top-sold-items', 'order-top-sold-items' => [$period, self::select('product_id','Item','products','All Items')],
            'purchase-register' => [$period, self::select('supplier_id','Supplier','suppliers','All Suppliers'), self::check('show_tax','Want to show tax in purchase register?',true), self::check('show_due','Want to show due amount in purchase register?',true)],
            'supplier-wise-purchase' => [$period, self::select('supplier_id','Supplier','suppliers','All Suppliers')],
            'item-wise-purchase' => [$period, self::select('product_id','Item','products','All Items')],
            'todays-transaction' => [self::date('date','Transaction Date')],
            'cash-book' => [$period, self::select('account_id','Cash / Bank Account','accounts','All Cash and Bank Accounts')],
            'day-closing' => [self::date('date','Closing Date')],
            'cashier-wise-cash-summary' => [$period, self::select('user_id','Cashier / User','users','All Users')],
            'balance-sheet', 'trial-balance' => [self::date('as_of','Balance On')],
            'expense-detail' => [$period, self::select('ledger_account_id','Expense Account','expenseAccounts','All Expense Accounts'), self::check('include_all_expenses','All Expenses', true)],
            'expense-summary' => [$period, self::select('ledger_account_id','Expense Account','expenseAccounts','All Expense Accounts')],
            'stock-report', 'stock-item-summary' => [$period, self::select('product_id','Item','products','All Items'), self::select('category_id','Category','categories','All Categories'), self::select('warehouse_id','Warehouse','warehouses','All Warehouses'), self::check('include_zero_stock','Include items with zero stock?')],
            'stock-batch-report' => [self::select('product_id','Item','products','All Items'), self::select('category_id','Category','categories','All Categories'), self::select('warehouse_id','Warehouse','warehouses','All Warehouses'), self::check('include_zero_stock','Include items with zero stock?')],
            'stock-transaction-report', 'stock-transfer-report' => [$period, self::select('product_id','Item','products','All Items'), self::select('warehouse_id','Warehouse','warehouses','All Warehouses')],
            'tax-computation' => [$period],
            'income-report' => [$period],
            'account-statement' => [$period, self::select('account_id','Account','accounts','All Posting Accounts')],
            'employee-report' => [self::date('as_of','Employee Position On'), self::select('designation_id','Designation','designations','All Designations'), self::radio('staff_status','Status',[''=>'All','active'=>'Active','inactive'=>'Inactive','on_leave'=>'On Leave'],'')],
            'salary-report' => [$period],
            'asset-value-report' => [self::date('as_of','Asset Value On')],
            default => [$period],
        };
    }

    public static function sources(string $report): array
    {
        return collect(self::fields($report))->pluck('source')->filter()->unique()->values()->all();
    }

    public static function isReady(string $report, Request $request): bool
    {
        if (!$request->boolean('generated')) return false;
        foreach (self::fields($report) as $field) {
            $type = $field['type'] ?? null; $name = (string)($field['name'] ?? '');
            if ($type === 'period') {
                $mode = (string)$request->input('date_mode','');
                if (!in_array($mode,['today','monthly','yearly','custom'],true)) return false;
                if ($mode === 'monthly' && !$request->filled('month')) return false;
                if ($mode === 'yearly' && !$request->filled('year')) return false;
                if ($mode === 'custom' && (!$request->filled('from') || !$request->filled('to'))) return false;
            } elseif (in_array($type,['date','month'],true) && !$request->filled($name)) return false;
        }
        return true;
    }

    public static function validationMessage(string $report): string
    {
        $types = collect(self::fields($report))->pluck('type');
        if ($types->contains('period')) return 'Select Month, Year, Today or Custom Date and complete the required date fields.';
        if ($types->contains('month')) return 'Select a month before generating the report.';
        if ($types->contains('date')) return 'Select a date before generating the report.';
        return 'Click Generate to load the report.';
    }

    private static function period(): array { return ['type'=>'period','name'=>'date_mode','label'=>'Date Range']; }
    private static function select(string $name,string $label,string $source,string $placeholder): array { return compact('name','label','source','placeholder')+['type'=>'select']; }
    private static function check(string $name,string $label,bool $default=false): array { return compact('name','label','default')+['type'=>'check']; }
    private static function date(string $name,string $label): array { return compact('name','label')+['type'=>'date']; }
    private static function month(string $name,string $label): array { return compact('name','label')+['type'=>'month']; }
    private static function radio(string $name,string $label,array $options,string $default): array { return compact('name','label','options','default')+['type'=>'radio']; }
}
