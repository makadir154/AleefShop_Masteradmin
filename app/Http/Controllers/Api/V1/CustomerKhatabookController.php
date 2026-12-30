<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CustomerKhatabookController extends Controller
{
    /**
     * Digital ledger (Khatabook): vendor-wise credit accounts for the authenticated customer.
     * Balances are read from the customer's own accounts only; nothing accepts a user id.
     */
    public function index(Request $request)
    {
        app(\App\Services\CustomerFeatureAccess::class)->assertEnabled($request, 'customer.khatabook');

        if (! Schema::hasTable('customer_khatabook_accounts')) {
            return response()->json([
                'available' => false,
                'accounts' => [],
                'summary' => ['accounts' => 0, 'total_due' => 0.0, 'total_credit_limit' => 0.0, 'total_available' => 0.0],
            ]);
        }

        $userId = (int) $request->user()->id;
        $accounts = DB::table('customer_khatabook_accounts')
            ->where('user_id', $userId)->orderByDesc('last_entry_at')->orderByDesc('id')->limit(200)->get();

        $storeIds = $accounts->pluck('store_id')->unique()->values()->all();
        $stores = (Schema::hasTable('stores') && $storeIds !== [])
            ? DB::table('stores')->whereIn('id', $storeIds)->get(['id', 'name', 'logo', 'phone'])->keyBy('id')
            : collect();

        $entryCounts = (Schema::hasTable('customer_khatabook_entries') && $accounts->isNotEmpty())
            ? DB::table('customer_khatabook_entries')->where('user_id', $userId)->whereIn('account_id', $accounts->pluck('id')->all())
                ->selectRaw('account_id, COUNT(*) as c')->groupBy('account_id')->pluck('c', 'account_id')
            : collect();

        $summary = ['accounts' => $accounts->count(), 'total_due' => 0.0, 'total_credit_limit' => 0.0, 'total_available' => 0.0];
        $items = $accounts->map(static function ($row) use ($stores, $entryCounts, &$summary): array {
            $store = $stores->get($row->store_id);
            $balance = (float) $row->balance;
            $limit = (float) $row->credit_limit;
            $summary['total_due'] += $balance;
            $summary['total_credit_limit'] += $limit;
            $summary['total_available'] += max($limit - $balance, 0);

            return [
                'id' => (int) $row->id,
                'store' => [
                    'id' => (int) $row->store_id,
                    'name' => $store->name ?? ('Store #' . $row->store_id),
                    'logo' => $store->logo ?? null,
                    'phone' => $store->phone ?? null,
                ],
                'currency_code' => $row->currency_code,
                'currency_symbol' => $row->currency_symbol,
                'credit_limit' => $limit,
                'balance' => $balance,
                'available_credit' => max($limit - $balance, 0),
                'status' => $row->status,
                'last_entry_at' => $row->last_entry_at,
                'entries_count' => (int) ($entryCounts[$row->id] ?? 0),
            ];
        })->values()->all();

        return response()->json([
            'available' => true,
            'accounts' => $items,
            'summary' => $summary,
        ], 200);
    }

    /**
     * Vendor statement with opening/closing balance and paginated ledger entries.
     */
    public function statement(Request $request, int $account)
    {
        app(\App\Services\CustomerFeatureAccess::class)->assertEnabled($request, 'customer.khatabook');

        abort_unless(Schema::hasTable('customer_khatabook_accounts') && Schema::hasTable('customer_khatabook_entries'), 503, 'Khatabook storage is not installed.');

        $userId = (int) $request->user()->id;
        $row = DB::table('customer_khatabook_accounts')->where('id', $account)->where('user_id', $userId)->first();
        abort_unless($row !== null, 404, 'Ledger account not found.');

        $entryQuery = DB::table('customer_khatabook_entries')->where('account_id', $row->id)->where('user_id', $userId);
        $from = $request->input('from');
        $to = $request->input('to');
        if ($from) {
            $entryQuery->whereDate('entry_date', '>=', $from);
        }
        if ($to) {
            $entryQuery->whereDate('entry_date', '<=', $to);
        }

        $all = $entryQuery->orderBy('entry_date')->orderBy('id')->limit(2000)->get();
        $total = $all->count();
        $perPage = min(max((int) $request->input('per_page', 20), 1), 100);
        $page = max((int) $request->input('page', 1), 1);
        $desc = $all->reverse()->values();
        $pageRows = $desc->slice(($page - 1) * $perPage, $perPage)->values();

        $oldestAscIndex = $total - (($page - 1) * $perPage) - $pageRows->count();
        $opening = $oldestAscIndex > 0 ? (float) ($all->get($oldestAscIndex - 1)->balance_after ?? 0) : 0.0;

        $store = Schema::hasTable('stores') ? DB::table('stores')->where('id', $row->store_id)->first(['id', 'name', 'logo', 'phone']) : null;

        $periodCredit = 0.0;
        $periodPaid = 0.0;
        foreach ($all as $entry) {
            if ($entry->entry_type === 'payment') {
                $periodPaid += (float) $entry->amount;
            } elseif ($entry->entry_type === 'credit') {
                $periodCredit += (float) $entry->amount;
            }
        }

        return response()->json([
            'available' => true,
            'account' => [
                'id' => (int) $row->id,
                'store' => [
                    'id' => (int) $row->store_id,
                    'name' => $store->name ?? ('Store #' . $row->store_id),
                    'logo' => $store->logo ?? null,
                    'phone' => $store->phone ?? null,
                ],
                'currency_code' => $row->currency_code,
                'currency_symbol' => $row->currency_symbol,
                'credit_limit' => (float) $row->credit_limit,
                'balance' => (float) $row->balance,
                'available_credit' => max((float) $row->credit_limit - (float) $row->balance, 0),
                'status' => $row->status,
            ],
            'opening_balance' => $opening,
            'closing_balance' => (float) $row->balance,
            'total_credit' => $periodCredit,
            'total_paid' => $periodPaid,
            'entries' => $pageRows->map(static fn ($entry): array => [
                'id' => (int) $entry->id,
                'entry_type' => $entry->entry_type,
                'amount' => (float) $entry->amount,
                'balance_after' => (float) $entry->balance_after,
                'payment_method' => $entry->payment_method,
                'reference' => $entry->reference,
                'note' => $entry->note,
                'entry_date' => $entry->entry_date ?? $entry->created_at,
                'created_at' => $entry->created_at,
            ])->all(),
            'total_size' => $total,
            'page' => $page,
            'per_page' => $perPage,
        ], 200);
    }
}
