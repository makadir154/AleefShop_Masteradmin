@extends('store-panel::layouts.app')
@section('content')
<div class="sp-compact-page max-w-[1100px] mx-auto">
    <div class="sp-page-head"><h1 class="font-black">{{ $branch->exists ? 'Edit Branch' : 'Add Branch' }}</h1><p class="text-gray-500">Configure a branch inside the current Store. The Store subscription controls additional branch capacity.</p></div>
    @if($errors->any())<div class="border bg-red-50 p-2 text-red-700 mb-2">{{ $errors->first() }}</div>@endif
    <div class="sp-form-panel">
        <form method="POST" action="{{ $branch->exists ? route('store-panel.inventory.branches.update',$branch) : route('store-panel.inventory.branches.store') }}">
            @csrf
            @if($branch->exists) @method('PUT') @endif
            <div class="grid md:grid-cols-2 xl:grid-cols-3 gap-2">
                <div><label class="sp-label">Branch Name *</label><input name="name" required maxlength="160" value="{{ old('name',$branch->name) }}" class="sp-input"></div>
                <div><label class="sp-label">Branch Code</label><input name="code" maxlength="64" value="{{ old('code',$branch->code) }}" class="sp-input" placeholder="Auto code if blank"></div>
                <div><label class="sp-label">Branch Type *</label><select name="branch_type" class="sp-input">
                    @foreach(['main'=>'Main / Default','retail'=>'Retail','warehouse'=>'Warehouse','pickup'=>'Pickup Point','service'=>'Service','office'=>'Office'] as $value=>$label)
                        <option value="{{ $value }}" @selected(old('branch_type',$branch->branch_type)===$value)>{{ $label }}</option>
                    @endforeach
                </select></div>
                <div><label class="sp-label">Country</label><select name="country_id" class="sp-input"><option value="">Select country</option>@foreach($countries as $item)<option value="{{ $item->id }}" @selected((string) old('country_id',$branch->country_id)===(string) $item->id)>{{ $item->name }}</option>@endforeach</select></div>
                <div><label class="sp-label">State / Province</label><select name="state_id" class="sp-input"><option value="">Select state</option>@foreach($states as $item)<option value="{{ $item->id }}" @selected((string) old('state_id',$branch->state_id)===(string) $item->id)>{{ $item->name }}</option>@endforeach</select></div>
                <div><label class="sp-label">City / District</label><select name="city_id" class="sp-input"><option value="">Select city</option>@foreach($cities as $item)<option value="{{ $item->id }}" @selected((string) old('city_id',$branch->city_id)===(string) $item->id)>{{ $item->name }}</option>@endforeach</select></div>
                <div><label class="sp-label">Zone / Area</label><select name="zone_id" class="sp-input"><option value="">Select zone</option>@foreach($zones as $item)<option value="{{ $item->id }}" @selected((string) old('zone_id',$branch->zone_id)===(string) $item->id)>{{ $item->name }}</option>@endforeach</select></div>
                <div><label class="sp-label">Country ISO2</label><input name="country_code" maxlength="2" value="{{ old('country_code',$branch->country_code) }}" class="sp-input" placeholder="BD / AE"></div>
                <div><label class="sp-label">Phone</label><input name="phone" maxlength="40" value="{{ old('phone',$branch->phone) }}" class="sp-input"></div>
                <div><label class="sp-label">Email</label><input type="email" name="email" maxlength="160" value="{{ old('email',$branch->email) }}" class="sp-input"></div>
                <div class="xl:col-span-3"><label class="sp-label">Address</label><textarea name="address" rows="3" class="sp-textarea">{{ old('address',$branch->address) }}</textarea></div>
            </div>
            <div class="flex flex-wrap gap-4 mt-3">
                <label class="inline-flex items-center gap-2"><input type="checkbox" name="is_default" value="1" @checked(old('is_default',$branch->is_default))> Main / Default Branch</label>
                <label class="inline-flex items-center gap-2"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked(old('is_active',$branch->exists ? $branch->is_active : true))> Active</label>
            </div>
            <div class="flex justify-end gap-2 mt-3">
                <a href="{{ route('store-panel.inventory.branches.index') }}" class="sp-btn sp-btn-secondary">Cancel</a>
                <button class="sp-btn">{{ $branch->exists ? 'Update Branch' : 'Save Branch' }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
