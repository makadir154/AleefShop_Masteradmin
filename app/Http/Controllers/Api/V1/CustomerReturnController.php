<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CustomerReturnController extends Controller
{
    /**
     * Returns, exchanges and refunds for the authenticated customer: refund timeline per
     * request plus summary amounts (the refund ledger). Reads only the customer's own rows.
     */
    public function index(Request $request)
    {
        app(\App\Services\CustomerFeatureAccess::class)->assertEnabled($request, 'customer.returns');

        if (! Schema::hasTable('refunds')) {
            return response()->json([
                'available' => false,
                'returns' => [],
                'summary' => ['total' => 0, 'pending' => 0, 'approved' => 0, 'refunded' => 0, 'rejected' => 0, 'amount_requested' => 0.0, 'amount_refunded' => 0.0],
            ]);
        }

        $userId = (int) $request->user()->id;
        $status = strtolower((string) $request->input('status', 'all'));

        $base = DB::table('refunds')->where('user_id', $userId);
        $rows = (clone $base)->orderByDesc('created_at')->orderByDesc('id')->get();

        $summary = ['total' => $rows->count(), 'pending' => 0, 'approved' => 0, 'refunded' => 0, 'rejected' => 0, 'amount_requested' => 0.0, 'amount_refunded' => 0.0];
        $normalized = $rows->map(static function ($row) use (&$summary): array {
            $raw = strtolower((string) $row->refund_status);
            $statusKey = match (true) {
                in_array($raw, ['refunded', 'completed', 'settled'], true) => 'refunded',
                in_array($raw, ['rejected', 'declined', 'canceled', 'cancelled'], true) => 'rejected',
                in_array($raw, ['approved', 'accepted'], true) => 'approved',
                default => 'pending',
            };
            $summary[$statusKey]++;
            $summary['amount_requested'] += (float) $row->refund_amount;
            if ($statusKey === 'refunded') {
                $summary['amount_refunded'] += (float) $row->refund_amount;
            }

            $timeline = [['step' => 'requested', 'done' => true, 'current' => $statusKey === 'pending', 'at' => $row->created_at]];
            if ($statusKey !== 'rejected') {
                $timeline[] = ['step' => 'approved', 'done' => in_array($statusKey, ['approved', 'refunded'], true), 'current' => $statusKey === 'approved', 'at' => in_array($statusKey, ['approved', 'refunded'], true) ? $row->updated_at : null];
                $timeline[] = ['step' => 'refunded', 'done' => $statusKey === 'refunded', 'current' => $statusKey === 'refunded', 'at' => $statusKey === 'refunded' ? $row->updated_at : null];
            } else {
                $timeline[] = ['step' => 'rejected', 'done' => true, 'current' => true, 'at' => $row->updated_at];
            }

            $image = $row->image ?? null;
            if (is_string($image)) {
                $decoded = json_decode($image, true);
                $image = is_array($decoded) ? $decoded : array_filter(array_map('trim', explode(',', $image)));
            }

            return [
                'id' => (int) $row->id,
                'order_id' => (int) $row->order_id,
                'order_status' => $row->order_status,
                'refund_status' => $raw,
                'status' => $statusKey,
                'refund_amount' => (float) $row->refund_amount,
                'refund_method' => $row->refund_method,
                'customer_reason' => $row->customer_reason,
                'customer_note' => $row->customer_note,
                'admin_note' => $row->admin_note,
                'images' => is_array($image) ? array_values($image) : [],
                'requested_at' => $row->created_at,
                'updated_at' => $row->updated_at,
                'decided_at' => in_array($statusKey, ['approved', 'refunded', 'rejected'], true) ? $row->updated_at : null,
                'timeline' => $timeline,
            ];
        });

        if (in_array($status, ['pending', 'approved', 'refunded', 'rejected'], true)) {
            $normalized = $normalized->where('status', $status);
        }

        $orderIds = $normalized->pluck('order_id')->unique()->values()->all();
        $orders = (Schema::hasTable('orders') && $orderIds !== [])
            ? DB::table('orders')->whereIn('id', $orderIds)->get(['id', 'order_amount', 'order_status', 'created_at'])->keyBy('id')
            : collect();

        $perPage = min(max((int) $request->input('per_page', 10), 1), 50);
        $page = max((int) $request->input('page', 1), 1);
        $total = $normalized->count();
        $items = $normalized->forPage($page, $perPage)->values()->map(static function (array $row) use ($orders): array {
            $order = $orders->get($row['order_id']);
            $row['order'] = $order ? ['id' => (int) $order->id, 'order_amount' => (float) $order->order_amount, 'order_status' => $order->order_status, 'created_at' => $order->created_at] : null;
            return $row;
        })->all();

        return response()->json([
            'available' => true,
            'summary' => $summary,
            'returns' => $items,
            'total_size' => $total,
            'page' => $page,
            'per_page' => $perPage,
        ], 200);
    }
}
