@extends('store-panel::layouts.app')
@section('content')
<div class="sp-compact-page">
    <div class="sp-page-head">
        <div><h1>Warehouse Stocks</h1><p>View on-hand, reserved and available stock by warehouse and product variant.</p></div>
        <span class="text-slate-500 whitespace-nowrap">{{ number_format($stocks->total()) }} stock records</span>
    </div>
    @include('store-panel::inventory._flash')
    <form method="GET" action="{{ route('store-panel.inventory.stocks.index') }}" class="sp-filter-bar mb-2">
        <div class="w-full sm:w-72">
            <label class="sp-label" for="stock-search">Product search</label>
            <input id="stock-search" name="q" value="{{ request('q') }}" class="sp-input" placeholder="Name, product code, SKU or barcode">
        </div>
        <div class="w-full sm:w-48">
            <label class="sp-label" for="warehouse-filter">Warehouse</label>
            <select id="warehouse-filter" name="warehouse_id" class="sp-input">
                <option value="">All warehouses</option>
                @foreach($warehouses as $warehouse)
                    <option value="{{ $warehouse->id }}" @selected(request('warehouse_id') == $warehouse->id)>{{ $warehouse->name }}</option>
                @endforeach
            </select>
        </div>
        @if(request()->filled('product_id'))<input type="hidden" name="product_id" value="{{ request('product_id') }}">@endif
        <label class="flex items-center gap-2 h-[30px] px-2 whitespace-nowrap"><input type="checkbox" name="low_stock" value="1" @checked(request('low_stock'))> Low stock only</label>
        <button type="submit" class="sp-btn">Filter</button>
        <a href="{{ route('store-panel.inventory.stocks.index') }}" class="sp-btn sp-btn-secondary">Reset</a>
    </form>
    <div class="sp-table-card">
        <div class="sp-table-scroll" style="overflow-x:auto">
            <table class="w-full" style="min-width:900px">
                <thead><tr>
                    <th style="width:44px;text-align:center">SL</th><th>Warehouse</th><th>Product</th><th>Variant</th>
                    <th style="text-align:right;width:100px">Qty</th><th style="text-align:right;width:100px">Reserved</th><th style="text-align:right;width:100px">Available</th><th style="text-align:right;width:110px">Avg Cost</th>
                    @if($canViewLedger)<th style="width:112px;text-align:center">Action</th>@endif
                </tr></thead>
                <tbody>
                    @forelse($stocks as $row)
                        @php($isLow = (float) $row->qty <= (float) $row->reorder_point)
                        <tr>
                            <td style="text-align:center">{{ $stocks->firstItem() + $loop->index }}</td>
                            <td>{{ $row->warehouse?->name ?? '—' }}</td>
                            <td><strong>{{ $row->product?->name ?? 'Product #'.$row->product_id }}</strong>
                                @if($row->product?->product_code || $row->product?->sku)<div class="text-slate-500 text-xs">{{ implode(' · ', array_filter([$row->product?->product_code, $row->product?->sku])) }}</div>@endif
                            </td>
                            <td>{{ $row->variant?->name ?? ($row->product_variant_id ? 'Variant #'.$row->product_variant_id : '—') }}
                                @if($row->variant?->sku)<div class="text-slate-500 text-xs">{{ $row->variant->sku }}</div>@endif
                            </td>
                            <td style="text-align:right;font-variant-numeric:tabular-nums" class="font-semibold {{ $isLow ? 'text-red-700' : '' }}">{{ number_format((float) $row->qty, 2) }}</td>
                            <td style="text-align:right;font-variant-numeric:tabular-nums">{{ number_format((float) $row->reserved_qty, 2) }}</td>
                            <td style="text-align:right;font-variant-numeric:tabular-nums" class="font-bold {{ (float) $row->available_qty > 0 ? 'text-emerald-700' : 'text-red-700' }}">{{ number_format((float) $row->available_qty, 2) }}</td>
                            <td style="text-align:right;font-variant-numeric:tabular-nums">{{ number_format((float) $row->avg_cost, 2) }}</td>
                            @if($canViewLedger)<td style="text-align:center"><a href="{{ route('store-panel.inventory.stocks.ledger', ['stock' => $row->id]) }}" class="sp-btn sp-btn-secondary whitespace-nowrap" style="min-height:25px">Stock Ledger</a></td>@endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ $canViewLedger ? 9 : 8 }}" style="text-align:center;padding:20px" class="text-slate-500">No stock records found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-2">{{ $stocks->links() }}</div>
</div>
@endsection
