<?php

namespace App\Http\Controllers\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;
use App\Models\StorePanel\DeliveryMan;
use App\Models\StorePanel\EcommerceOrder;
use App\StorePanel\Services\StoreDocumentNumberService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class EcommerceDeliveryAssignmentController extends Controller
{
    private array $deliveryStatuses = [
        'pending',
        'ready',
        'shipped',
        'delivered',
        'failed',
        'returned',
    ];

    public function index()
    {
        $deliveryMen = $this->deliveryMen();

        return view('store-panel::ecommerce.delivery_assignments.index', compact('deliveryMen'));
    }

    public function fetch(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        $deliveryStatus = $request->get('delivery_status');

        $query = EcommerceOrder::query();

        if (Schema::hasColumn('ecommerce_orders', 'delivery_status') && $deliveryStatus !== null && $deliveryStatus !== '') {
            $query->where('delivery_status', $deliveryStatus);
        }

        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                foreach (['order_no', 'customer_name', 'customer_phone', 'customer_email', 'tracking_no'] as $column) {
                    if (Schema::hasColumn('ecommerce_orders', $column)) {
                        $w->orWhere($column, 'like', "%{$q}%");
                    }
                }
            });
        }

        if (Schema::hasColumn('ecommerce_orders', 'order_status')) {
            $query->whereNotIn('order_status', ['cancelled', 'returned']);
        }

        $items = $query
            ->latest('id')
            ->paginate(12)
            ->appends($request->query());

        $deliveryMen = $this->deliveryMen();

        return response()->json([
            'ok' => true,
            'rows_html' => view('store-panel::ecommerce.delivery_assignments.partials.rows', compact('items', 'deliveryMen'))->render(),
            'pagination_html' => view('store-panel::ecommerce.delivery_assignments.partials.pagination', compact('items'))->render(),
            'total' => $items->total(),
        ]);
    }

    public function assign(Request $request, EcommerceOrder $order)
    {
        $data = $request->validate([
            'delivery_man_id' => ['nullable', 'integer', 'exists:delivery_men,id'],
            'delivery_status' => ['nullable', Rule::in($this->deliveryStatuses)],
            'tracking_no' => ['nullable', 'string', 'max:120'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $deliveryStatus = $data['delivery_status'] ?? 'shipped';
        $deliveryManId = !empty($data['delivery_man_id']) ? (int) $data['delivery_man_id'] : null;
        $trackingNo = trim((string) ($data['tracking_no'] ?? ''));
        $note = $data['note'] ?? null;

        return DB::transaction(function () use ($order, $deliveryStatus, $deliveryManId, $trackingNo, $note) {
            $oldDeliveryManId = $this->orderDeliveryManId($order);

            if ($trackingNo === '') {
                $trackingNo = $this->existingOrderTrackingNo($order) ?: $this->generateTrackingNo($order);
            }

            $orderPayload = $this->onlyExistingColumns('ecommerce_orders', [
                'delivery_man_id' => $deliveryManId,
                'assigned_delivery_man_id' => $deliveryManId,
                'delivery_status' => $deliveryStatus,
                'tracking_no' => $trackingNo,
                'delivery_note' => $note,
                'delivery_assigned_at' => now(),
                'delivery_assigned_by' => \App\StorePanel\Helpers\storeConfigHelper::actorId(),
                'delivered_at' => $deliveryStatus === 'delivered' ? now() : null,
            ]);

            if (!empty($orderPayload)) {
                $orderPayload['updated_at'] = now();
                DB::table('ecommerce_orders')->where('id', $order->id)->update($orderPayload);
            }

            $this->upsertShipment($order, $deliveryStatus, $deliveryManId, $trackingNo, $note);
            $this->refreshDeliveryManCounters(array_filter([$oldDeliveryManId, $deliveryManId]));

            return response()->json([
                'ok' => true,
                'message' => 'Delivery assignment saved successfully.',
                'delivery_status' => $deliveryStatus,
                'delivery_man_id' => $deliveryManId,
                'tracking_no' => $trackingNo,
            ]);
        });
    }

    public function deliveryMenSearch(Request $request)
    {
        $q = strtolower(trim((string) $request->get('q', '')));

        $items = $this->deliveryMen()
            ->filter(function ($dm) use ($q) {
                if ($q === '') {
                    return true;
                }

                $haystack = strtolower(trim(
                    ($dm->f_name ?? '') . ' ' .
                    ($dm->l_name ?? '') . ' ' .
                    ($dm->phone ?? '') . ' ' .
                    ($dm->email ?? '')
                ));

                return str_contains($haystack, $q);
            })
            ->take(30)
            ->values()
            ->map(fn ($dm) => [
                'id' => $dm->id,
                'name' => $this->deliveryManName($dm),
                'phone' => $dm->phone,
                'email' => $dm->email,
                'current_orders' => (int) ($dm->current_orders ?? 0),
            ]);

        return response()->json(['ok' => true, 'items' => $items]);
    }

    private function upsertShipment(EcommerceOrder $order, string $deliveryStatus, ?int $deliveryManId, string $trackingNo, ?string $note): void
    {
        if (!Schema::hasTable('ecommerce_shipments')) {
            return;
        }

        $orderColumn = Schema::hasColumn('ecommerce_shipments', 'ecommerce_order_id')
            ? 'ecommerce_order_id'
            : (Schema::hasColumn('ecommerce_shipments', 'order_id') ? 'order_id' : null);

        if (!$orderColumn) {
            return;
        }

        $existing = DB::table('ecommerce_shipments')
            ->where($orderColumn, $order->id)
            ->first();

        $payload = $this->onlyExistingColumns('ecommerce_shipments', [
            'store_id' => $order->store_id ?? null,
            'ecommerce_order_id' => $order->id,
            'order_id' => $order->id,
            'shipment_no' => $existing->shipment_no ?? $this->generateShipmentNo($order),
            'courier_name' => 'Own Delivery',
            'tracking_no' => $trackingNo,
            'status' => $deliveryStatus,
            'delivery_status' => $deliveryStatus,
            'delivery_man_id' => $deliveryManId,
            'assigned_delivery_man_id' => $deliveryManId,
            'note' => $note,
            'delivery_note' => $note,
            'assigned_by' => \App\StorePanel\Helpers\storeConfigHelper::actorId(),
            'assigned_at' => now(),
            'shipped_date' => in_array($deliveryStatus, ['shipped', 'delivered'], true) ? now()->toDateString() : null,
            'delivered_date' => $deliveryStatus === 'delivered' ? now()->toDateString() : null,
        ]);

        $payload['updated_at'] = now();

        if ($existing) {
            DB::table('ecommerce_shipments')->where('id', $existing->id)->update($payload);
            return;
        }

        $payload['created_at'] = now();
        DB::table('ecommerce_shipments')->insert($payload);
    }

    private function deliveryMen()
    {
        if (!class_exists(DeliveryMan::class) || !Schema::hasTable('delivery_men')) {
            return collect();
        }

        return DeliveryMan::query()
            ->when(Schema::hasColumn('delivery_men', 'status'), fn ($q) => $q->where('status', 1))
            ->when(Schema::hasColumn('delivery_men', 'active'), fn ($q) => $q->where('active', 1))
            ->when(Schema::hasColumn('delivery_men', 'store_id') && $this->currentStoreId(), function ($q) {
                $storeId = $this->currentStoreId();
                $q->where(function ($w) use ($storeId) {
                    $w->where('store_id', $storeId)->orWhereNull('store_id');
                });
            })
            ->orderBy(Schema::hasColumn('delivery_men', 'f_name') ? 'f_name' : 'id')
            ->get();
    }

    private function currentStoreId(): ?int
    {
        foreach ([
            'App\\Helpers\\storeConfigHelper',
            'App\\Helpers\\StoreConfigHelper',
        ] as $class) {
            if (class_exists($class) && method_exists($class, 'storeId')) {
                return $class::storeId() ? (int) $class::storeId() : null;
            }
        }

        return null;
    }

    private function orderDeliveryManId(EcommerceOrder $order): ?int
    {
        foreach (['delivery_man_id', 'assigned_delivery_man_id'] as $column) {
            if (Schema::hasColumn('ecommerce_orders', $column) && !empty($order->{$column})) {
                return (int) $order->{$column};
            }
        }

        return null;
    }

    private function existingOrderTrackingNo(EcommerceOrder $order): ?string
    {
        if (Schema::hasColumn('ecommerce_orders', 'tracking_no') && !empty($order->tracking_no)) {
            return (string) $order->tracking_no;
        }

        if (Schema::hasTable('ecommerce_shipments')) {
            $orderColumn = Schema::hasColumn('ecommerce_shipments', 'ecommerce_order_id')
                ? 'ecommerce_order_id'
                : (Schema::hasColumn('ecommerce_shipments', 'order_id') ? 'order_id' : null);

            if ($orderColumn && Schema::hasColumn('ecommerce_shipments', 'tracking_no')) {
                $tracking = DB::table('ecommerce_shipments')->where($orderColumn, $order->id)->value('tracking_no');
                return $tracking ? (string) $tracking : null;
            }
        }

        return null;
    }

    private function generateTrackingNo(EcommerceOrder $order): string
    {
        $base = $order->order_no ?: ('ORD-' . $order->id);
        return 'TRK-' . preg_replace('/[^A-Za-z0-9\-]/', '', (string) $base);
    }

    private function generateShipmentNo(EcommerceOrder $order): string
    {
        return StoreDocumentNumberService::next(
            channel: 'SHP',
            targetTable: 'ecommerce_shipments',
            targetColumn: 'shipment_no',
            storeId: (int) ($order->store_id ?: storeConfigHelper::storeId())
        );
    }

    private function refreshDeliveryManCounters(array $deliveryManIds): void
    {
        if (!Schema::hasTable('delivery_men') || !Schema::hasColumn('delivery_men', 'current_orders')) {
            return;
        }

        $deliveryManIds = collect($deliveryManIds)->filter()->unique()->values();

        foreach ($deliveryManIds as $deliveryManId) {
            $count = 0;

            if (Schema::hasColumn('ecommerce_orders', 'delivery_man_id')) {
                $query = DB::table('ecommerce_orders')->where('delivery_man_id', $deliveryManId);
                if (Schema::hasColumn('ecommerce_orders', 'delivery_status')) {
                    $query->whereNotIn('delivery_status', ['delivered', 'failed', 'returned']);
                }
                $count += $query->count();
            }

            DB::table('delivery_men')->where('id', $deliveryManId)->update([
                'current_orders' => $count,
                'updated_at' => now(),
            ]);
        }
    }

    private function onlyExistingColumns(string $table, array $data): array
    {
        if (!Schema::hasTable($table)) {
            return [];
        }

        return collect($data)
            ->filter(fn ($value, $key) => Schema::hasColumn($table, $key))
            ->all();
    }

    private function deliveryManName($dm): string
    {
        $name = trim(($dm->f_name ?? '') . ' ' . ($dm->l_name ?? ''));

        return $name !== '' ? $name : 'Delivery Man #' . $dm->id;
    }
}
