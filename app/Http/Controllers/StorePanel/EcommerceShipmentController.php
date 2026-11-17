<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\Account;
use App\Models\StorePanel\EcommerceOrder;
use App\Models\StorePanel\EcommerceShipment;
use App\StorePanel\Helpers\storeConfigHelper;
use App\StorePanel\Services\EcommerceOrderWorkflowService;
use App\StorePanel\Services\StoreDocumentNumberService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EcommerceShipmentController extends Controller
{
    public function __construct(private readonly EcommerceOrderWorkflowService $workflow)
    {
    }

    public function index()
    {
        return view('store-panel::ecommerce.shipments.index', [
            'paymentAccounts' => Account::query()->paymentTransaction()->orderBy('name')->get(),
        ]);
    }

    public function fetch(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        $status = EcommerceOrderWorkflowService::normalizeDeliveryStatus($request->get('status'));
        if ($request->get('status') === null || $request->get('status') === '') $status = '';

        $items = EcommerceShipment::query()
            ->leftJoin('orders', 'ecommerce_shipments.order_id', '=', 'orders.id')
            ->select(['ecommerce_shipments.*','orders.order_no as order_no','orders.customer_name as customer_name','orders.customer_phone as customer_phone','orders.order_amount as order_total','orders.payment_status as payment_status','orders.delivery_status as order_delivery_status'])
            ->when($status, fn ($qr) => $qr->whereIn('ecommerce_shipments.status', $status === 'out_for_delivery' ? ['out_for_delivery','shipped'] : [$status]))
            ->when($q, function ($qr) use ($q) {
                $qr->where(fn ($w) => $w->where('ecommerce_shipments.shipment_no', 'like', "%{$q}%")
                    ->orWhere('ecommerce_shipments.tracking_no', 'like', "%{$q}%")
                    ->orWhere('ecommerce_shipments.courier_name', 'like', "%{$q}%")
                    ->orWhere('orders.order_no', 'like', "%{$q}%")
                    ->orWhere('orders.customer_name', 'like', "%{$q}%")
                    ->orWhere('orders.customer_phone', 'like', "%{$q}%"));
            })
            ->orderByDesc('ecommerce_shipments.id')->paginate(10)->appends($request->query());

        return response()->json([
            'ok' => true,
            'rows_html' => view('store-panel::ecommerce.shipments.partials.rows', compact('items'))->render(),
            'pagination_html' => view('store-panel::ecommerce.shipments.partials.pagination', compact('items'))->render(),
            'total' => $items->total(),
        ]);
    }

    public function orderSearch(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        $onlyUnshipped = $request->boolean('only_unshipped', true);
        $items = EcommerceOrder::ecommerce()
            ->when($onlyUnshipped, fn ($query) => $query->whereDoesntHave('shipment'))
            ->when($q, fn ($query) => $query->where(fn ($w) => $w->where('order_no', 'like', "%{$q}%")->orWhere('customer_name', 'like', "%{$q}%")->orWhere('customer_phone', 'like', "%{$q}%")))
            ->whereNotIn('order_status', ['canceled','cancelled','returned','refunded','delivered'])
            ->latest('id')->limit(30)->get();

        return response()->json(['ok' => true, 'items' => $items->map(fn ($o) => [
            'id' => $o->id, 'order_no' => $o->order_no,
            'order_date' => optional($o->order_date)->format('Y-m-d') ?: (string) $o->order_date,
            'customer_name' => $o->customer_name, 'customer_phone' => $o->customer_phone,
            'shipping_address' => $o->shipping_address, 'shipping_city' => $o->shipping_city, 'shipping_area' => $o->shipping_area,
            'shipping_charge' => (float) $o->shipping_charge, 'total' => (float) $o->total,
            'paid_amount' => (float) $o->paid_amount, 'due_amount' => (float) $o->due_amount,
            'payment_status' => $o->payment_status, 'delivery_status' => $o->delivery_status, 'order_status' => $o->order_status,
        ])->values()]);
    }

    public function store(Request $request)
    {
        $data = $this->validatedData($request);
        return DB::transaction(function () use ($data) {
            $order = EcommerceOrder::ecommerce()->lockForUpdate()->findOrFail($data['ecommerce_order_id']);
            if (EcommerceShipment::where('order_id', $order->id)->exists()) {
                throw ValidationException::withMessages(['shipment' => 'This order already has a shipment. Edit the existing shipment instead.']);
            }
            $shipment = EcommerceShipment::create([
                'store_id' => $order->store_id,
                'order_id' => $order->id,
                'ecommerce_order_id' => $order->id,
                'shipment_no' => $data['shipment_no'] ?: $this->generateShipmentNo(),
                'courier_name' => $data['courier_name'] ?? null,
                'tracking_no' => $data['tracking_no'] ?? null,
                'shipping_charge' => (float) $order->shipping_charge,
                'status' => 'pending',
                'note' => $data['note'] ?? null,
            ]);
            $this->workflow->syncShipmentStatus($order, $data['status'], $data);
            return response()->json(['ok' => true, 'message' => 'Shipment created successfully.', 'print_url' => route('store-panel.ecommerce.shipments.print', $shipment)]);
        });
    }

    public function update(Request $request, EcommerceShipment $shipment)
    {
        $data = $this->validatedData($request, $shipment->id);
        return DB::transaction(function () use ($data, $shipment) {
            $shipment = EcommerceShipment::query()->lockForUpdate()->findOrFail($shipment->id);
            if ((int) $data['ecommerce_order_id'] !== (int) $shipment->order_id) {
                throw ValidationException::withMessages(['ecommerce_order_id' => 'An existing shipment cannot be moved to a different order. Create a new shipment for the other order.']);
            }
            $order = EcommerceOrder::ecommerce()->lockForUpdate()->findOrFail($shipment->order_id);
            // Shipping charge is controlled by the order and cannot diverge here.
            $shipment->update([
                'order_id' => $order->id,
                'ecommerce_order_id' => $order->id,
                'shipment_no' => $data['shipment_no'] ?: $shipment->shipment_no,
                'courier_name' => $data['courier_name'] ?? null,
                'tracking_no' => $data['tracking_no'] ?? null,
                'shipping_charge' => (float) $order->shipping_charge,
                'note' => $data['note'] ?? null,
            ]);
            $this->workflow->syncShipmentStatus($order, $data['status'], $data);
            return response()->json(['ok' => true, 'message' => 'Shipment updated successfully.', 'print_url' => route('store-panel.ecommerce.shipments.print', $shipment)]);
        });
    }

    public function destroy(EcommerceShipment $shipment)
    {
        return DB::transaction(function () use ($shipment) {
            $shipment = EcommerceShipment::query()->lockForUpdate()->findOrFail($shipment->id);
            $order = EcommerceOrder::query()->lockForUpdate()->find($shipment->order_id);
            $terminal = $order ? EcommerceOrderWorkflowService::normalizeOrderStatus($order->order_status) : null;
            $delivery = EcommerceOrderWorkflowService::normalizeDeliveryStatus($shipment->status);
            if ($order && (in_array($terminal, ['picked_up','delivered','returned','refunded'], true) || in_array($delivery, ['out_for_delivery','delivered','returned'], true))) {
                throw ValidationException::withMessages(['shipment' => 'A shipment cannot be deleted after dispatch. Use the order workflow to return/refund it.']);
            }
            $no = $shipment->shipment_no;
            $shipment->delete();
            if ($order) $this->workflow->assignDelivery($order, ['delivery_status' => 'pending', 'delivery_man_id' => null, 'tracking_no' => null, 'note' => 'Shipment removed before dispatch']);
            return response()->json(['ok' => true, 'message' => "Shipment {$no} deleted successfully."]);
        });
    }

    public function print(EcommerceShipment $shipment)
    {
        $order = EcommerceOrder::with(['items.variant','items.batch','payments.account','deliveryMan','statusHistories'])->findOrFail($shipment->order_id);
        return view('store-panel::ecommerce.shipments.print', compact('shipment', 'order'));
    }

    private function validatedData(Request $request, ?int $id = null): array
    {
        return $request->validate([
            'ecommerce_order_id' => ['required', Rule::exists('orders', 'id')->where(fn ($q) => $q->where('store_id', storeConfigHelper::storeId()))],
            'shipment_no' => ['nullable','string','max:80', Rule::unique('ecommerce_shipments','shipment_no')->ignore($id)],
            'courier_name' => ['nullable','string','max:120'],
            'tracking_no' => ['nullable','string','max:160'],
            'shipping_charge' => ['nullable','numeric','min:0'],
            'status' => ['required', Rule::in(EcommerceOrderWorkflowService::DELIVERY_STATUSES)],
            'delivery_man_id' => ['nullable','integer'],
            'cod_account_id' => ['nullable','integer'],
            'refund_account_id' => ['nullable','integer'],
            'refund_reference' => ['nullable','string','max:160'],
            'payment_method' => ['nullable','string','max:80'],
            'transaction_no' => ['nullable','string','max:160'],
            'idempotency_key' => ['nullable','string','max:100'],
            'reason' => ['nullable','string','max:1000'],
            'note' => ['nullable','string','max:1000'],
        ]);
    }

    private function generateShipmentNo(): string
    {
        return StoreDocumentNumberService::next(channel: 'SHP', targetTable: 'ecommerce_shipments', targetColumn: 'shipment_no', storeId: storeConfigHelper::storeId());
    }
}
