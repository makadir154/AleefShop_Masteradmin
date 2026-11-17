<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\Account;
use App\Models\StorePanel\DeliveryMan;
use App\Models\StorePanel\EcommerceOrder;
use App\StorePanel\Helpers\storeConfigHelper;
use App\StorePanel\Services\EcommerceOrderWorkflowService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class EcommerceDeliveryAssignmentController extends Controller
{
    public function __construct(private readonly EcommerceOrderWorkflowService $workflow)
    {
    }

    public function index(Request $request)
    {
        return view('store-panel::ecommerce.delivery_assignments.index', [
            'deliveryMen' => $this->deliveryMen(),
            'initialQuery' => trim((string) $request->get('q', '')),
            'paymentAccounts' => Account::query()->paymentTransaction()->orderBy('name')->get(),
        ]);
    }

    public function fetch(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:160'],
            'delivery_status' => ['nullable', 'string', Rule::in(EcommerceOrderWorkflowService::DELIVERY_STATUSES)],
        ]);
        $q = trim((string) ($filters['q'] ?? ''));
        $deliveryStatus = $filters['delivery_status'] ?? null;

        $items = EcommerceOrder::ecommerce()
            ->with(['deliveryMan', 'assignedDeliveryMan', 'shipment'])
            ->when($deliveryStatus, fn ($query) => $query->where('delivery_status', $deliveryStatus))
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('order_no', 'like', "%{$q}%")
                        ->orWhere('customer_name', 'like', "%{$q}%")
                        ->orWhere('customer_phone', 'like', "%{$q}%")
                        ->orWhere('tracking_no', 'like', "%{$q}%")
                        ->orWhereHas('shipment', fn ($s) => $s->where('tracking_no', 'like', "%{$q}%")
                            ->orWhere('shipment_no', 'like', "%{$q}%"));
                });
            })
            ->whereNotIn('order_status', ['canceled', 'cancelled', 'returned', 'refunded'])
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
            'delivery_man_id' => ['nullable', 'integer'],
            'delivery_status' => ['nullable', Rule::in(EcommerceOrderWorkflowService::DELIVERY_STATUSES)],
            'tracking_no' => ['nullable', 'string', 'max:160'],
            'note' => ['nullable', 'string', 'max:1000'],
            'reason' => ['nullable', 'string', 'max:1000'],
            'cod_account_id' => ['nullable', 'integer'],
            'refund_account_id' => ['nullable', 'integer'],
            'refund_reference' => ['nullable', 'string', 'max:160'],
            'payment_method' => ['nullable', 'string', 'max:80'],
            'transaction_no' => ['nullable', 'string', 'max:160'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
        ]);

        $status = EcommerceOrderWorkflowService::normalizeDeliveryStatus($data['delivery_status'] ?? 'assigned');
        $updated = $this->workflow->syncShipmentStatus($order, $status, $data);

        return response()->json([
            'ok' => true,
            'message' => 'Delivery assignment updated successfully.',
            'delivery_status' => $updated->delivery_status,
            'order_status' => $updated->order_status,
            'delivery_man_id' => $updated->delivery_man_id ?: $updated->assigned_delivery_man_id,
            'tracking_no' => $updated->tracking_no,
        ]);
    }

    public function deliveryMenSearch(Request $request)
    {
        $q = strtolower(trim((string) $request->get('q', '')));
        $items = $this->deliveryMen()
            ->filter(function ($dm) use ($q) {
                if ($q === '') return true;
                return str_contains(strtolower(trim(($dm->f_name ?? '') . ' ' . ($dm->l_name ?? '') . ' ' . ($dm->phone ?? '') . ' ' . ($dm->email ?? ''))), $q);
            })
            ->take(30)->values()
            ->map(fn ($dm) => [
                'id' => $dm->id,
                'name' => trim(($dm->f_name ?? '') . ' ' . ($dm->l_name ?? '')) ?: ($dm->name ?? ('Delivery Man #' . $dm->id)),
                'phone' => $dm->phone,
                'email' => $dm->email,
                'current_orders' => (int) ($dm->current_orders ?? 0),
            ]);

        return response()->json(['ok' => true, 'items' => $items]);
    }

    private function deliveryMen()
    {
        if (! Schema::hasTable('delivery_men')) return collect();
        $storeId = (int) storeConfigHelper::storeId();

        return DeliveryMan::query()
            ->when(Schema::hasColumn('delivery_men', 'status'), fn ($q) => $q->where('status', 1))
            ->when(Schema::hasColumn('delivery_men', 'active'), fn ($q) => $q->where('active', 1))
            ->when(Schema::hasColumn('delivery_men', 'store_id') && $storeId, fn ($q) => $q->where(fn ($w) => $w->where('store_id', $storeId)->orWhereNull('store_id')))
            ->orderBy(Schema::hasColumn('delivery_men', 'f_name') ? 'f_name' : 'id')
            ->get();
    }
}
