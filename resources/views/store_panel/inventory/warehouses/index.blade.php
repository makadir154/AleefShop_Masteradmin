@extends('store-panel::layouts.app')

@section('content')
<div class="p-6 space-y-6">
    <div>
        <h1 class="text-2xl font-black text-slate-900">Warehouses</h1>
        <p class="text-slate-500">Store-wise warehouse/branch stock locations.</p>
    </div>

    @include('store-panel::inventory._flash')

    <div class="bg-white rounded-2xl shadow p-5">
        <h2 class="font-black mb-4">Create Warehouse</h2>
        <form method="POST" action="{{ route('store-panel.inventory.warehouses.store') }}" class="grid md:grid-cols-4 gap-3">
            @csrf
            <input name="name" required placeholder="Warehouse name" class="border rounded-xl px-3 py-2">
            <input name="code" placeholder="Auto code if blank" class="border rounded-xl px-3 py-2">
            <select name="type" class="border rounded-xl px-3 py-2">
                <option value="main">Main</option>
                <option value="branch">Branch</option>
                <option value="vendor">Vendor</option>
                <option value="3pl">3PL</option>
            </select>
            <input name="phone" placeholder="Phone" class="border rounded-xl px-3 py-2">
            <input name="contact_person" placeholder="Contact person" class="border rounded-xl px-3 py-2">
            <input name="email" placeholder="Email" class="border rounded-xl px-3 py-2">
            <input name="country_code" placeholder="Country code" class="border rounded-xl px-3 py-2">
            <input name="currency_code" placeholder="Currency code" class="border rounded-xl px-3 py-2">
            <textarea name="address" placeholder="Address" class="border rounded-xl px-3 py-2 md:col-span-3"></textarea>
            <label class="flex items-center gap-2 text-sm font-bold"><input type="checkbox" name="is_default" value="1"> Default</label>
            <button class="bg-emerald-600 text-white font-black rounded-xl px-4 py-2">Save Warehouse</button>
        </form>
    </div>

    <div class="bg-white rounded-2xl shadow overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-slate-100 text-slate-700">
                <tr><th class="p-3 text-left">Name</th><th class="p-3">Code</th><th class="p-3">Type</th><th class="p-3">Stocks</th><th class="p-3">Status</th><th class="p-3">Action</th></tr>
            </thead>
            <tbody>
                @forelse($warehouses as $warehouse)
                    <tr class="border-t">
                        <td class="p-3 font-bold">{{ $warehouse->name }}</td>
                        <td class="p-3 text-center">{{ $warehouse->code }}</td>
                        <td class="p-3 text-center">{{ strtoupper($warehouse->type) }}</td>
                        <td class="p-3 text-center">{{ $warehouse->stocks_count }}</td>
                        <td class="p-3 text-center">{{ $warehouse->is_active ? 'Active' : 'Inactive' }}</td>
                        <td class="p-3 text-center">
                            <form method="POST" action="{{ route('store-panel.inventory.warehouses.destroy', $warehouse) }}" onsubmit="return confirm('Delete warehouse?')">
                                @csrf @method('DELETE')
                                <button class="text-red-600 font-bold">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-6 text-center text-slate-500">No warehouse found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $warehouses->links() }}
</div>
@endsection
