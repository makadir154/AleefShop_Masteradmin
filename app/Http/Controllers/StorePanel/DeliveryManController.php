<?php

namespace App\Http\Controllers\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;
use App\Models\StorePanel\DeliveryMan;
use App\Models\StorePanel\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class DeliveryManController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        $status = $request->get('status');
        $applicationStatus = $request->get('application_status');
        $type = $request->get('type');

        $storeId = storeConfigHelper::storeId();
        $zoneId = storeConfigHelper::zoneId();

        $deliveryMen = DeliveryMan::query()
            ->when($storeId, fn ($qr) => $qr->where('store_id', $storeId))
            ->when(!$storeId && $zoneId, fn ($qr) => $qr->where('zone_id', $zoneId))
            ->when($q, function ($qr) use ($q) {
                $qr->where(function ($w) use ($q) {
                    $w->where('f_name', 'like', "%{$q}%")
                        ->orWhere('l_name', 'like', "%{$q}%")
                        ->orWhere('phone', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%")
                        ->orWhere('identity_number', 'like', "%{$q}%");
                });
            })
            ->when($status !== null && $status !== '', fn ($qr) => $qr->where('status', (int) $status))
            ->when($applicationStatus, fn ($qr) => $qr->where('application_status', $applicationStatus))
            ->when($type, fn ($qr) => $qr->where('type', $type))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('store-panel::delivery_men.index', compact(
            'deliveryMen',
            'q',
            'status',
            'applicationStatus',
            'type'
        ));
    }

    public function create()
    {
        $deliveryMan = new DeliveryMan([
            'status' => 1,
            'active' => 1,
            'earning' => 1,
            'application_status' => 'approved',
            'store_id' => storeConfigHelper::storeId(),
            'zone_id' => storeConfigHelper::zoneId(),
            'type' => storeConfigHelper::storeId() ? 'restaurant_wise' : 'zone_wise',
        ]);

        $vehicles = $this->vehicles();

        return view('store-panel::delivery_men.create', compact('deliveryMan', 'vehicles'));
    }

    public function store(Request $request)
    {
        $data = $this->validateData($request);

        $data['store_id'] = storeConfigHelper::storeId();
        $data['zone_id'] = storeConfigHelper::zoneId();
        $data['type'] = $data['store_id'] ? 'restaurant_wise' : 'zone_wise';

        $data['password'] = Hash::make($data['password']);

        if ($request->hasFile('image')) {
            $data['image'] = $this->uploadImage($request, 'image');
        }

        if ($request->hasFile('identity_image')) {
            $data['identity_image'] = $this->uploadIdentityImages($request);
        }

        DeliveryMan::create($data);

        return redirect()
            ->route('store-panel.delivery-men.index')
            ->with('success', 'Delivery man added successfully.');
    }

    public function show(DeliveryMan $deliveryMan)
    {
        $this->authorizeDeliveryMan($deliveryMan);

        return view('store-panel::delivery_men.show', compact('deliveryMan'));
    }

    public function edit(DeliveryMan $deliveryMan)
    {
        $this->authorizeDeliveryMan($deliveryMan);

        $vehicles = $this->vehicles();

        return view('store-panel::delivery_men.edit', compact('deliveryMan', 'vehicles'));
    }

    public function update(Request $request, DeliveryMan $deliveryMan)
    {
        $this->authorizeDeliveryMan($deliveryMan);

        $data = $this->validateData($request, $deliveryMan);

        $data['store_id'] = storeConfigHelper::storeId();
        $data['zone_id'] = storeConfigHelper::zoneId();
        $data['type'] = $data['store_id'] ? 'restaurant_wise' : 'zone_wise';

        if (!empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        if ($request->hasFile('image')) {
            $data['image'] = $this->uploadImage($request, 'image');
        }

        if ($request->hasFile('identity_image')) {
            $data['identity_image'] = $this->uploadIdentityImages($request);
        }

        $deliveryMan->update($data);

        return redirect()
            ->route('store-panel.delivery-men.index')
            ->with('success', 'Delivery man updated successfully.');
    }

    public function destroy(DeliveryMan $deliveryMan)
    {
        $this->authorizeDeliveryMan($deliveryMan);

        if ((int) $deliveryMan->current_orders > 0) {
            return back()->with('error', 'Cannot delete delivery man with current orders.');
        }

        $deliveryMan->delete();

        return redirect()
            ->route('store-panel.delivery-men.index')
            ->with('success', 'Delivery man deleted successfully.');
    }

    public function toggleStatus(DeliveryMan $deliveryMan)
    {
        $this->authorizeDeliveryMan($deliveryMan);

        $deliveryMan->update([
            'status' => ! (bool) $deliveryMan->status,
        ]);

        return back()->with('success', 'Status updated successfully.');
    }

    public function toggleActive(DeliveryMan $deliveryMan)
    {
        $this->authorizeDeliveryMan($deliveryMan);

        $deliveryMan->update([
            'active' => ! (bool) $deliveryMan->active,
        ]);

        return back()->with('success', 'Active status updated successfully.');
    }

    private function validateData(Request $request, ?DeliveryMan $deliveryMan = null): array
    {
        $deliveryManId = $deliveryMan?->id;

        return $request->validate([
            'f_name' => ['nullable', 'string', 'max:100'],
            'l_name' => ['nullable', 'string', 'max:100'],

            'phone' => [
                'required',
                'string',
                'max:20',
                Rule::unique('delivery_men', 'phone')->ignore($deliveryManId),
            ],

            'email' => ['nullable', 'email', 'max:100'],

            'identity_number' => ['nullable', 'string', 'max:30'],
            'identity_type' => ['nullable', 'string', 'max:50'],

            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],

            'identity_image' => ['nullable'],
            'identity_image.*' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],

            'password' => [$deliveryManId ? 'nullable' : 'required', 'string', 'min:6', 'max:100'],

            'vehicle_id' => ['nullable', 'integer'],

            'status' => ['nullable', 'boolean'],
            'active' => ['nullable', 'boolean'],
            'earning' => ['nullable', 'boolean'],

            'application_status' => ['required', Rule::in(['approved', 'denied', 'pending'])],
        ]);
    }

    private function authorizeDeliveryMan(DeliveryMan $deliveryMan): void
    {
        $storeId = storeConfigHelper::storeId();
        $zoneId = storeConfigHelper::zoneId();

        if ($storeId && (int) $deliveryMan->store_id !== (int) $storeId) {
            abort(403, 'This delivery man does not belong to your store.');
        }

        if (!$storeId && $zoneId && (int) $deliveryMan->zone_id !== (int) $zoneId) {
            abort(403, 'This delivery man does not belong to your zone.');
        }
    }

    private function vehicles()
    {
        if (!class_exists(Vehicle::class) || !Schema::hasTable('vehicles')) {
            return collect();
        }

        return Vehicle::query()
      /*       ->where(function ($q) {
                $q->where('status', 1)
                    ->orWhere('status', 'active');
            }) */
            ->orderBy('name')
            ->get();
    }

    private function uploadImage(Request $request, string $field): string
    {
        $file = $request->file($field);

        $name = now()->format('Y-m-d') . '-' . uniqid() . '.' . $file->getClientOriginalExtension();

        $file->storeAs('public/delivery-men', $name);

        return $name;
    }

    private function uploadIdentityImages(Request $request): string
    {
        $files = $request->file('identity_image');
        $files = is_array($files) ? $files : [$files];

        $images = [];

        foreach ($files as $file) {
            if (!$file) {
                continue;
            }

            $name = now()->format('Y-m-d') . '-' . uniqid() . '.' . $file->getClientOriginalExtension();

            $file->storeAs('public/delivery-men/identity', $name);

            $images[] = [
                'img' => $name,
                'storage' => 'public',
            ];
        }

        return json_encode($images);
    }
}