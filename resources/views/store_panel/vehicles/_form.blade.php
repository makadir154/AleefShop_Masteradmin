@csrf

<div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
    <div class="lg:col-span-2 bg-white border border-gray-200 rounded-xl p-4 shadow-sm">
        <h3 class="font-bold text-gray-900 mb-4">Vehicle Information</h3>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Vehicle Name <span class="text-red-500">*</span></label>
                <input type="text" name="name" value="{{ old('name', $vehicle->name) }}" class="w-full border border-gray-300 rounded-lg px-3 py-2" required placeholder="e.g. Bike 01">
                @error('name') <div class="text-red-600 text-xs mt-1">{{ $message }}</div> @enderror
            </div>

            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Code</label>
                <input type="text" name="code" value="{{ old('code', $vehicle->code) }}" class="w-full border border-gray-300 rounded-lg px-3 py-2" placeholder="VH-001">
                @error('code') <div class="text-red-600 text-xs mt-1">{{ $message }}</div> @enderror
            </div>

            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Type <span class="text-red-500">*</span></label>
                <select name="type" class="w-full border border-gray-300 rounded-lg px-3 py-2" required>
                    @foreach($types as $key => $label)
                        <option value="{{ $key }}" @selected(old('type', $vehicle->type) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('type') <div class="text-red-600 text-xs mt-1">{{ $message }}</div> @enderror
            </div>

            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Ownership</label>
                <select name="ownership_type" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                    @foreach($ownershipTypes as $key => $label)
                        <option value="{{ $key }}" @selected(old('ownership_type', $vehicle->ownership_type) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('ownership_type') <div class="text-red-600 text-xs mt-1">{{ $message }}</div> @enderror
            </div>

            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Brand</label>
                <input type="text" name="brand" value="{{ old('brand', $vehicle->brand) }}" class="w-full border border-gray-300 rounded-lg px-3 py-2" placeholder="Honda / Yamaha">
                @error('brand') <div class="text-red-600 text-xs mt-1">{{ $message }}</div> @enderror
            </div>

            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Model</label>
                <input type="text" name="model" value="{{ old('model', $vehicle->model) }}" class="w-full border border-gray-300 rounded-lg px-3 py-2" placeholder="Model name">
                @error('model') <div class="text-red-600 text-xs mt-1">{{ $message }}</div> @enderror
            </div>

            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Color</label>
                <input type="text" name="color" value="{{ old('color', $vehicle->color) }}" class="w-full border border-gray-300 rounded-lg px-3 py-2" placeholder="Black">
                @error('color') <div class="text-red-600 text-xs mt-1">{{ $message }}</div> @enderror
            </div>

            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Fuel Type</label>
                <select name="fuel_type" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                    @foreach($fuelTypes as $key => $label)
                        <option value="{{ $key }}" @selected(old('fuel_type', $vehicle->fuel_type) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('fuel_type') <div class="text-red-600 text-xs mt-1">{{ $message }}</div> @enderror
            </div>
        </div>
    </div>

    <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm">
        <h3 class="font-bold text-gray-900 mb-4">Status & Files</h3>

        <label class="flex items-center gap-2 mb-4">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $vehicle->is_active ?? true))>
            <span class="font-semibold text-sm text-gray-700">Active vehicle</span>
        </label>

        <div class="mb-4">
            <label class="block text-sm font-semibold text-gray-700 mb-1">Vehicle Image</label>
            <input type="file" name="image" class="w-full border border-gray-300 rounded-lg px-3 py-2" accept="image/*">
            @if($vehicle->image)
                <div class="mt-2">
                    <img src="{{ asset('storage/'.$vehicle->image) }}" class="h-20 w-20 rounded-lg object-cover border" alt="Vehicle">
                </div>
            @endif
            @error('image') <div class="text-red-600 text-xs mt-1">{{ $message }}</div> @enderror
        </div>

        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">Document</label>
            <input type="file" name="document_path" class="w-full border border-gray-300 rounded-lg px-3 py-2" accept=".pdf,image/*">
            @if($vehicle->document_path)
                <a href="{{ asset('storage/'.$vehicle->document_path) }}" target="_blank" class="text-sm text-blue-600 mt-2 inline-block">View current document</a>
            @endif
            @error('document_path') <div class="text-red-600 text-xs mt-1">{{ $message }}</div> @enderror
        </div>
    </div>
</div>

<div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm mt-4">
    <h3 class="font-bold text-gray-900 mb-4">Registration & Capacity</h3>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">Registration No</label>
            <input type="text" name="registration_no" value="{{ old('registration_no', $vehicle->registration_no) }}" class="w-full border border-gray-300 rounded-lg px-3 py-2">
            @error('registration_no') <div class="text-red-600 text-xs mt-1">{{ $message }}</div> @enderror
        </div>

        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">License Plate</label>
            <input type="text" name="license_plate" value="{{ old('license_plate', $vehicle->license_plate) }}" class="w-full border border-gray-300 rounded-lg px-3 py-2">
            @error('license_plate') <div class="text-red-600 text-xs mt-1">{{ $message }}</div> @enderror
        </div>

        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">Capacity KG</label>
            <input type="number" step="0.01" min="0" name="capacity_kg" value="{{ old('capacity_kg', $vehicle->capacity_kg) }}" class="w-full border border-gray-300 rounded-lg px-3 py-2">
            @error('capacity_kg') <div class="text-red-600 text-xs mt-1">{{ $message }}</div> @enderror
        </div>

        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">Max Orders</label>
            <input type="number" min="0" name="max_orders" value="{{ old('max_orders', $vehicle->max_orders) }}" class="w-full border border-gray-300 rounded-lg px-3 py-2">
            @error('max_orders') <div class="text-red-600 text-xs mt-1">{{ $message }}</div> @enderror
        </div>

        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">Chassis No</label>
            <input type="text" name="chassis_no" value="{{ old('chassis_no', $vehicle->chassis_no) }}" class="w-full border border-gray-300 rounded-lg px-3 py-2">
            @error('chassis_no') <div class="text-red-600 text-xs mt-1">{{ $message }}</div> @enderror
        </div>

        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">Engine No</label>
            <input type="text" name="engine_no" value="{{ old('engine_no', $vehicle->engine_no) }}" class="w-full border border-gray-300 rounded-lg px-3 py-2">
            @error('engine_no') <div class="text-red-600 text-xs mt-1">{{ $message }}</div> @enderror
        </div>
    </div>
</div>

<div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm mt-4">
    <h3 class="font-bold text-gray-900 mb-4">Important Dates</h3>

    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">Purchase Date</label>
            <input type="date" name="purchase_date" value="{{ old('purchase_date', optional($vehicle->purchase_date)->format('Y-m-d')) }}" class="w-full border border-gray-300 rounded-lg px-3 py-2">
        </div>

        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">Insurance Expire</label>
            <input type="date" name="insurance_expire_date" value="{{ old('insurance_expire_date', optional($vehicle->insurance_expire_date)->format('Y-m-d')) }}" class="w-full border border-gray-300 rounded-lg px-3 py-2">
        </div>

        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">Fitness Expire</label>
            <input type="date" name="fitness_expire_date" value="{{ old('fitness_expire_date', optional($vehicle->fitness_expire_date)->format('Y-m-d')) }}" class="w-full border border-gray-300 rounded-lg px-3 py-2">
        </div>

        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">Tax Token Expire</label>
            <input type="date" name="tax_token_expire_date" value="{{ old('tax_token_expire_date', optional($vehicle->tax_token_expire_date)->format('Y-m-d')) }}" class="w-full border border-gray-300 rounded-lg px-3 py-2">
        </div>
    </div>

    <div class="mt-4">
        <label class="block text-sm font-semibold text-gray-700 mb-1">Note</label>
        <textarea name="note" rows="3" class="w-full border border-gray-300 rounded-lg px-3 py-2" placeholder="Any vehicle note...">{{ old('note', $vehicle->note) }}</textarea>
    </div>
</div>

<div class="mt-4 flex justify-end gap-2">
    <a href="{{ route('store-panel.vehicles.index') }}" class="px-4 py-2 rounded-lg border border-gray-300 bg-white font-semibold">Cancel</a>
    <button type="submit" class="px-5 py-2 rounded-lg bg-[#006a62] text-white font-bold">Save Vehicle</button>
</div>
