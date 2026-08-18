<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\Order;
use App\Models\StorePanel\Sale;
use App\StorePanel\Services\StoreActivityService;
use Illuminate\Http\Request;

class OnlineOrderController extends Controller
{
    public function index(Request $request)
    {
        $storeId = $this->currentStoreId();
        $q = trim((string) $request->get('q', ''));
        $status = trim((string) $request->get('status', ''));

        $orders = Order::query()
            ->with(['customer:id,f_name,l_name,phone,email'])
            ->where('store_id', $storeId)
            ->when($q, function ($query) use ($q) {
                $query->where(function ($where) use ($q) {
                    $where->where('id', $q)
                        ->orWhere('transaction_reference', 'like', "%{$q}%")
                        ->orWhereHas('customer', fn ($c) => $c->where('phone', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%"));
                });
            })
            ->when($status, fn ($query) => $query->where('order_status', $status))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        $converted = Sale::query()
            ->whereNotNull('online_order_id')
            ->whereIn('online_order_id', $orders->pluck('id'))
            ->pluck('id', 'online_order_id');

        return view('store-panel::online_orders.index', compact('orders', 'converted', 'q', 'status'));
    }

    public function show(Order $order)
    {
        $this->ensureOwnOrder($order);
        $order->load(['customer', 'details.item', 'payments']);
        $sale = Sale::query()->where('online_order_id', $order->id)->first();

        return view('store-panel::online_orders.show', compact('order', 'sale'));
    }

    public function sale(Order $order)
    {
        $this->ensureOwnOrder($order);
        abort_if(in_array($order->order_status, ['canceled', 'cancelled', 'refunded', 'failed'], true), 422, 'Cancelled/refunded/failed order cannot be converted to sale.');

        $sale = Sale::query()->where('online_order_id', $order->id)->first();
        if ($sale) {
            return redirect()->route('store-panel.sales.show', $sale);
        }

        StoreActivityService::log('online_order_opened_for_sale', 'sales', 'Online order #'.$order->id.' opened in POS.', [], (int) $order->id, 'ORDER-'.$order->id);

        return redirect()->route('store-panel.pos.index', ['core_order' => $order->id]);
    }

    private function ensureOwnOrder(Order $order): void
    {
        abort_unless((int) $order->store_id === $this->currentStoreId(), 404);
    }
}
