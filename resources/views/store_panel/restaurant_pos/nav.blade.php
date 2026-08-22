<div class="r-topnav">
    <a href="{{ route('store-panel.restaurant.pos.order') }}" class="{{ request()->routeIs('store-panel.restaurant.pos.order') ? 'active' : '' }}">🍽 Order POS</a>
    <a href="{{ route('store-panel.restaurant.pos.kitchen') }}" class="{{ request()->routeIs('store-panel.restaurant.pos.kitchen') ? 'active' : '' }}">👨‍🍳 Kitchen</a>
    <a href="{{ route('store-panel.restaurant.pos.ongoing') }}" class="{{ request()->routeIs('store-panel.restaurant.pos.ongoing') ? 'active' : '' }}">🧾 Ongoing Orders</a>
    <a href="{{ route('store-panel.online-orders.index') }}" class="{{ request()->routeIs('store-panel.online-orders.*') ? 'active' : '' }}">🌐 Online Orders</a>
</div>