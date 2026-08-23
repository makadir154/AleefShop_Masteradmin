<div class="r-topnav">
    <a href="{{ route('store-panel.restaurant.pos.order', array_filter(['register_session_id' => $openRegisterSession?->id])) }}" class="{{ request()->routeIs('store-panel.restaurant.pos.order') ? 'active' : '' }}">🍽 Order POS</a>
    @if($restaurantWorkflow['kitchen_screen_enabled'] ?? true)
    <a href="{{ route('store-panel.restaurant.pos.kitchen', array_filter(['register_session_id' => $openRegisterSession?->id])) }}" class="{{ request()->routeIs('store-panel.restaurant.pos.kitchen') ? 'active' : '' }}">👨‍🍳 Kitchen</a>
    @endif
    @if($restaurantWorkflow['ongoing_orders_enabled'] ?? true)
    <a href="{{ route('store-panel.restaurant.pos.ongoing', array_filter(['register_session_id' => $openRegisterSession?->id])) }}" class="{{ request()->routeIs('store-panel.restaurant.pos.ongoing') ? 'active' : '' }}">🧾 Ongoing Orders</a>
    @endif
    <a href="{{ route('store-panel.online-orders.index') }}" class="{{ request()->routeIs('store-panel.online-orders.*') ? 'active' : '' }}">🌐 Online Orders</a>
    <a href="{{ route('store-panel.pos-register-flow.start', array_filter(['manage'=>1, 'register_session_id'=>$openRegisterSession?->id])) }}">🧾 Register {{ isset($openRegisterSession) && $openRegisterSession ? '#'.$openRegisterSession->id : 'Closed' }}</a>
    <a href="{{ route('store-panel.restaurant-settings.edit') }}" class="{{ request()->routeIs('store-panel.restaurant-settings.*') ? 'active' : '' }}">⚙ Configuration</a>
</div>
