@php use Illuminate\Support\Facades\Route; @endphp
<div class="flex flex-wrap gap-2 text-[13px]">
    <a href="{{ route('store-panel.courier.shipments.index') }}" class="px-3 h-9 inline-flex items-center border {{ request()->routeIs('store-panel.courier.shipments.*') ? 'bg-gray-900 text-white border-gray-900' : 'bg-white border-gray-300 hover:bg-gray-50' }}">Shipments</a>
    <a href="{{ route('store-panel.courier.cargos.index') }}" class="px-3 h-9 inline-flex items-center border {{ request()->routeIs('store-panel.courier.cargos.*') ? 'bg-gray-900 text-white border-gray-900' : 'bg-white border-gray-300 hover:bg-gray-50' }}">Cargo Load/Receive</a>
    <a href="{{ route('store-panel.courier.delivery.index') }}" class="px-3 h-9 inline-flex items-center border {{ request()->routeIs('store-panel.courier.delivery.*') ? 'bg-gray-900 text-white border-gray-900' : 'bg-white border-gray-300 hover:bg-gray-50' }}">Customer Delivery</a>
    <a href="{{ route('store-panel.courier.payments.index') }}" class="px-3 h-9 inline-flex items-center border {{ request()->routeIs('store-panel.courier.payments.*') ? 'bg-gray-900 text-white border-gray-900' : 'bg-white border-gray-300 hover:bg-gray-50' }}">Payments</a>
    <a href="{{ route('store-panel.courier.branches.index') }}" class="px-3 h-9 inline-flex items-center border {{ request()->routeIs('store-panel.courier.branches.*') ? 'bg-gray-900 text-white border-gray-900' : 'bg-white border-gray-300 hover:bg-gray-50' }}">Branches</a>
    <a href="{{ route('store-panel.courier.services.index') }}" class="px-3 h-9 inline-flex items-center border {{ request()->routeIs('store-panel.courier.services.*') ? 'bg-gray-900 text-white border-gray-900' : 'bg-white border-gray-300 hover:bg-gray-50' }}">Services</a>
</div>
