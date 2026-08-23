@extends('store-panel::layouts.app')

@section('content')
<div class="flex-1 overflow-auto p-4 lg:p-8 bg-slate-50 min-h-screen">
    <div class="max-w-6xl mx-auto space-y-6">
        <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-3">
            <div><h1 class="text-3xl font-black tracking-tight text-slate-900">Restaurant Configuration</h1><p class="text-slate-500 mt-1">Store profile, order workflow, kitchen and payment behavior.</p></div>
            <a href="{{ route('store-panel.restaurant.pos.order') }}" class="inline-flex h-11 items-center justify-center px-5 rounded-lg bg-slate-900 text-white font-bold">Open Restaurant POS</a>
        </div>
        @if (session('success'))<div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 font-bold text-emerald-800">{{ session('success') }}</div>@endif
        @if ($errors->any())<div class="rounded-xl border border-red-200 bg-red-50 p-4 text-red-800"><ul class="list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

        <form method="POST" action="{{ route('store-panel.restaurant-settings.update') }}" enctype="multipart/form-data" class="space-y-6">
            @csrf @method('PUT')
            <section class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                <div class="px-6 py-5 border-b border-slate-200"><h2 class="text-lg font-black text-slate-900">Restaurant Profile</h2><p class="text-sm text-slate-500">Used on Restaurant POS, receipts and order print.</p></div>
                <div class="p-6 grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <div class="lg:col-span-2 grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div class="md:col-span-2"><label class="block text-sm font-bold mb-2">Restaurant Name *</label><input type="text" name="name" required value="{{ old('name', $setting?->name) }}" class="w-full h-11 px-3 rounded-lg border border-slate-300 focus:border-teal-700 focus:ring-2 focus:ring-teal-100 outline-none"></div>
                        <div class="md:col-span-2"><label class="block text-sm font-bold mb-2">Address</label><input type="text" name="address" value="{{ old('address', $setting?->address) }}" class="w-full h-11 px-3 rounded-lg border border-slate-300 focus:border-teal-700 outline-none"></div>
                        <div><label class="block text-sm font-bold mb-2">Mobile</label><input type="text" name="mobile" value="{{ old('mobile', $setting?->mobile) }}" class="w-full h-11 px-3 rounded-lg border border-slate-300 focus:border-teal-700 outline-none"></div>
                        <div><label class="block text-sm font-bold mb-2">Email</label><input type="email" name="email" value="{{ old('email', $setting?->email) }}" class="w-full h-11 px-3 rounded-lg border border-slate-300 focus:border-teal-700 outline-none"></div>
                    </div>
                    <div><label class="block text-sm font-bold mb-2">Logo</label><div class="rounded-xl border border-slate-200 bg-slate-50 p-4"><div class="h-32 flex items-center justify-center overflow-hidden rounded-lg bg-white border border-slate-200 mb-3">@if ($setting?->logo_path)<img src="{{ asset($setting->logo_path) }}" class="max-w-full max-h-full object-contain" alt="Restaurant logo">@else<span class="text-sm text-slate-400">No logo</span>@endif</div><input type="file" name="logo" accept="image/jpeg,image/png,image/webp" class="w-full text-sm"><div class="text-xs text-slate-500 mt-2">JPG, PNG or WEBP, maximum 2 MB.</div></div></div>
                </div>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                <div class="px-6 py-5 border-b border-slate-200"><h2 class="text-lg font-black text-slate-900">Order Workflow</h2><p class="text-sm text-slate-500">These settings apply only to this Restaurant store.</p></div>
                <div class="p-6 grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <div class="space-y-3">
                        @php $toggles = [
                            ['kitchen_screen_enabled','Kitchen screen','Show Kitchen in navigation and allow orders to be dispatched to kitchen.',true],
                            ['ongoing_orders_enabled','Ongoing orders','Show the live ongoing-order workspace and its navigation item.',true],
                            ['show_prepaid_payment','Show prepaid payment','Display online prepaid amount, total paid, due and payment method on orders.',true],
                            ['auto_send_to_kitchen','Auto-send saved orders','Automatically dispatch kitchen items immediately after an order is saved.',false],
                            ['allow_partial_payment','Allow partial payment','Allow an order to remain open after receiving less than the complete due.',true],
                            ['require_table_for_dine_in','Require dine-in table','Prevent a dine-in order from saving until a table is selected.',false],
                        ]; @endphp
                        @foreach($toggles as [$field,$title,$description,$default])
                            <label class="flex items-start gap-3 rounded-xl border border-slate-200 p-4 cursor-pointer hover:border-teal-300"><input type="checkbox" name="{{ $field }}" value="1" @checked(old($field, $setting?->{$field} ?? $default)) class="mt-1 h-5 w-5 rounded border-slate-300 text-teal-700 focus:ring-teal-600"><span><span class="block font-black text-slate-900">{{ $title }}</span><span class="block text-sm text-slate-500 mt-1">{{ $description }}</span></span></label>
                        @endforeach
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-5 h-fit space-y-5">
                        <div><label class="block text-sm font-bold mb-2">Default Order Type</label><select name="default_order_type" class="w-full h-11 px-3 rounded-lg border border-slate-300 bg-white">@foreach(['dine_in'=>'Dine In','takeaway'=>'Takeaway','delivery'=>'Delivery'] as $value=>$label)<option value="{{ $value }}" @selected(old('default_order_type', $setting?->default_order_type ?? 'dine_in') === $value)>{{ $label }}</option>@endforeach</select></div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div><label class="block text-sm font-bold mb-2">Kitchen Refresh</label><div class="relative"><input type="number" name="kitchen_refresh_seconds" min="5" max="300" required value="{{ old('kitchen_refresh_seconds', $setting?->kitchen_refresh_seconds ?? 30) }}" class="w-full h-11 px-3 pr-16 rounded-lg border border-slate-300 bg-white"><span class="absolute right-3 top-3 text-sm text-slate-400">sec</span></div></div>
                            <div><label class="block text-sm font-bold mb-2">Ongoing Refresh</label><div class="relative"><input type="number" name="ongoing_refresh_seconds" min="5" max="300" required value="{{ old('ongoing_refresh_seconds', $setting?->ongoing_refresh_seconds ?? 30) }}" class="w-full h-11 px-3 pr-16 rounded-lg border border-slate-300 bg-white"><span class="absolute right-3 top-3 text-sm text-slate-400">sec</span></div></div>
                        </div>
                        <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900"><b>Recommended:</b> Keep Kitchen and Ongoing enabled for full-service restaurants. Disable either screen for counter-service stores that do not use that step.</div>
                    </div>
                </div>
            </section>
            <div class="sticky bottom-4 flex justify-end"><button class="h-12 px-8 rounded-xl bg-teal-700 hover:bg-teal-800 text-white font-black shadow-lg">Save Restaurant Configuration</button></div>
        </form>
    </div>
</div>
@endsection
