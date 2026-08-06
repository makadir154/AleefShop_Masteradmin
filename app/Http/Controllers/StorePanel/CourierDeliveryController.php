<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\CourierBranch;
use App\Models\StorePanel\CourierShipment;
use App\Models\StorePanel\CourierTrackingEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class CourierDeliveryController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        $status = $request->get('status');
        $branchId = $request->get('branch_id');

        $items = CourierShipment::query()
            ->with(['pickupBranch:id,name,code', 'destinationBranch:id,name,code', 'service:id,name,code'])
            ->whereIn('status', ['destination_received', 'arrived', 'out_for_delivery', 'receiver_hold', 'delivered'])
            ->when($status, fn ($qr) => $qr->where('status', $status))
            ->when($branchId, fn ($qr) => $qr->where('destination_branch_id', $branchId))
            ->when($q, function ($qr) use ($q) {
                $qr->where(function ($w) use ($q) {
                    $w->where('tracking_no', 'like', "%{$q}%")
                        ->orWhere('sender_name', 'like', "%{$q}%")
                        ->orWhere('sender_phone', 'like', "%{$q}%")
                        ->orWhere('receiver_name', 'like', "%{$q}%")
                        ->orWhere('receiver_phone', 'like', "%{$q}%");
                });
            })
            ->orderByRaw("FIELD(status, 'out_for_delivery', 'destination_received', 'arrived', 'receiver_hold', 'delivered')")
            ->orderByDesc('id')
            ->paginate(15)
            ->appends($request->query());

        $summaryBase = CourierShipment::query()->whereIn('status', ['destination_received', 'arrived', 'out_for_delivery', 'receiver_hold', 'delivered']);

        return view('store-panel::courier.delivery.index', [
            'items' => $items,
            'branches' => CourierBranch::where('is_active', 1)->orderBy('name')->get(),
            'summary' => [
                'ready' => (clone $summaryBase)->whereIn('status', ['destination_received', 'arrived'])->count(),
                'out' => (clone $summaryBase)->where('status', 'out_for_delivery')->count(),
                'hold' => (clone $summaryBase)->where('status', 'receiver_hold')->count(),
                'delivered' => (clone $summaryBase)->where('status', 'delivered')->count(),
            ],
            'filters' => compact('q', 'status', 'branchId'),
        ]);
    }

    public function markOutForDelivery(Request $request, CourierShipment $shipment)
    {
        if (!in_array($shipment->status, ['destination_received', 'arrived', 'receiver_hold'], true)) {
            return back()->with('error', 'Only destination received shipments can be sent out for delivery.');
        }

        $data = $request->validate([
            'location' => ['nullable', 'string', 'max:160'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $this->updateShipmentColumns($shipment, ['status' => 'out_for_delivery']);
        $this->addTracking($shipment, 'out_for_delivery', $data['location'] ?? $shipment->destinationBranch?->name, $data['note'] ?? 'Shipment sent out for delivery.');

        return back()->with('success', 'Shipment marked as out for delivery.');
    }

    public function completeForm(CourierShipment $shipment)
    {
        $shipment->load(['pickupBranch', 'destinationBranch', 'service']);

        if (!in_array($shipment->status, ['destination_received', 'arrived', 'out_for_delivery', 'receiver_hold'], true)) {
            return redirect()->route('store-panel.courier.delivery.index')->with('error', 'This shipment is not ready for customer delivery.');
        }

        return view('store-panel::courier.delivery.complete', compact('shipment'));
    }

    public function complete(Request $request, CourierShipment $shipment)
    {
        $data = $request->validate([
            'customer_received_by' => ['required', 'string', 'max:160'],
            'customer_received_phone' => ['nullable', 'string', 'max:40'],
            'customer_receive_relation' => ['nullable', 'string', 'max:80'],
            'customer_receive_note' => ['nullable', 'string', 'max:255'],
            'delivered_at' => ['required', 'date'],
        ]);

        return DB::transaction(function () use ($data, $shipment) {
            $proofNo = $shipment->delivery_proof_no ?: $this->generateProofNo();

            $this->updateShipmentColumns($shipment, [
                'status' => 'delivered',
                'delivered_at' => $data['delivered_at'],
                'delivered_by' => \App\StorePanel\Helpers\storeConfigHelper::actorId(),
                'customer_received_by' => $data['customer_received_by'],
                'customer_received_phone' => $data['customer_received_phone'] ?? null,
                'customer_receive_relation' => $data['customer_receive_relation'] ?? null,
                'customer_receive_note' => $data['customer_receive_note'] ?? null,
                'delivery_proof_no' => $proofNo,
            ]);

            $this->addTracking($shipment, 'delivered', $shipment->destinationBranch?->name, 'Received by customer: ' . $data['customer_received_by']);

            return redirect()->route('store-panel.courier.delivery.receipt', $shipment)->with('success', 'Customer delivery completed.');
        });
    }

    public function hold(Request $request, CourierShipment $shipment)
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $this->updateShipmentColumns($shipment, ['status' => 'receiver_hold']);
        $this->addTracking($shipment, 'receiver_hold', $shipment->destinationBranch?->name, $data['reason']);

        return back()->with('success', 'Shipment moved to receiver hold.');
    }

    public function receipt(CourierShipment $shipment)
    {
        $shipment->load(['pickupBranch', 'destinationBranch', 'service', 'trackingEvents' => fn ($q) => $q->orderByDesc('event_time')]);

        return view('store-panel::courier.delivery.receipt', compact('shipment'));
    }

    private function generateProofNo(): string
    {
        $prefix = 'POD-' . date('Ymd') . '-';
        $last = CourierShipment::where('delivery_proof_no', 'like', $prefix . '%')->orderByDesc('id')->first();
        $number = $last && preg_match('/(\d+)$/', (string) $last->delivery_proof_no, $m) ? ((int) $m[1]) + 1 : 1;

        return $prefix . str_pad((string) $number, 4, '0', STR_PAD_LEFT);
    }

    private function updateShipmentColumns(CourierShipment $shipment, array $payload): void
    {
        $safe = collect($payload)
            ->filter(fn ($value, $column) => Schema::hasColumn('courier_shipments', $column))
            ->all();

        if ($safe) {
            $shipment->update($safe);
        }
    }

    private function addTracking(CourierShipment $shipment, string $status, ?string $location = null, ?string $note = null): void
    {
        if (!Schema::hasTable('courier_tracking_events')) {
            return;
        }

        CourierTrackingEvent::create([
            'courier_shipment_id' => $shipment->id,
            'status' => $status,
            'location' => $location,
            'note' => $note,
            'event_time' => now(),
        ]);
    }
}
