<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\RestaurantOrder;
use App\Models\StorePanel\User;
use App\StorePanel\Services\LoyaltyPointService;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class ResturentOrderController extends Controller
{
    public function orderList()
    {
        return view('store-panel::restaurant_orders.index');
    }

    public function fetchOrderList(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        $status = trim((string) $request->get('status', ''));
        $from = $request->get('from_date');
        $to = $request->get('to_date');
        $perPage = (int) ($request->get('per_page', 10) ?: 10);

        $perPage = max(10, min($perPage, 100));

        $items = RestaurantOrder::query()
            ->with(['table:id,name', 'waiter:id,f_name,l_name', 'items:id,restaurant_order_id,product_name,qty,total'])
            ->when($q, function ($qr) use ($q) {
                $qr->where(function ($w) use ($q) {
                    $w->where('order_no', 'like', "%{$q}%")
                        ->orWhere('customer_name', 'like', "%{$q}%")
                        ->orWhere('customer_phone', 'like', "%{$q}%");
                });
            })
            ->when($status, fn($qr) => $qr->where('status', $status))
            ->when($from, fn($qr) => $qr->whereDate('created_at', '>=', $from))
            ->when($to, fn($qr) => $qr->whereDate('created_at', '<=', $to))
            ->latest('id')
            ->paginate($perPage)
            ->appends([
                'q' => $q,
                'status' => $status,
                'from_date' => $from,
                'to_date' => $to,
                'per_page' => $perPage,
            ]);

        return response()->json([
            'ok' => true,
            'rows_html' => view('store-panel::restaurant_orders.partials.rows', compact('items'))->render(),
            'pagination_html' => view('store-panel::restaurant_orders.partials.pagination', compact('items'))->render(),
            'total' => $items->total(),
        ]);
    }

    public function deleteOrder(RestaurantOrder $order)
    {
        if ($order->status === 'paid') {
            return response()->json([
                'ok' => false,
                'message' => 'Paid order cannot be cancelled.',
            ], 422);
        }

        return DB::transaction(function () use ($order) {
            $order = RestaurantOrder::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $redeemed = max(0, (float) ($order->point_redeemed ?? 0));

            if ($order->customer_id && $redeemed > 0) {
                $customer = User::query()->whereKey($order->customer_id)->lockForUpdate()->first();
                if ($customer) {
                    LoyaltyPointService::credit(
                        $customer,
                        $redeemed,
                        $order->order_no,
                        'restaurant_cancel_redeem_refund',
                        ['restaurant_order_id' => $order->id],
                        'admin_adjustment'
                    );
                }
            }

            $tableId = $order->restaurant_table_id;
            $order->update([
                'status' => 'cancelled',
                'point_redeemed' => 0,
                'point_discount_amount' => 0,
            ]);

            if ($tableId) {
                $amount = RestaurantOrder::query()
                    ->where('restaurant_table_id', $tableId)
                    ->whereNotIn('status', ['paid', 'cancelled'])
                    ->sum('due_amount');

                \App\Models\StorePanel\RestaurantTable::query()->whereKey($tableId)->update([
                    'running_amount' => $amount,
                    'status' => $amount > 0 ? 'occupied' : 'available',
                ]);
            }

            return response()->json([
                'ok' => true,
                'message' => 'Restaurant order cancelled successfully.',
            ]);
        });
    }

    public function print(RestaurantOrder $order)
    {
        return view('store-panel::restaurant_pos.print', [
            'order' => $order->load(['items', 'table', 'waiter']),
        ]);
    }
}
