<?php

namespace App\Contracts;

interface ShippingProviderAdapter
{
    /**
     * Return a verified provider quote:
     * success, quote_reference, amount, currency_code, expires_at (optional),
     * estimated_delivery (optional), and provider_payload (optional).
     */
    public function quote(object $store, array $destination, array $orderContext): array;
}
