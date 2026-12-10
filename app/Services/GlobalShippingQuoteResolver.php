<?php

namespace App\Services;

use App\Contracts\ShippingProviderAdapter;
use Illuminate\Support\Carbon;

class GlobalShippingQuoteResolver
{
    public function adapter(string $providerKey): ?ShippingProviderAdapter
    {
        $class = config('aleefshop.shipping_provider_adapters.'.trim($providerKey));
        if (! is_string($class) || $class === '' || ! class_exists($class)) {
            return null;
        }

        $adapter = app($class);

        return $adapter instanceof ShippingProviderAdapter ? $adapter : null;
    }

    public function available(?string $providerKey): bool
    {
        return is_string($providerKey)
            && trim($providerKey) !== ''
            && $this->adapter($providerKey) !== null;
    }

    public function quote(
        object $store,
        array $destination,
        array $orderContext,
        string $providerKey
    ): array {
        $adapter = $this->adapter($providerKey);
        if (! $adapter) {
            return [
                'allowed' => false,
                'reason' => 'global_shipping_provider_adapter_not_connected',
            ];
        }

        $result = $adapter->quote($store, $destination, $orderContext);
        if (! is_array($result) || ! ($result['success'] ?? false)) {
            return [
                'allowed' => false,
                'reason' => $result['reason'] ?? 'global_shipping_quote_failed',
            ];
        }

        if (! isset($result['quote_reference'], $result['amount'], $result['currency_code'])
            || ! is_numeric($result['amount'])
            || (float) $result['amount'] < 0
            || ! preg_match('/^[A-Z]{3}$/', strtoupper((string) $result['currency_code']))) {
            return [
                'allowed' => false,
                'reason' => 'global_shipping_quote_invalid',
            ];
        }

        if (! empty($result['expires_at']) && now()->greaterThanOrEqualTo(Carbon::parse($result['expires_at']))) {
            return [
                'allowed' => false,
                'reason' => 'global_shipping_quote_expired',
            ];
        }

        return [
            'allowed' => true,
            'provider_key' => $providerKey,
            'quote_reference' => (string) $result['quote_reference'],
            'amount' => round((float) $result['amount'], 4),
            'currency_code' => strtoupper((string) $result['currency_code']),
            'expires_at' => $result['expires_at'] ?? null,
            'estimated_delivery' => $result['estimated_delivery'] ?? null,
            'provider_payload' => $result['provider_payload'] ?? [],
        ];
    }
}
