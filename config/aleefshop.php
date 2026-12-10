<?php

return [
    // Register provider adapters by key. Each class must implement
    // App\Contracts\ShippingProviderAdapter and return a fresh quote.
    // No adapter is enabled by default; Global checkout stays blocked until
    // a verified carrier integration is configured.
    'shipping_provider_adapters' => [],
];
