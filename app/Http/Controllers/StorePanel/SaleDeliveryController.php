<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\Order;
use App\Models\StorePanel\DeliveryMan;
use App\Models\StorePanel\Sale;
use App\StorePanel\Helpers\storeConfigHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class SaleDeliveryController extends Controller
{
    public function index(Request $request)
    {
        $storeId = (int) storeConfigHelper::storeId();
        abort_if(!$storeId, 403, 'No store selected.');

        $q = trim((string) $request->get('q', ''));
        $status = trim((string) $request->get('status', ''));
        $type = trim((string) $request->get('type', ''));
        $deliveryManId = (int) $request->get('delivery_man_id', 0);

        $query = Sale::query()
            ->with(['customer', 'deliveryMan'])
            ->where('store_id', $storeId)
            ->whereIn('order_type', ['home_delivery', 'online_delivery'])
            ->when($status !== '', fn ($qr) => $qr->where('delivery_status', $status))
            ->when(in_array($type, ['home_delivery', 'online_delivery'], true), fn ($qr) => $qr->where('order_type', $type))
            ->when($deliveryManId > 0, fn ($qr) => $qr->where('delivery_man_id', $deliveryManId))
            ->when($q !== '', function ($qr) use ($q) {
                $qr->where(function ($w) use ($q) {
                    $w->where('invoice_no', 'like', "%{$q}%")
                        ->orWhere('delivery_customer_name', 'like', "%{$q}%")
                        ->orWhere('delivery_phone', 'like', "%{$q}%")
                        ->orWhere('delivery_address', 'like', "%{$q}%")
                        ->orWhere('delivery_area', 'like', "%{$q}%")
                        ->orWhereHas('customer', function ($c) use ($q) {
                            $c->where('name', 'like', "%{$q}%")
                                ->orWhere('f_name', 'like', "%{$q}%")
                                ->orWhere('l_name', 'like', "%{$q}%")
                                ->orWhere('phone', 'like', "%{$q}%");
                        });
                });
            })
            ->latest('id');

        $deliveries = $query->paginate(25)->withQueryString();

        $deliveryMen = DeliveryMan::query()
            ->where('store_id', $storeId)
            ->where('status', 1)
            ->where('active', 1)
            ->where('application_status', 'approved')
            ->orderBy('f_name')
            ->get(['id', 'f_name', 'l_name', 'phone', 'current_orders']);

        $summaryBase = Sale::query()
            ->where('store_id', $storeId)
            ->whereIn('order_type', ['home_delivery', 'online_delivery']);

        $summary = [
            'pending' => (clone $summaryBase)->whereIn('delivery_status', ['pending', 'ready'])->count(),
            'out_for_delivery' => (clone $summaryBase)->where('delivery_status', 'out_for_delivery')->count(),
            'delivered' => (clone $summaryBase)->where('delivery_status', 'delivered')->count(),
            'online' => (clone $summaryBase)->where('order_type', 'online_delivery')->count(),
        ];

        return view('store-panel::delivery_orders.index', compact(
            'deliveries', 'deliveryMen', 'summary', 'q', 'status', 'type', 'deliveryManId'
        ));
    }

    public function assign(Request $request, Sale $sale)
    {
        $this->authorizeSale($sale);
        $storeId = (int) storeConfigHelper::storeId();

        $data = $request->validate([
            'delivery_man_id' => [
                'nullable',
                Rule::exists('delivery_men', 'id')->where(fn ($q) => $q->where('store_id', $storeId)
                    ->where('status', 1)->where('active', 1)->where('application_status', 'approved')),
            ],
        ]);

        $oldId = (int) ($sale->delivery_man_id ?? 0);
        $newId = !empty($data['delivery_man_id']) ? (int) $data['delivery_man_id'] : null;

        $sale->update([
            'delivery_man_id' => $newId,
            'delivery_assigned_at' => $newId ? now() : null,
        ]);

        $this->syncOnlineOrder($sale);
        $this->syncCurrentOrders(array_filter([$oldId, $newId]));

        return back()->with('success', $newId ? 'Delivery man assigned.' : 'Delivery man unassigned.');
    }

    public function updateStatus(Request $request, Sale $sale)
    {
        $this->authorizeSale($sale);

        $data = $request->validate([
            'delivery_status' => ['required', Rule::in(['pending', 'ready', 'out_for_delivery', 'delivered', 'failed', 'cancelled'])],
        ]);

        $status = $data['delivery_status'];
        $sale->update([
            'delivery_status' => $status,
            'delivered_at' => $status === 'delivered' ? now() : null,
        ]);

        $this->syncOnlineOrder($sale);
        if ($sale->delivery_man_id) {
            $this->syncCurrentOrders([(int) $sale->delivery_man_id]);
        }

        return back()->with('success', 'Delivery status updated.');
    }

    private function authorizeSale(Sale $sale): void
    {
        abort_unless((int) $sale->store_id === (int) storeConfigHelper::storeId(), 404);
        abort_unless(in_array((string) $sale->order_type, ['home_delivery', 'online_delivery'], true), 404);
    }

    private function syncOnlineOrder(Sale $sale): void
    {
        if (!$sale->online_order_id || !Schema::hasTable('orders')) {
            return;
        }

        $updates = [];
        if (Schema::hasColumn('orders', 'assigned_delivery_man_id')) {
            $updates['assigned_delivery_man_id'] = $sale->delivery_man_id;
        } elseif (Schema::hasColumn('orders', 'delivery_man_id')) {
            $updates['delivery_man_id'] = $sale->delivery_man_id;
        }
        if (Schema::hasColumn('orders', 'delivery_status')) {
            $updates['delivery_status'] = $sale->delivery_status;
        }
        if (Schema::hasColumn('orders', 'delivery_assigned_at')) {
            $updates['delivery_assigned_at'] = $sale->delivery_assigned_at;
        }

        if ($updates) {
            Order::withoutGlobalScopes()->whereKey($sale->online_order_id)->update($updates);
        }
    }

    private function syncCurrentOrders(array $ids): void
    {
        foreach (array_unique(array_map('intval', $ids)) as $id) {
            if ($id <= 0) continue;
            $count = Sale::query()
                ->where('store_id', (int) storeConfigHelper::storeId())
                ->where('delivery_man_id', $id)
                ->whereIn('order_type', ['home_delivery', 'online_delivery'])
                ->whereIn('delivery_status', ['pending', 'ready', 'out_for_delivery'])
                ->count();
            DeliveryMan::query()->whereKey($id)->update(['current_orders' => $count]);
        }
    }
}
