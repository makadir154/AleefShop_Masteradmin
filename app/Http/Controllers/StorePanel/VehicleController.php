<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class VehicleController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        $type = $request->get('type');
        $status = $request->get('status');

        $vehicles = Vehicle::query()
            ->withCount('deliveryMen')
            ->when($q, function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('name', 'like', "%{$q}%")
                        ->orWhere('code', 'like', "%{$q}%")
                        ->orWhere('brand', 'like', "%{$q}%")
                        ->orWhere('model', 'like', "%{$q}%")
                        ->orWhere('registration_no', 'like', "%{$q}%")
                        ->orWhere('license_plate', 'like', "%{$q}%")
                        ->orWhere('chassis_no', 'like', "%{$q}%")
                        ->orWhere('engine_no', 'like', "%{$q}%");
                });
            })
            ->when($type, fn ($query) => $query->where('type', $type))
            ->when($status !== null && $status !== '', fn ($query) => $query->where('is_active', (int) $status))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('store-panel::vehicles.index', [
            'vehicles' => $vehicles,
            'types' => $this->vehicleTypes(),
        ]);
    }

    public function create()
    {
        return view('store-panel::vehicles.create', [
            'vehicle' => new Vehicle(['is_active' => true, 'type' => 'bike', 'fuel_type' => 'petrol', 'ownership_type' => 'own']),
            'types' => $this->vehicleTypes(),
            'fuelTypes' => $this->fuelTypes(),
            'ownershipTypes' => $this->ownershipTypes(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['image'] = $this->uploadFile($request, 'image', 'vehicles/images');
        $data['document_path'] = $this->uploadFile($request, 'document_path', 'vehicles/documents');
        $data['is_active'] = $request->boolean('is_active');

        $vehicle = Vehicle::create($data);

        return redirect()
            ->route('store-panel.vehicles.show', $vehicle)
            ->with('success', 'Vehicle created successfully.');
    }

    public function show(Vehicle $vehicle)
    {
        $vehicle->load('deliveryMen');

        return view('store-panel::vehicles.show', compact('vehicle'));
    }

    public function edit(Vehicle $vehicle)
    {
        return view('store-panel::vehicles.edit', [
            'vehicle' => $vehicle,
            'types' => $this->vehicleTypes(),
            'fuelTypes' => $this->fuelTypes(),
            'ownershipTypes' => $this->ownershipTypes(),
        ]);
    }

    public function update(Request $request, Vehicle $vehicle)
    {
        $data = $this->validated($request, $vehicle);

        if ($request->hasFile('image')) {
            $this->deleteFile($vehicle->image);
            $data['image'] = $this->uploadFile($request, 'image', 'vehicles/images');
        }

        if ($request->hasFile('document_path')) {
            $this->deleteFile($vehicle->document_path);
            $data['document_path'] = $this->uploadFile($request, 'document_path', 'vehicles/documents');
        }

        $data['is_active'] = $request->boolean('is_active');
        $vehicle->update($data);

        return redirect()
            ->route('store-panel.vehicles.show', $vehicle)
            ->with('success', 'Vehicle updated successfully.');
    }

    public function destroy(Vehicle $vehicle)
    {
        if ($vehicle->deliveryMen()->exists()) {
            return back()->with('error', 'This vehicle is assigned to delivery man. Remove assignment first.');
        }

        $this->deleteFile($vehicle->image);
        $this->deleteFile($vehicle->document_path);
        $vehicle->delete();

        return redirect()
            ->route('store-panel.vehicles.index')
            ->with('success', 'Vehicle deleted successfully.');
    }

    private function validated(Request $request, ?Vehicle $vehicle = null): array
    {
        $id = $vehicle?->id;

        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['nullable', 'string', 'max:60', Rule::unique('vehicles', 'code')->ignore($id)],
            'type' => ['required', Rule::in(array_keys($this->vehicleTypes()))],
            'brand' => ['nullable', 'string', 'max:120'],
            'model' => ['nullable', 'string', 'max:120'],
            'color' => ['nullable', 'string', 'max:80'],
            'registration_no' => ['nullable', 'string', 'max:120', Rule::unique('vehicles', 'registration_no')->ignore($id)],
            'license_plate' => ['nullable', 'string', 'max:120', Rule::unique('vehicles', 'license_plate')->ignore($id)],
            'chassis_no' => ['nullable', 'string', 'max:120'],
            'engine_no' => ['nullable', 'string', 'max:120'],
            'fuel_type' => ['required', Rule::in(array_keys($this->fuelTypes()))],
            'ownership_type' => ['required', Rule::in(array_keys($this->ownershipTypes()))],
            'capacity_kg' => ['nullable', 'numeric', 'min:0'],
            'max_orders' => ['nullable', 'integer', 'min:0'],
            'purchase_date' => ['nullable', 'date'],
            'insurance_expire_date' => ['nullable', 'date'],
            'fitness_expire_date' => ['nullable', 'date'],
            'tax_token_expire_date' => ['nullable', 'date'],
            'image' => ['nullable', 'image', 'max:2048'],
            'document_path' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:4096'],
            'note' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['nullable', 'boolean'],
        ]);
    }

    private function uploadFile(Request $request, string $field, string $path): ?string
    {
        if (! $request->hasFile($field)) {
            return null;
        }

        return $request->file($field)->store($path, 'public');
    }

    private function deleteFile(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    private function vehicleTypes(): array
    {
        return [
            'bike' => 'Bike',
            'cycle' => 'Cycle',
            'car' => 'Car',
            'van' => 'Van',
            'truck' => 'Truck',
            'other' => 'Other',
        ];
    }

    private function fuelTypes(): array
    {
        return [
            'petrol' => 'Petrol',
            'diesel' => 'Diesel',
            'cng' => 'CNG',
            'electric' => 'Electric',
            'hybrid' => 'Hybrid',
            'none' => 'None',
            'other' => 'Other',
        ];
    }

    private function ownershipTypes(): array
    {
        return [
            'own' => 'Own',
            'rented' => 'Rented',
            'leased' => 'Leased',
            'other' => 'Other',
        ];
    }
}
