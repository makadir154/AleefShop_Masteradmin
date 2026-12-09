@csrf
@if($warehouse->exists) @method('PUT') @endif
<div class="grid md:grid-cols-2 xl:grid-cols-3 gap-2">
    <div><label class="sp-label">Warehouse Name *</label><input name="name" value="{{ old('name',$warehouse->name) }}" required class="sp-input" placeholder="Warehouse name"></div>
    <div><label class="sp-label">Code</label><input name="code" value="{{ old('code',$warehouse->code) }}" class="sp-input" placeholder="Auto code if blank"></div>
    <div><label class="sp-label">Type *</label><select name="type" class="sp-input"><option value="main" @selected(old('type',$warehouse->type)==='main')>Main</option><option value="branch" @selected(old('type',$warehouse->type)==='branch')>Branch</option><option value="vendor" @selected(old('type',$warehouse->type)==='vendor')>Vendor</option><option value="3pl" @selected(old('type',$warehouse->type)==='3pl')>3PL</option></select></div>
    <div><label class="sp-label">Branch</label><select name="branch_id" class="sp-input"><option value="">No branch assigned</option>@foreach(($branches ?? collect()) as $branch)<option value="{{ $branch->id }}" @selected((string) old('branch_id',$warehouse->branch_id)===(string) $branch->id)>{{ $branch->name }}</option>@endforeach</select></div>
    <div><label class="sp-label">Contact Person</label><input name="contact_person" value="{{ old('contact_person',$warehouse->contact_person) }}" class="sp-input"></div>
    <div><label class="sp-label">Phone</label><input name="phone" value="{{ old('phone',$warehouse->phone) }}" class="sp-input"></div>
    <div><label class="sp-label">Email</label><input type="email" name="email" value="{{ old('email',$warehouse->email) }}" class="sp-input"></div>
    <div><label class="sp-label">Country Code</label><input name="country_code" value="{{ old('country_code',$warehouse->country_code) }}" maxlength="3" class="sp-input"></div>
    <div><label class="sp-label">Currency Code</label><input name="currency_code" value="{{ old('currency_code',$warehouse->currency_code) }}" maxlength="3" class="sp-input"></div>
    <div class="xl:col-span-3"><label class="sp-label">Address</label><textarea name="address" rows="3" class="sp-textarea">{{ old('address',$warehouse->address) }}</textarea></div>
    <div class="xl:col-span-3"><label class="sp-label">Notes</label><textarea name="notes" rows="2" class="sp-textarea">{{ old('notes',$warehouse->notes) }}</textarea></div>
</div>
<div class="flex flex-wrap gap-4 mt-3">
    <label class="inline-flex items-center gap-2"><input type="checkbox" name="is_default" value="1" @checked(old('is_default',$warehouse->is_default))> Default Warehouse</label>
    <label class="inline-flex items-center gap-2"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked(old('is_active',$warehouse->exists ? $warehouse->is_active : true))> Active</label>
</div>
<div class="flex justify-end gap-2 mt-3"><a href="{{ route('store-panel.inventory.warehouses.index') }}" class="sp-btn sp-btn-secondary">Cancel</a><button class="sp-btn">{{ $warehouse->exists ? 'Update Warehouse' : 'Save Warehouse' }}</button></div>
