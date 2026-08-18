<?php

namespace App\Http\Controllers\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;
use App\Models\StorePanel\CourierBranch;
use App\Models\StorePanel\CourierCargo;
use App\Models\StorePanel\CourierCargoItem;
use App\Models\StorePanel\CourierShipment;
use App\Models\StorePanel\CourierTrackingEvent;
use App\StorePanel\Services\StoreDocumentNumberService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class CourierCargoController extends Controller
{
    private array $cargoStatuses = ['draft', 'loaded', 'in_transit', 'received', 'cancelled'];

    public function index(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        $status = $request->get('status');
        $branchId = $request->get('branch_id');

        $items = CourierCargo::query()
            ->with(['sourceBranch:id,name,code', 'destinationBranch:id,name,code'])
            ->withCount('items')
            ->when($q, function ($qr) use ($q) {
                $qr->where(function ($w) use ($q) {
                    $w->where('cargo_no', 'like', "%{$q}%")
                        ->orWhere('vehicle_no', 'like', "%{$q}%")
                        ->orWhere('driver_name', 'like', "%{$q}%")
                        ->orWhere('driver_phone', 'like', "%{$q}%");
                });
            })
            ->when($status, fn ($qr) => $qr->where('status', $status))
            ->when($branchId, function ($qr) use ($branchId) {
                $qr->where(function ($w) use ($branchId) {
                    $w->where('source_branch_id', $branchId)->orWhere('destination_branch_id', $branchId);
                });
            })
            ->orderByDesc('id')
            ->paginate(15)
            ->appends($request->query());

        return view('store-panel::courier.cargos.index', [
            'items' => $items,
            'branches' => CourierBranch::where('is_active', 1)->orderBy('name')->get(),
            'statuses' => $this->cargoStatuses,
            'filters' => compact('q', 'status', 'branchId'),
        ]);
    }

    public function create()
    {
        return view('store-panel::courier.cargos.create', [
            'branches' => CourierBranch::where('is_active', 1)->orderBy('name')->get(),
        ]);
    }

    public function eligibleShipments(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        $sourceBranchId = $request->get('source_branch_id');
        $destinationBranchId = $request->get('destination_branch_id');

        $alreadyLoaded = DB::table('courier_cargo_items')
            ->join('courier_cargos', 'courier_cargos.id', '=', 'courier_cargo_items.courier_cargo_id')
            ->where('courier_cargos.store_id', storeConfigHelper::storeId())
            ->whereIn('courier_cargos.status', ['loaded', 'in_transit'])
            ->select('courier_cargo_items.courier_shipment_id');

        $items = CourierShipment::query()
            ->with(['pickupBranch:id,name,code', 'destinationBranch:id,name,code', 'service:id,name,code'])
            ->whereIn('status', ['booked', 'picked_up'])
            ->whereNotIn('id', $alreadyLoaded)
            ->when($sourceBranchId, fn ($qr) => $qr->where('pickup_branch_id', $sourceBranchId))
            ->when($destinationBranchId, fn ($qr) => $qr->where('destination_branch_id', $destinationBranchId))
            ->when($q, function ($qr) use ($q) {
                $qr->where(function ($w) use ($q) {
                    $w->where('tracking_no', 'like', "%{$q}%")
                        ->orWhere('sender_name', 'like', "%{$q}%")
                        ->orWhere('sender_phone', 'like', "%{$q}%")
                        ->orWhere('receiver_name', 'like', "%{$q}%")
                        ->orWhere('receiver_phone', 'like', "%{$q}%");
                });
            })
            ->orderByDesc('id')
            ->limit(80)
            ->get();

        return response()->json([
            'ok' => true,
            'items' => $items->map(fn ($s) => [
                'id' => $s->id,
                'tracking_no' => $s->tracking_no,
                'booking_date' => optional($s->booking_date)->format('Y-m-d'),
                'sender' => trim(($s->sender_name ?? '-') . ' / ' . ($s->sender_phone ?? '-')),
                'receiver' => trim(($s->receiver_name ?? '-') . ' / ' . ($s->receiver_phone ?? '-')),
                'route' => ($s->pickupBranch?->code ?? '-') . ' → ' . ($s->destinationBranch?->code ?? '-'),
                'service' => $s->service?->name ?? '-',
                'weight' => (float) ($s->weight ?? 0),
                'charge' => (float) ($s->total_charge ?? 0),
            ])->values(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'cargo_date' => ['required', 'date'],
            'source_branch_id' => ['required', Rule::exists('courier_branches', 'id')->where(fn ($q) => $q->where('store_id', storeConfigHelper::storeId()))],
            'destination_branch_id' => ['required', Rule::exists('courier_branches', 'id')->where(fn ($q) => $q->where('store_id', storeConfigHelper::storeId())), 'different:source_branch_id'],
            'vehicle_no' => ['nullable', 'string', 'max:80'],
            'driver_name' => ['nullable', 'string', 'max:120'],
            'driver_phone' => ['nullable', 'string', 'max:40'],
            'note' => ['nullable', 'string', 'max:1000'],
            'shipment_ids' => ['required', 'array', 'min:1'],
            'shipment_ids.*' => ['required', 'integer', Rule::exists('courier_shipments', 'id')->where(fn ($q) => $q->where('store_id', storeConfigHelper::storeId()))],
        ]);

        return DB::transaction(function () use ($data) {
            $shipmentIds = array_values(array_unique($data['shipment_ids']));

            $shipments = CourierShipment::query()
                ->whereIn('id', $shipmentIds)
                ->whereIn('status', ['booked', 'picked_up'])
                ->where('pickup_branch_id', $data['source_branch_id'])
                ->where('destination_branch_id', $data['destination_branch_id'])
                ->lockForUpdate()
                ->get();

            if ($shipments->count() !== count(($shipmentIds) ?? [])) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Some selected shipments are not eligible for this cargo route or already loaded.',
                ], 422);
            }

            $cargo = CourierCargo::create([
                'store_id' => $this->storeId(),
                'cargo_no' => $this->generateCargoNo(),
                'cargo_date' => $data['cargo_date'],
                'source_branch_id' => $data['source_branch_id'],
                'destination_branch_id' => $data['destination_branch_id'],
                'vehicle_no' => $data['vehicle_no'] ?? null,
                'driver_name' => $data['driver_name'] ?? null,
                'driver_phone' => $data['driver_phone'] ?? null,
                'status' => 'loaded',
                'loaded_at' => now(),
                'loaded_by' => \App\StorePanel\Helpers\storeConfigHelper::actorId(),
                'note' => $data['note'] ?? null,
            ]);

            foreach ($shipments as $shipment) {
                CourierCargoItem::create([
                    'courier_cargo_id' => $cargo->id,
                    'courier_shipment_id' => $shipment->id,
                    'tracking_no' => $shipment->tracking_no,
                    'loaded_at' => now(),
                    'received_condition' => 'pending',
                ]);

                $this->updateShipmentColumns($shipment, [
                    'status' => 'cargo_loaded',
                    'current_cargo_id' => $cargo->id,
                    'loaded_at' => now(),
                ]);

                $this->addTracking($shipment, 'cargo_loaded', $cargo->sourceBranch?->name, 'Loaded to cargo ' . $cargo->cargo_no);
            }

            return response()->json([
                'ok' => true,
                'message' => 'Cargo loaded successfully.',
                'cargo_id' => $cargo->id,
                'print_url' => route('store-panel.courier.cargos.print', $cargo),
                'redirect_url' => route('store-panel.courier.cargos.show', $cargo),
            ]);
        });
    }

    public function show(CourierCargo $cargo)
    {
        $cargo->load(['sourceBranch', 'destinationBranch', 'items.shipment.service']);

        return view('store-panel::courier.cargos.show', compact('cargo'));
    }

    public function print(CourierCargo $cargo)
    {
        $cargo->load(['sourceBranch', 'destinationBranch', 'items.shipment.service']);

        return view('store-panel::courier.cargos.print', compact('cargo'));
    }

    public function receive(CourierCargo $cargo)
    {
        $cargo->load(['sourceBranch', 'destinationBranch', 'items.shipment.service']);

        if (!in_array($cargo->status, ['loaded', 'in_transit'], true)) {
            return redirect()->route('store-panel.courier.cargos.show', $cargo)
                ->with('error', 'Only loaded/in-transit cargo can be received.');
        }

        return view('store-panel::courier.cargos.receive', compact('cargo'));
    }

    public function receiveStore(Request $request, CourierCargo $cargo)
    {
        $data = $request->validate([
            'received_at' => ['required', 'date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'integer', 'exists:courier_cargo_items,id'],
            'items.*.received_condition' => ['required', Rule::in(['good', 'damaged', 'missing'])],
            'items.*.received_note' => ['nullable', 'string', 'max:255'],
        ]);

        return DB::transaction(function () use ($data, $cargo) {
            $cargo->load(['destinationBranch']);
            $receivedAt = $data['received_at'];

            foreach ($data['items'] as $row) {
                $item = CourierCargoItem::where('courier_cargo_id', $cargo->id)
                    ->where('id', $row['id'])
                    ->with('shipment')
                    ->lockForUpdate()
                    ->firstOrFail();

                $condition = $row['received_condition'];
                $note = $row['received_note'] ?? null;

                $item->update([
                    'received_condition' => $condition,
                    'received_note' => $note,
                    'received_at' => $receivedAt,
                ]);

                if ($item->shipment) {
                    if (in_array($condition, ['good', 'damaged'], true)) {
                        $this->updateShipmentColumns($item->shipment, [
                            'status' => 'destination_received',
                            'destination_received_at' => $receivedAt,
                        ]);
                        $this->addTracking(
                            $item->shipment,
                            'destination_received',
                            $cargo->destinationBranch?->name,
                            'Received at destination branch via cargo ' . $cargo->cargo_no . ($condition === 'damaged' ? ' (damaged)' : '')
                        );
                    } else {
                        $this->addTracking(
                            $item->shipment,
                            'in_transit',
                            $cargo->destinationBranch?->name,
                            'Marked missing during cargo receive: ' . $cargo->cargo_no
                        );
                    }
                }
            }

            $cargo->update([
                'status' => 'received',
                'received_at' => $receivedAt,
                'received_by' => \App\StorePanel\Helpers\storeConfigHelper::actorId(),
            ]);

            return redirect()->route('store-panel.courier.cargos.show', $cargo)
                ->with('success', 'Cargo received successfully.');
        });
    }

    public function receivePrint(CourierCargo $cargo)
    {
        $cargo->load(['sourceBranch', 'destinationBranch', 'items.shipment.service']);

        return view('store-panel::courier.cargos.receive-print', compact('cargo'));
    }

    public function destroy(CourierCargo $cargo)
    {
        if ($cargo->status === 'received') {
            return back()->with('error', 'Received cargo cannot be cancelled.');
        }

        DB::transaction(function () use ($cargo) {
            $cargo->load('items.shipment');
            foreach ($cargo->items as $item) {
                if ($item->shipment && in_array($item->shipment->status, ['cargo_loaded', 'in_transit'], true)) {
                    $this->updateShipmentColumns($item->shipment, [
                        'status' => 'booked',
                        'current_cargo_id' => null,
                        'loaded_at' => null,
                    ]);
                    $this->addTracking($item->shipment, 'booked', null, 'Cargo cancelled: ' . $cargo->cargo_no);
                }
            }
            $cargo->update(['status' => 'cancelled']);
        });

        return redirect()->route('store-panel.courier.cargos.index')->with('success', 'Cargo cancelled.');
    }

    private function generateCargoNo(): string
    {
        return StoreDocumentNumberService::next(
            channel: 'CG', targetTable: 'courier_cargos', targetColumn: 'cargo_no', storeId: storeConfigHelper::storeId()
        );
    }

    private function storeId(): ?int
    {
        return storeConfigHelper::storeId();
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
