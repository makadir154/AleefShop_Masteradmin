<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CustomerVendorSubscriptionController extends Controller
{
    /**
     * Vendor-wise subscription plans owned by the authenticated customer: expiry, renewal/due
     * state and payment history. Totals are scoped to the customer only.
     */
    public function index(Request $request)
    {
        app(\App\Services\CustomerFeatureAccess::class)->assertEnabled($request, 'customer.vendor_subscriptions');

        if (! Schema::hasTable('customer_vendor_subscriptions')) {
            return response()->json([
                'available' => false,
                'subscriptions' => [],
                'summary' => ['total' => 0, 'active' => 0, 'due' => 0, 'expired' => 0, 'due_amount' => 0.0, 'total_paid' => 0.0],
            ]);
        }

        $userId = (int) $request->user()->id;
        $subscriptions = DB::table('customer_vendor_subscriptions')
            ->where('user_id', $userId)->orderByDesc('id')->limit(100)->get();

        $storeIds = $subscriptions->pluck('store_id')->unique()->values()->all();
        $stores = (Schema::hasTable('stores') && $storeIds !== [])
            ? DB::table('stores')->whereIn('id', $storeIds)->get(['id', 'name', 'logo', 'phone'])->keyBy('id')
            : collect();

        $subscriptionIds = $subscriptions->pluck('id')->all();
        $payments = (Schema::hasTable('customer_vendor_subscription_payments') && $subscriptionIds !== [])
            ? DB::table('customer_vendor_subscription_payments')->where('user_id', $userId)
                ->whereIn('subscription_id', $subscriptionIds)->orderByDesc('paid_at')->orderByDesc('id')->limit(500)->get()->groupBy('subscription_id')
            : collect();

        $now = now();
        $summary = ['total' => $subscriptions->count(), 'active' => 0, 'due' => 0, 'expired' => 0, 'due_amount' => 0.0, 'total_paid' => 0.0];

        $items = $subscriptions->map(static function ($row) use ($stores, $payments, $now, &$summary): array {
            $store = $stores->get($row->store_id);
            $expired = $row->expires_at !== null && strtotime((string) $row->expires_at) < $now->getTimestamp();
            $status = $expired && $row->status === 'active' ? 'expired' : $row->status;
            $dueAmount = (float) $row->due_amount;
            $isDue = $dueAmount > 0 || ($row->next_due_at !== null && strtotime((string) $row->next_due_at) < $now->getTimestamp() && $status === 'active');

            if ($status === 'active') {
                $summary['active']++;
            }
            if ($status === 'expired') {
                $summary['expired']++;
            }
            if ($isDue) {
                $summary['due']++;
            }
            $summary['due_amount'] += $dueAmount;

            $rows = $payments->get($row->id, collect());
            foreach ($rows as $payment) {
                $summary['total_paid'] += (float) $payment->amount;
            }

            return [
                'id' => (int) $row->id,
                'store' => [
                    'id' => (int) $row->store_id,
                    'name' => $store->name ?? ('Store #' . $row->store_id),
                    'logo' => $store->logo ?? null,
                    'phone' => $store->phone ?? null,
                ],
                'plan_name' => $row->plan_name,
                'amount' => (float) $row->amount,
                'currency_code' => $row->currency_code,
                'currency_symbol' => $row->currency_symbol,
                'billing_cycle' => $row->billing_cycle,
                'status' => $status,
                'starts_at' => $row->starts_at,
                'expires_at' => $row->expires_at,
                'next_due_at' => $row->next_due_at,
                'due_amount' => $dueAmount,
                'is_due' => $isDue,
                'days_left' => $row->expires_at ? (int) floor((strtotime((string) $row->expires_at) - $now->getTimestamp()) / 86400) : null,
                'cancelled_at' => $row->cancelled_at,
                'payments' => $rows->map(static fn ($payment): array => [
                    'id' => (int) $payment->id,
                    'amount' => (float) $payment->amount,
                    'currency_code' => $payment->currency_code,
                    'payment_method' => $payment->payment_method,
                    'status' => $payment->status,
                    'reference' => $payment->reference,
                    'note' => $payment->note,
                    'paid_at' => $payment->paid_at ?? $payment->created_at,
                ])->values()->all(),
            ];
        })->values()->all();

        return response()->json([
            'available' => true,
            'subscriptions' => $items,
            'summary' => $summary,
        ], 200);
    }
}
