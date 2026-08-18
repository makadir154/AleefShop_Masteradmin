<?php

namespace App\Http\Controllers\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;
use App\Models\StorePanel\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    public function index()
    {
        return view('store-panel::customers.index');
    }

    public function fetch(Request $request)
    {
        $q = trim((string) $request->get('q', ''));

        $perPage = (int) ($request->get('per_page', 10));
        $perPage = in_array($perPage, [10, 20, 30, 40, 50, 100], true) ? $perPage : 10;

        $storeId = storeConfigHelper::storeId();

        $items = User::forCurrentStore()
            ->select('users.*')

            ->selectSub(function ($sq) use ($storeId) {
                $sq->from('sales')
                    ->selectRaw('COALESCE(SUM(total),0)')
                    ->whereColumn('sales.customer_id', 'users.id')
                    ->where('sales.store_id', $storeId)
                    ->where('sales.status', '!=', 'cancelled')
                    ->where('sales.payment_type', 'cash');
            }, 'cash_total')

            ->selectSub(function ($sq) use ($storeId) {
                $sq->from('sales')
                    ->selectRaw('COALESCE(SUM(total),0)')
                    ->whereColumn('sales.customer_id', 'users.id')
                    ->where('sales.store_id', $storeId)
                    ->where('sales.status', '!=', 'cancelled')
                    ->whereIn('sales.payment_type', ['credit', 'mixed']);
            }, 'credit_total')

            ->selectSub(function ($sq) use ($storeId) {
                $sq->from('customer_payments')
                    ->selectRaw('COALESCE(SUM(amount + COALESCE(discount,0)),0)')
                    ->whereColumn('customer_payments.customer_id', 'users.id')
                    ->where('customer_payments.store_id', $storeId);
            }, 'total_paid')

            ->selectSub(function ($sq) use ($storeId) {
                $sq->from('sale_returns')
                    ->selectRaw('COALESCE(SUM(total),0)')
                    ->whereColumn('sale_returns.customer_id', 'users.id')
                    ->where('sale_returns.store_id', $storeId)
                    ->where('sale_returns.status', '!=', 'cancelled');
            }, 'return_total')

            ->when($q, function ($qr) use ($q) {
                $qr->where(function ($w) use ($q) {
                    $w->where('users.name', 'like', "%{$q}%")
                        ->orWhere('users.f_name', 'like', "%{$q}%")
                        ->orWhere('users.l_name', 'like', "%{$q}%")
                        ->orWhere('users.code', 'like', "%{$q}%")
                        ->orWhere('users.phone', 'like', "%{$q}%")
                        ->orWhere('users.email', 'like', "%{$q}%")
                        ->orWhere('users.area', 'like', "%{$q}%")
                        ->orWhere('users.city', 'like', "%{$q}%")
                        ->orWhere('users.ref_code', 'like', "%{$q}%");
                });
            })
            ->orderByDesc('users.id')
            ->paginate($perPage)
            ->appends([
                'q' => $q,
                'per_page' => $perPage,
            ]);

        return response()->json([
            'ok' => true,
            'rows_html' => view('store-panel::customers.partials.rows', compact('items'))->render(),
            'pagination_html' => view('store-panel::customers.partials.pagination', compact('items'))->render(),
            'total' => $items->total(),
        ]);
    }

    public function create()
    {
        return view('store-panel::customers.create');
    }

    public function store(Request $request)
    {
        $validated = $this->validatedData($request);

        $validated['code'] = $validated['code'] ?: $this->generateCode();

        $imagePath = null;

        if ($request->hasFile('image')) {
            $imagePath = $this->uploadToPublicCustomers($request->file('image'));
        }

        $payload = $this->makePayload($request, $validated);
        $payload['image'] = $imagePath;

        $customer = User::create($payload);

        $this->syncCurrencyWallet($customer, $validated);
        $this->syncCurrencyPreference($customer, $validated);

        return response()->json([
            'ok' => true,
            'message' => 'Customer created successfully.',
            'redirect' => route('store-panel.customers.index'),
        ]);
    }

    public function edit(User $customer)
    {
        $this->ensureCurrentStoreCustomer($customer, true);
        [$currencyWallet, $currencyPreference] = $this->currencyContext($customer, false);

        return view('store-panel::customers.edit', compact('customer', 'currencyWallet', 'currencyPreference'));
    }

    public function update(Request $request, User $customer)
    {
        $this->ensureCurrentStoreCustomer($customer, true);
        $validated = $this->validatedData($request, $customer);

        if ($request->boolean('remove_image')) {
            $this->deletePublicFile($customer->image);
            $customer->image = null;
        }

        if ($request->hasFile('image')) {
            $this->deletePublicFile($customer->image);
            $customer->image = $this->uploadToPublicCustomers($request->file('image'));
        }

        $validated['code'] = $validated['code'] ?: $customer->code;

        $payload = $this->makePayload($request, $validated, $customer);
        $payload['image'] = $customer->image;

        $customer->update($payload);

        $this->syncCurrencyWallet($customer, $validated);
        $this->syncCurrencyPreference($customer, $validated);

        return response()->json([
            'ok' => true,
            'message' => 'Customer updated successfully.',
            'redirect' => route('store-panel.customers.index'),
        ]);
    }

    public function destroy(User $customer)
    {
        $this->ensureOwnedCustomer($customer);
        $this->deletePublicFile($customer->image);

        $customer->delete();

        return response()->json([
            'ok' => true,
            'message' => 'Customer deleted successfully.',
        ]);
    }

    private function validatedData(Request $request, ?User $customer = null): array
    {
        $customerId = $customer?->id;

        return $request->validate([
            'name' => ['required', 'string', 'max:200'],

            'code' => [
                'nullable',
                'string',
                'max:60',
                Rule::unique('users', 'code')->ignore($customerId),
            ],

            'f_name' => ['nullable', 'string', 'max:100'],
            'l_name' => ['nullable', 'string', 'max:100'],

            'phone' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('users', 'phone')->ignore($customerId),
            ],

            'email' => ['nullable', 'email', 'max:100'],

            'address' => ['nullable', 'string', 'max:2000'],
            'opening_balance' => ['nullable', 'numeric'],
            'wallet_balance' => ['nullable', 'numeric'],
            'loyalty_point' => ['nullable', 'numeric'],

            'status' => ['required', Rule::in(['active', 'inactive', '1', '0', 1, 0])],
            'type' => ['nullable', Rule::in(['sender', 'receiver', 'both'])],
            'area' => ['nullable', 'string', 'max:100'],
            'is_default' => ['nullable', 'boolean'],

            'is_phone_verified' => ['nullable', 'boolean'],
            'email_verified_at' => ['nullable', 'date'],
            'is_email_verified' => ['nullable', 'boolean'],

            'order_count' => ['nullable', 'integer', 'min:0'],
            'zone_id' => ['nullable', 'integer', 'min:1'],

            'ref_code' => [
                'nullable',
                'string',
                'max:10',
                Rule::unique('users', 'ref_code')->ignore($customerId),
            ],

            'ref_by' => ['nullable', 'integer', 'min:1'],
            'current_language_key' => ['nullable', 'string', 'max:255'],
            'module_ids' => ['nullable', 'string', 'max:255'],

            'interest' => ['nullable', 'string', 'max:255'],
            'cm_firebase_token' => ['nullable', 'string', 'max:255'],

            'login_medium' => ['nullable', 'string', 'max:255'],
            'social_id' => ['nullable', 'string', 'max:255'],
            'temp_token' => ['nullable', 'string', 'max:255'],
            'is_from_pos' => ['nullable', 'boolean'],

            'pro_activated_at' => ['nullable', 'date'],
            'pro_account_coin' => ['nullable', 'integer', 'min:0'],

            'affiliate_requested_at' => ['nullable', 'date'],
            'affiliate_request_approved_at' => ['nullable', 'date'],

            'address_type' => ['nullable', 'string', 'max:100'],
            'contact_person_name' => ['nullable', 'string', 'max:100'],
            'contact_person_number' => ['nullable', 'string', 'max:20'],
            'city' => ['nullable', 'string', 'max:100'],
            'country_code' => ['nullable', 'string', 'max:3'],
            'latitude' => ['nullable', 'string', 'max:255'],
            'longitude' => ['nullable', 'string', 'max:255'],
            'floor' => ['nullable', 'string', 'max:255'],
            'road' => ['nullable', 'string', 'max:255'],
            'house' => ['nullable', 'string', 'max:255'],

            'preferred_currency_code' => ['nullable', 'string', 'size:3'],
            'wallet_currency_code' => ['nullable', 'string', 'size:3'],
            'currency_wallet_balance' => ['nullable', 'numeric'],
            'currency_wallet_pending_balance' => ['nullable', 'numeric'],
            'currency_wallet_reserved_balance' => ['nullable', 'numeric'],

            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_image' => ['nullable', 'boolean'],
        ]);
    }

    private function makePayload(Request $request, array $validated, ?User $customer = null): array
    {
        $fName = $validated['f_name'] ?? null;
        $lName = $validated['l_name'] ?? null;

        if (! $fName && ! $lName) {
            $parts = preg_split('/\s+/', trim($validated['name']), 2);
            $fName = $parts[0] ?? null;
            $lName = $parts[1] ?? null;
        }

        $fullName = trim(($fName ?? '') . ' ' . ($lName ?? ''));
        $name = trim($validated['name'] ?? '') ?: ($fullName ?: null);

        return [
            'store_id' => $customer ? $customer->store_id : storeConfigHelper::storeId(),
            'name' => $name,
            'code' => $validated['code'],

            'f_name' => $fName,
            'l_name' => $lName,

            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,

            'address' => $validated['address'] ?? null,
            'opening_balance' => $validated['opening_balance'] ?? 0,
            'wallet_balance' => $validated['wallet_balance'] ?? 0,
            'loyalty_point' => $validated['loyalty_point'] ?? 0,

            // users.status is tinyint/bool, but form can send active/inactive
            'status' => $this->statusToBool($validated['status']),

            'type' => $validated['type'] ?? 'both',
            'area' => $validated['area'] ?? null,
            'is_default' => $request->boolean('is_default', false),

            'is_phone_verified' => $request->boolean('is_phone_verified', false),
            'email_verified_at' => $validated['email_verified_at'] ?? null,
            'is_email_verified' => $request->boolean('is_email_verified', false),

            'order_count' => $validated['order_count'] ?? 0,
            'zone_id' => $validated['zone_id'] ?? null,

            'ref_code' => $validated['ref_code'] ?? null,
            'ref_by' => $validated['ref_by'] ?? null,
            'current_language_key' => $validated['current_language_key'] ?? 'en',
            'module_ids' => $validated['module_ids'] ?? null,

            'interest' => $validated['interest'] ?? null,
            'cm_firebase_token' => $validated['cm_firebase_token'] ?? null,

            'login_medium' => $validated['login_medium'] ?? null,
            'social_id' => $validated['social_id'] ?? null,
            'temp_token' => $validated['temp_token'] ?? null,
            'is_from_pos' => true,

            'pro_activated_at' => $validated['pro_activated_at'] ?? null,
            'pro_account_coin' => $validated['pro_account_coin'] ?? 0,

            'affiliate_requested_at' => $validated['affiliate_requested_at'] ?? null,
            'affiliate_request_approved_at' => $validated['affiliate_request_approved_at'] ?? null,

            'address_type' => $validated['address_type'] ?? null,
            'contact_person_name' => $validated['contact_person_name'] ?? null,
            'contact_person_number' => $validated['contact_person_number'] ?? null,
            'city' => $validated['city'] ?? null,
            'country_code' => $validated['country_code'] ?? null,
            'latitude' => $validated['latitude'] ?? null,
            'longitude' => $validated['longitude'] ?? null,
            'floor' => $validated['floor'] ?? null,
            'road' => $validated['road'] ?? null,
            'house' => $validated['house'] ?? null,
        ];
    }

    private function syncCurrencyWallet(User $customer, array $validated): void
    {
        if (! Schema::hasTable('customer_currency_wallets')) {
            return;
        }

        $currency = $validated['wallet_currency_code']
            ?? $validated['preferred_currency_code']
            ?? null;

        if (! $currency) {
            return;
        }

        DB::table('customer_currency_wallets')->updateOrInsert(
            [
                'customer_id' => $customer->id,
                'currency_code' => strtoupper($currency),
            ],
            [
                'balance' => $validated['currency_wallet_balance'] ?? 0,
                'pending_balance' => $validated['currency_wallet_pending_balance'] ?? 0,
                'reserved_balance' => $validated['currency_wallet_reserved_balance'] ?? 0,
                'is_active' => true,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );
    }

    private function syncCurrencyPreference(User $customer, array $validated): void
    {
        if (! Schema::hasTable('customer_currency_preferences')) {
            return;
        }

        $currency = $validated['preferred_currency_code'] ?? null;

        if (! $currency) {
            return;
        }

        DB::table('customer_currency_preferences')->updateOrInsert(
            [
                'customer_id' => $customer->id,
            ],
            [
                'guest_id' => null,
                'currency_code' => strtoupper($currency),
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );
    }

    private function ensureCurrentStoreCustomer(User $customer, bool $write = false): void
    {
        $storeId = storeConfigHelper::storeId();
        $customerStoreId = $customer->store_id !== null ? (int) $customer->store_id : null;

        if (! $storeId || ($customerStoreId !== null && $customerStoreId !== (int) $storeId)) {
            abort(404);
        }

        // Legacy global customers are readable by every store, but only the
        // main admin may modify their shared profile from StorePanel.
        if ($write && $customerStoreId === null && ! storeConfigHelper::isAdmin()) {
            abort(403, 'This is a shared AleefMart customer. Only an administrator can edit it.');
        }
    }

    private function ensureOwnedCustomer(User $customer): void
    {
        $storeId = storeConfigHelper::storeId();

        if (! $storeId || $customer->store_id === null || (int) $customer->store_id !== (int) $storeId) {
            abort(404);
        }
    }

    private function uploadToPublicCustomers($file): string
    {
        $dir = public_path('customers');

        if (! File::exists($dir)) {
            File::makeDirectory($dir, 0777, true);
        }

        $ext = strtolower($file->getClientOriginalExtension());
        $name = 'customer_' . date('Ymd_His') . '_' . Str::random(10) . '.' . $ext;

        $file->move($dir, $name);

        return 'customers/' . $name;
    }

    private function deletePublicFile(?string $path): void
    {
        if (! $path) {
            return;
        }

        $fullPath = public_path($path);

        if (File::exists($fullPath)) {
            File::delete($fullPath);
        }
    }

    private function generateCode(): string
    {
        do {
            $next = ((int) (User::max('id') ?? 0)) + random_int(1, 9);
            $code = 'CUS-' . str_pad((string) $next, 6, '0', STR_PAD_LEFT);
        } while (User::where('code', $code)->exists());

        return $code;
    }

    private function statusToBool($status): bool
    {
        return in_array($status, ['active', '1', 1, true], true);
    }

    /* =========================================================
       CUSTOMER LEDGER
    ========================================================= */

    public function show(Request $request, User $customer)
    {
        $this->ensureCurrentStoreCustomer($customer);
        $from = $request->get('from_date');
        $to = $request->get('to_date');

        $fromDate = $from ? Carbon::parse($from)->startOfDay() : now()->startOfMonth();
        $toDate = $to ? Carbon::parse($to)->endOfDay() : now()->endOfDay();

        [$currencyWallets, $currencyPreference] = $this->currencyContext($customer, true);

        return view('store-panel::customers.show', compact(
            'customer', 'fromDate', 'toDate', 'currencyWallets', 'currencyPreference'
        ));
    }

    private function currencyContext(User $customer, bool $allWallets): array
    {
        $wallets = $allWallets ? collect() : null;
        $preference = null;

        if (Schema::hasTable('customer_currency_wallets')) {
            $query = DB::table('customer_currency_wallets')
                ->where('customer_id', $customer->id)
                ->orderBy('currency_code');
            $wallets = $allWallets ? $query->get() : $query->first();
        }

        if (Schema::hasTable('customer_currency_preferences')) {
            $preference = DB::table('customer_currency_preferences')
                ->where('customer_id', $customer->id)
                ->first();
        }

        return [$wallets, $preference];
    }

    private function ledgerBase(User $customer, ?string $fromDate, ?string $toDate)
    {
        $sales = DB::table('sales')
            ->where('sales.store_id', storeConfigHelper::storeId())
            ->where('sales.customer_id', $customer->id)
            ->where('sales.status', '!=', 'cancelled')
            ->whereIn('sales.payment_type', ['credit', 'mixed'])
            ->when($fromDate && $toDate, fn ($q) => $q->whereBetween('sales.sale_date', [$fromDate, $toDate]))
            ->selectRaw("
                sales.sale_date as date,
                'sale' as type,
                sales.id as ref_id,
                sales.invoice_no as ref_no,
                sales.total as debit,
                0 as credit,
                CONCAT('Sale Invoice: ', sales.invoice_no) as particulars
            ");

        $payments = DB::table('customer_payments')
            ->leftJoin('sales', 'customer_payments.sale_id', '=', 'sales.id')
            ->where('customer_payments.store_id', storeConfigHelper::storeId())
            ->where('customer_payments.customer_id', $customer->id)
            ->when($fromDate && $toDate, fn ($q) => $q->whereBetween('customer_payments.payment_date', [$fromDate, $toDate]))
            ->selectRaw("
                customer_payments.payment_date as date,
                'payment' as type,
                customer_payments.id as ref_id,
                customer_payments.payment_no as ref_no,
                0 as debit,
                (customer_payments.amount + COALESCE(customer_payments.discount,0)) as credit,
                CONCAT(
                    'Payment: ',
                    customer_payments.payment_no,
                    CASE
                        WHEN sales.invoice_no IS NOT NULL THEN CONCAT(' (INV ', sales.invoice_no, ')')
                        ELSE ''
                    END
                ) as particulars
            ");

        $returns = DB::table('sale_returns')
            ->where('sale_returns.store_id', storeConfigHelper::storeId())
            ->where('sale_returns.customer_id', $customer->id)
            ->where('sale_returns.status', '!=', 'cancelled')
            ->when($fromDate && $toDate, fn ($q) => $q->whereBetween('sale_returns.return_date', [$fromDate, $toDate]))
            ->selectRaw("
                sale_returns.return_date as date,
                'sale_return' as type,
                sale_returns.id as ref_id,
                sale_returns.return_no as ref_no,
                0 as debit,
                sale_returns.total as credit,
                CONCAT('Sale Return: ', sale_returns.return_no) as particulars
            ");

        return $sales->unionAll($payments)->unionAll($returns);
    }

    private function openingDueBefore(User $customer, string $fromDate): float
    {
        $opening = (float) ($customer->opening_balance ?? 0);

        $salesBefore = (float) DB::table('sales')
            ->where('store_id', storeConfigHelper::storeId())
            ->where('customer_id', $customer->id)
            ->where('status', '!=', 'cancelled')
            ->whereIn('payment_type', ['credit', 'mixed'])
            ->whereDate('sale_date', '<', $fromDate)
            ->sum('total');

        $paymentsBefore = (float) DB::table('customer_payments')
            ->where('store_id', storeConfigHelper::storeId())
            ->where('customer_id', $customer->id)
            ->whereDate('payment_date', '<', $fromDate)
            ->selectRaw('COALESCE(SUM(amount + COALESCE(discount,0)),0) as s')
            ->value('s');

        $returnsBefore = (float) DB::table('sale_returns')
            ->where('store_id', storeConfigHelper::storeId())
            ->where('customer_id', $customer->id)
            ->where('status', '!=', 'cancelled')
            ->whereDate('return_date', '<', $fromDate)
            ->sum('total');

        return round($opening + $salesBefore - $paymentsBefore - $returnsBefore, 2);
    }

    public function ledgerFetch(Request $request, User $customer)
    {
        $this->ensureCurrentStoreCustomer($customer);
        $perPage = (int) ($request->get('per_page', 20));
        $perPage = in_array($perPage, [10, 20, 30, 40, 50, 100], true) ? $perPage : 20;

        $page = (int) $request->get('page', 1);
        $page = $page > 0 ? $page : 1;

        $from = $request->get('from_date');
        $to = $request->get('to_date');

        $fromDate = $from ? Carbon::parse($from)->toDateString() : now()->startOfMonth()->toDateString();
        $toDate = $to ? Carbon::parse($to)->toDateString() : now()->toDateString();

        $openingDue = $this->openingDueBefore($customer, $fromDate);

        $baseUnion = $this->ledgerBase($customer, $fromDate, $toDate);

        $ordered = DB::query()->fromSub($baseUnion, 't')
            ->select('t.*')
            ->orderBy('t.date')
            ->orderBy('t.type')
            ->orderBy('t.ref_id');

        $total = (clone $ordered)->count();

        $skip = ($page - 1) * $perPage;

        $rows = (clone $ordered)
            ->offset($skip)
            ->limit($perPage)
            ->get();

        $priorSums = DB::query()->fromSub(
            DB::query()->fromSub($baseUnion, 'x')
                ->select('x.debit', 'x.credit', 'x.date', 'x.type', 'x.ref_id')
                ->orderBy('x.date')
                ->orderBy('x.type')
                ->orderBy('x.ref_id')
                ->offset(0)
                ->limit($skip),
            'y'
        )->selectRaw('COALESCE(SUM(y.debit),0) as d, COALESCE(SUM(y.credit),0) as c')
            ->first();

        $pageOpening = round(
            (float) $openingDue
                + (float) ($priorSums->d ?? 0)
                - (float) ($priorSums->c ?? 0),
            2
        );

        $running = $pageOpening;

        $rows = $rows->map(function ($r) use (&$running) {
            $running = round((float) $running + (float) $r->debit - (float) $r->credit, 2);
            $r->running_balance = $running;

            return $r;
        });

        $items = new \Illuminate\Pagination\LengthAwarePaginator(
            $rows,
            $total,
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => [
                    'from_date' => $fromDate,
                    'to_date' => $toDate,
                    'per_page' => $perPage,
                ],
            ]
        );

        $rowsHtml = view('store-panel::customers.partials.ledger_rows', compact('items', 'pageOpening'))->render();
        $paginationHtml = view('store-panel::customers.partials.ledger_pagination', compact('items'))->render();

        $sum = DB::query()->fromSub($baseUnion, 's')
            ->selectRaw('COALESCE(SUM(s.debit),0) as debit, COALESCE(SUM(s.credit),0) as credit')
            ->first();

        $periodDebit = round((float) ($sum->debit ?? 0), 2);
        $periodCredit = round((float) ($sum->credit ?? 0), 2);
        $closing = round($openingDue + $periodDebit - $periodCredit, 2);

        return response()->json([
            'ok' => true,
            'rows_html' => $rowsHtml,
            'pagination_html' => $paginationHtml,
            'total' => $items->total(),
            'opening' => round($openingDue, 2),
            'debit' => $periodDebit,
            'credit' => $periodCredit,
            'closing' => $closing,
        ]);
    }

    public function ledgerPrint(Request $request, User $customer)
    {
        $this->ensureCurrentStoreCustomer($customer);
        $from = $request->get('from_date');
        $to = $request->get('to_date');

        $fromDate = $from ? Carbon::parse($from)->startOfDay() : now()->startOfMonth();
        $toDate = $to ? Carbon::parse($to)->endOfDay() : now()->endOfDay();

        $fromStr = $fromDate->toDateString();
        $toStr = $toDate->toDateString();

        $opening = $this->openingDueBefore($customer, $fromStr);

        $baseUnion = $this->ledgerBase($customer, $fromStr, $toStr);

        $rows = DB::query()->fromSub($baseUnion, 't')
            ->select('t.*')
            ->orderBy('t.date')
            ->orderBy('t.type')
            ->orderBy('t.ref_id')
            ->get();

        $running = $opening;

        foreach ($rows as $r) {
            $running = round($running + (float) $r->debit - (float) $r->credit, 2);
            $r->running_balance = $running;
        }

        $summaryDebit = round((float) $rows->sum('debit'), 2);
        $summaryCredit = round((float) $rows->sum('credit'), 2);
        $closing = round($opening + $summaryDebit - $summaryCredit, 2);

        return view('store-panel::customers.ledger_print', compact(
            'customer',
            'fromDate',
            'toDate',
            'opening',
            'rows',
            'summaryDebit',
            'summaryCredit',
            'closing'
        ));
    }
}
