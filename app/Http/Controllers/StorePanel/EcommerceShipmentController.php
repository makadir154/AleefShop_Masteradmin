<?php

namespace App\Http\Controllers\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;
use App\Http\Controllers\StorePanel\Controller;
use App\Models\StorePanel\EcommerceOrder;
use App\Models\StorePanel\EcommerceShipment;
use App\StorePanel\Services\StoreDocumentNumberService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class EcommerceShipmentController extends Controller
{
    public function index()
    {
        return view('store-panel::ecommerce.shipments.index');
    }

    public function fetch(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        $status = trim((string) $request->get('status', ''));

        $items = EcommerceShipment::query()
            ->leftJoin('orders', 'ecommerce_shipments.order_id', '=', 'orders.id')
            ->select([
                'ecommerce_shipments.*',
                'orders.order_no as order_no',
                'orders.customer_name as customer_name',
                'orders.customer_phone as customer_phone',
                'orders.order_amount as order_total',
                'orders.payment_status as payment_status',
                'orders.delivery_status as order_delivery_status',
            ])
            ->when($status, fn ($qr) => $qr->where('ecommerce_shipments.status', $status))
            ->when($q, function ($qr) use ($q) {
                $qr->where(function ($w) use ($q) {
                    $w->where('ecommerce_shipments.shipment_no', 'like', "%{$q}%")
                        ->orWhere('ecommerce_shipments.tracking_no', 'like', "%{$q}%")
                        ->orWhere('ecommerce_shipments.courier_name', 'like', "%{$q}%")
                        ->orWhere('orders.order_no', 'like', "%{$q}%")
                        ->orWhere('orders.customer_name', 'like', "%{$q}%")
                        ->orWhere('orders.customer_phone', 'like', "%{$q}%");
                });
            })
            ->orderByDesc('ecommerce_shipments.id')
            ->paginate(10)
            ->appends(['q' => $q, 'status' => $status]);

        return response()->json([
            'ok'              => true,
            'rows_html'       => view('store-panel::ecommerce.shipments.partials.rows', compact('items'))->render(),
            'pagination_html' => view('store-panel::ecommerce.shipments.partials.pagination', compact('items'))->render(),
            'total'           => $items->total(),
        ]);
    }

    public function orderSearch(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        $onlyUnshipped = (bool) $request->boolean('only_unshipped', true);

        $items = EcommerceOrder::query()
            ->when($onlyUnshipped, function ($qr) {
                $qr->whereDoesntHave('shipment');
            })
            ->when($q, function ($qr) use ($q) {
                $qr->where(function ($w) use ($q) {
                    $w->where('order_no', 'like', "%{$q}%")
                        ->orWhere('customer_name', 'like', "%{$q}%")
                        ->orWhere('customer_phone', 'like', "%{$q}%");
                });
            })
            ->whereNotIn('order_status', ['canceled', 'cancelled', 'returned'])
            ->latest('id')
            ->limit(30)
            ->get();

        return response()->json([
            'ok' => true,
            'items' => $items->map(function ($o) {
                return [
                    'id'                => $o->id,
                    'order_no'          => $o->order_no,
                    'order_date'        => optional($o->order_date)->format('Y-m-d') ?: (string) $o->order_date,
                    'customer_name'     => $o->customer_name,
                    'customer_phone'    => $o->customer_phone,
                    'shipping_address'  => $o->shipping_address,
                    'shipping_city'     => $o->shipping_city,
                    'shipping_area'     => $o->shipping_area,
                    'shipping_charge'   => (float) $o->shipping_charge,
                    'total'             => (float) $o->total,
                    'paid_amount'       => (float) $o->paid_amount,
                    'due_amount'        => (float) $o->due_amount,
                    'payment_status'    => $o->payment_status,
                    'delivery_status'   => $o->delivery_status,
                    'order_status'      => $o->order_status,
                ];
            })->values(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validatedData($request);

        return DB::transaction(function () use ($data) {
            $order = EcommerceOrder::lockForUpdate()->findOrFail($data['ecommerce_order_id']);

            $exists = EcommerceShipment::where('order_id', $order->id)->exists();
            if ($exists) {
                return response()->json([
                    'ok' => false,
                    'message' => 'This order already has a shipment. Edit the existing shipment instead.',
                ], 422);
            }

            $data['shipment_no'] = $data['shipment_no'] ?: $this->generateShipmentNo();
            $data['shipping_charge'] = $data['shipping_charge'] ?? (float) ($order->shipping_charge ?? 0);

            $data['order_id'] = $order->id;
            $data['ecommerce_order_id'] = $order->id;
            $shipment = EcommerceShipment::create($data);

            $this->syncOrderFromShipment($order, $shipment);

            return response()->json([
                'ok' => true,
                'message' => 'Shipment created successfully.',
                'print_url' => route('store-panel.ecommerce.shipments.print', $shipment),
            ]);
        });
    }

    public function update(Request $request, EcommerceShipment $shipment)
    {
        $data = $this->validatedData($request, $shipment->id);

        return DB::transaction(function () use ($data, $shipment) {
            $order = EcommerceOrder::lockForUpdate()->findOrFail($data['ecommerce_order_id']);

            $exists = EcommerceShipment::where('order_id', $order->id)
                ->where('id', '!=', $shipment->id)
                ->exists();

            if ($exists) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Another shipment already exists for this order.',
                ], 422);
            }

            $data['shipment_no'] = $data['shipment_no'] ?: $shipment->shipment_no;
            $data['shipping_charge'] = $data['shipping_charge'] ?? (float) ($order->shipping_charge ?? 0);

            $data['order_id'] = $order->id;
            $data['ecommerce_order_id'] = $order->id;
            $shipment->update($data);

            $this->syncOrderFromShipment($order, $shipment->fresh());

            return response()->json([
                'ok' => true,
                'message' => 'Shipment updated successfully.',
                'print_url' => route('store-panel.ecommerce.shipments.print', $shipment),
            ]);
        });
    }

    public function destroy(EcommerceShipment $shipment)
    {
        return DB::transaction(function () use ($shipment) {
            $order = EcommerceOrder::find($shipment->order_id);
            $shipmentNo = $shipment->shipment_no;

            $shipment->delete();

            if ($order && !in_array($order->order_status, ['canceled', 'cancelled', 'returned'], true)) {
                $order->update(['delivery_status' => 'pending']);
            }

            return response()->json([
                'ok' => true,
                'message' => "Shipment {$shipmentNo} deleted successfully.",
            ]);
        });
    }

    public function print(EcommerceShipment $shipment)
    {
        $order = EcommerceOrder::with(['items', 'payments'])->findOrFail($shipment->order_id);

        return view('store-panel::ecommerce.shipments.print', compact('shipment', 'order'));
    }

    private function validatedData(Request $request, ?int $id = null): array
    {
        return $request->validate([
            'ecommerce_order_id' => [
                'required',
                Rule::exists('orders', 'id')->where(fn ($query) => $query->where('store_id', storeConfigHelper::storeId())),
            ],
            'shipment_no'        => ['nullable', 'string', 'max:80', Rule::unique('ecommerce_shipments', 'shipment_no')->ignore($id)],
            'courier_name'       => ['nullable', 'string', 'max:120'],
            'tracking_no'        => ['nullable', 'string', 'max:160'],
            'shipping_charge'    => ['nullable', 'numeric', 'min:0'],
            'status'             => ['required', Rule::in(['pending', 'ready', 'shipped', 'delivered', 'failed', 'returned'])],
            'shipped_date'       => ['nullable', 'date'],
            'delivered_date'     => ['nullable', 'date'],
            'note'               => ['nullable', 'string'],
        ]);
    }

    private function syncOrderFromShipment(EcommerceOrder $order, EcommerceShipment $shipment): void
    {
        $deliveryStatus = $shipment->status;
        $orderStatus = $order->order_status;

        if ($shipment->status === 'ready') {
            $deliveryStatus = 'ready';
            if (in_array($orderStatus, ['pending', 'confirmed', 'processing'], true)) {
                $orderStatus = 'packed';
            }
        }

        if ($shipment->status === 'shipped') {
            $deliveryStatus = 'shipped';
            if (!in_array($orderStatus, ['canceled', 'cancelled', 'returned', 'delivered'], true)) {
                $orderStatus = 'shipped';
            }
        }

        if ($shipment->status === 'delivered') {
            $deliveryStatus = 'delivered';
            $orderStatus = 'delivered';
        }

        if ($shipment->status === 'failed') {
            $deliveryStatus = 'failed';
        }

        if ($shipment->status === 'returned') {
            $deliveryStatus = 'returned';
            $orderStatus = 'returned';
        }

        if ($shipment->status === 'pending') {
            $deliveryStatus = 'pending';
        }

        $payload = ['delivery_status' => $deliveryStatus];

        if (Schema::hasColumn('orders', 'order_status')) {
            $payload['order_status'] = $orderStatus;
        }

        $order->update($payload);
    }

    private function generateShipmentNo(): string
    {
        return StoreDocumentNumberService::next(
            channel: 'SHP', targetTable: 'ecommerce_shipments', targetColumn: 'shipment_no', storeId: storeConfigHelper::storeId()
        );
    }
}
