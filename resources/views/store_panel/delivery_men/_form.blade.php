@csrf

<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <div>
        <label class="block text-sm font-bold text-gray-700 mb-1">First Name</label>
        <input type="text" name="f_name" value="{{ old('f_name', $deliveryMan->f_name) }}"
            class="w-full border border-gray-300 rounded-lg px-3 py-2">
        @error('f_name')
            <div class="text-red-600 text-xs mt-1">{{ $message }}</div>
        @enderror
    </div>

    <div>
        <label class="block text-sm font-bold text-gray-700 mb-1">Last Name</label>
        <input type="text" name="l_name" value="{{ old('l_name', $deliveryMan->l_name) }}"
            class="w-full border border-gray-300 rounded-lg px-3 py-2">
        @error('l_name')
            <div class="text-red-600 text-xs mt-1">{{ $message }}</div>
        @enderror
    </div>

    <div>
        <label class="block text-sm font-bold text-gray-700 mb-1">
            Phone <span class="text-red-600">*</span>
        </label>
        <input type="text" name="phone" value="{{ old('phone', $deliveryMan->phone) }}"
            class="w-full border border-gray-300 rounded-lg px-3 py-2" required>
        @error('phone')
            <div class="text-red-600 text-xs mt-1">{{ $message }}</div>
        @enderror
    </div>

    <div>
        <label class="block text-sm font-bold text-gray-700 mb-1">Email</label>
        <input type="email" name="email" value="{{ old('email', $deliveryMan->email) }}"
            class="w-full border border-gray-300 rounded-lg px-3 py-2">
        @error('email')
            <div class="text-red-600 text-xs mt-1">{{ $message }}</div>
        @enderror
    </div>

    <div>
        <label class="block text-sm font-bold text-gray-700 mb-1">
            Password {{ $deliveryMan->exists ? '(leave blank to keep old)' : '*' }}
        </label>
        <input type="password" name="password" class="w-full border border-gray-300 rounded-lg px-3 py-2"
            {{ $deliveryMan->exists ? '' : 'required' }}>
        @error('password')
            <div class="text-red-600 text-xs mt-1">{{ $message }}</div>
        @enderror
    </div>

    <div>
        <label class="block text-sm font-bold text-gray-700 mb-1">Vehicle</label>
        <select name="vehicle_id" class="w-full border border-gray-300 rounded-lg px-3 py-2">
            <option value="">Select vehicle</option>

            @isset($vehicles)
                @foreach ($vehicles as $vehicle)
                    <option value="{{ $vehicle->id }}" @selected((string) old('vehicle_id', $deliveryMan->vehicle_id) === (string) $vehicle->id)>
                        {{ $vehicle->name ?? 'Vehicle #' . $vehicle->id }}
                        @if (!empty($vehicle->vehicle_number))
                            — {{ $vehicle->vehicle_number }}
                        @elseif (!empty($vehicle->plate_number))
                            — {{ $vehicle->plate_number }}
                        @endif
                    </option>
                @endforeach
            @endisset
        </select>
        @error('vehicle_id')
            <div class="text-red-600 text-xs mt-1">{{ $message }}</div>
        @enderror
    </div>

    <div>
        <label class="block text-sm font-bold text-gray-700 mb-1">Application Status</label>
        <select name="application_status" class="w-full border border-gray-300 rounded-lg px-3 py-2">
            <option value="approved" @selected(old('application_status', $deliveryMan->application_status) === 'approved')>
                Approved
            </option>
            <option value="pending" @selected(old('application_status', $deliveryMan->application_status) === 'pending')>
                Pending
            </option>
            <option value="denied" @selected(old('application_status', $deliveryMan->application_status) === 'denied')>
                Denied
            </option>
        </select>
        @error('application_status')
            <div class="text-red-600 text-xs mt-1">{{ $message }}</div>
        @enderror
    </div>

    <div>
        <label class="block text-sm font-bold text-gray-700 mb-1">Identity Type</label>
        <input type="text" name="identity_type" value="{{ old('identity_type', $deliveryMan->identity_type) }}"
            class="w-full border border-gray-300 rounded-lg px-3 py-2" placeholder="passport / nid">
        @error('identity_type')
            <div class="text-red-600 text-xs mt-1">{{ $message }}</div>
        @enderror
    </div>

    <div>
        <label class="block text-sm font-bold text-gray-700 mb-1">Identity Number</label>
        <input type="text" name="identity_number"
            value="{{ old('identity_number', $deliveryMan->identity_number) }}"
            class="w-full border border-gray-300 rounded-lg px-3 py-2">
        @error('identity_number')
            <div class="text-red-600 text-xs mt-1">{{ $message }}</div>
        @enderror
    </div>

    <div>
        <label class="block text-sm font-bold text-gray-700 mb-1">Profile Image</label>
        <input type="file" name="image" accept="image/*"
            class="w-full border border-gray-300 rounded-lg px-3 py-2 bg-white">
        @error('image')
            <div class="text-red-600 text-xs mt-1">{{ $message }}</div>
        @enderror
    </div>

    <div>
        <label class="block text-sm font-bold text-gray-700 mb-1">Identity Images</label>
        <input type="file" name="identity_image[]" accept="image/*" multiple
            class="w-full border border-gray-300 rounded-lg px-3 py-2 bg-white">
        @error('identity_image')
            <div class="text-red-600 text-xs mt-1">{{ $message }}</div>
        @enderror
        @error('identity_image.*')
            <div class="text-red-600 text-xs mt-1">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-5">
    <label class="flex items-center gap-2 bg-gray-50 border rounded-lg px-3 py-2">
        <input type="hidden" name="status" value="0">
        <input type="checkbox" name="status" value="1" @checked(old('status', $deliveryMan->status ?? 1))>
        <span class="font-bold text-sm">Status Enabled</span>
    </label>

    <label class="flex items-center gap-2 bg-gray-50 border rounded-lg px-3 py-2">
        <input type="hidden" name="active" value="0">
        <input type="checkbox" name="active" value="1" @checked(old('active', $deliveryMan->active ?? 1))>
        <span class="font-bold text-sm">Active</span>
    </label>

    <label class="flex items-center gap-2 bg-gray-50 border rounded-lg px-3 py-2">
        <input type="hidden" name="earning" value="0">
        <input type="checkbox" name="earning" value="1" @checked(old('earning', $deliveryMan->earning ?? 1))>
        <span class="font-bold text-sm">Earning Enabled</span>
    </label>
</div>

<div class="flex justify-end gap-2 mt-6">
    <a href="{{ route('store-panel.delivery-men.index') }}" class="px-4 py-2 border rounded-lg font-bold hover:bg-gray-50">
        Cancel
    </a>

    <button type="submit" class="px-4 py-2 bg-[#107980] text-white rounded-lg font-bold hover:bg-[#0d665d]">
        Save Delivery Man
    </button>
</div>
