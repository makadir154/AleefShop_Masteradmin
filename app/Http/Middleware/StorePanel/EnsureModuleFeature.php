<?php

namespace App\Http\Middleware\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;
use App\Services\EffectiveCapabilityResolver;
use App\Services\ScopePolicyResolver;
use App\Services\SubscriptionEntitlementResolver;
use Closure;
use Illuminate\Http\Request;

class EnsureModuleFeature
{
    public function handle(Request $request, Closure $next)
    {
        $name = (string) optional($request->route())->getName();
        $name = str_starts_with($name, 'store-panel.') ? substr($name, 12) : $name;

        $module = storeConfigHelper::module();
        $storeContext = storeConfigHelper::store();
        if (! $module || ! $storeContext || (int) $module->status !== 1) {
            abort(403, 'This business module is disabled by the AleefShop Global Admin or no Store is selected.');
        }

        $storeScopes = app(ScopePolicyResolver::class)->scopesForEntity('store', (int) $storeContext->id);

        // Module selection is already bound to stores.module_id. Check the
        // module's geographic/scope policy here, and validate the existing
        // subscription record separately. Do not treat a module id as a
        // package capability key: legacy plans are module-bound, not keyed by
        // an invented module.available.{id} entitlement.
        $modulePolicy = app(ScopePolicyResolver::class)->resolve(
            'module.available.'.(int) $module->id,
            $storeScopes
        );
        if (! $modulePolicy['allowed']) {
            abort(403, 'This module is unavailable under the Global/Country/Zone policy.');
        }

        $subscription = app(SubscriptionEntitlementResolver::class)->subscriptionContext((int) $storeContext->id);
        if (! $subscription['store'] || ! $subscription['subscription_valid']) {
            abort(403, 'The Store subscription is missing, expired or its package is unavailable.');
        }
        if ((int) ($subscription['store']->module_id ?? 0) !== (int) $module->id) {
            abort(403, 'The selected Store does not belong to this business module.');
        }

        if ($this->isPosRoute($name) && ! storeConfigHelper::posEnabled()) {
            abort(403, 'POS is disabled for this store by the administrator.');
        }
        if ($this->isItemManagementRoute($name) && ! storeConfigHelper::itemManagementEnabled()) {
            abort(403, 'Product and item management is disabled for this store by the administrator.');
        }
        if ($this->isOnlineDeliveryAssignmentRoute($name) && ! storeConfigHelper::onlineDeliveryEnabled()) {
            abort(403, 'Online / E-commerce Delivery is disabled for this store. Enable it in Store Settings.');
        }
        if ($this->isSharedDeliveryRoute($name) && ! storeConfigHelper::deliveryEnabled()) {
            abort(403, 'Delivery is disabled for this store. Enable Home Delivery or Online Delivery in Store Settings.');
        }

        $platformCapabilities = $this->platformCapabilitiesForRoute($name);
        if (in_array('workflow.grn', $platformCapabilities, true) && ! storeConfigHelper::grnEnabled()) {
            abort(403, 'GRN is disabled in this Store\'s Business Settings. Direct Stock Update remains available when separately enabled.');
        }

        foreach ($platformCapabilities as $platformCapability) {
            $decision = app(EffectiveCapabilityResolver::class)->resolve(
                $platformCapability,
                $storeScopes,
                (int) $storeContext->id
            );
            if (! $decision['allowed']) {
                abort(403, 'This workflow or entry button is not available under the current Global/Country/Zone/Module policy or Store subscription.');
            }
        }

        $feature = $this->featureForRoute($name);
        if ($feature && !storeConfigHelper::supports($feature)) {
            abort(403, sprintf(
                '%s is not available for the %s module.',
                ucwords(str_replace('_', ' ', $feature)),
                storeConfigHelper::moduleLabel()
            ));
        }

        return $next($request);
    }

    private function platformCapabilitiesForRoute(string $route): array
    {
        if ($this->startsWithAny($route, ['grn.'])) {
            return ['workflow.grn', 'button.grn'];
        }
        if ($this->startsWithAny($route, ['purchase.', 'purchases.', 'purchase-orders.', 'purchase_returns.'])) {
            return ['workflow.purchase_orders', 'button.purchase_order'];
        }
        if ($this->startsWithAny($route, ['pos.', 'pos-registers.', 'pos-register-flow.'])) {
            return ['pos.registers'];
        }
        if ($this->startsWithAny($route, ['opening.stock.', 'direct-stock-update.'])) {
            return ['inventory.direct_stock_update', 'button.direct_stock_update'];
        }
        if ($this->startsWithAny($route, ['stock_adjustments.'])) {
            return ['inventory.stock_adjustment', 'button.stock_adjustment'];
        }
        if ($this->startsWithAny($route, ['inventory.stock-transfers.'])) {
            return ['inventory.stock_transfer', 'button.stock_transfer'];
        }
        if ($this->startsWithAny($route, ['batch-expiry-products.'])) {
            return ['inventory.batch_expiry', 'button.batch_management'];
        }
        if ($this->startsWithAny($route, ['pos-settings.negative-stock-policy.'])) {
            return ['inventory.negative_stock_sale', 'button.negative_stock'];
        }

        return [];
    }

    private function featureForRoute(string $route): ?string
    {
        if ($this->startsWithAny($route, ['pharmacy.', 'medicin-forms.', 'generics.'])) {
            return 'pharmacy';
        }
        if ($this->startsWithAny($route, ['restaurant.', 'restaurant-settings.', 'kitchen_production.', 'production.'])) {
            return 'restaurant';
        }
        if ($this->startsWithAny($route, ['courier.'])) {
            return 'courier';
        }
        if ($this->isOnlineDeliveryAssignmentRoute($route)) {
            return null;
        }
        if ($this->startsWithAny($route, ['ecommerce.'])) {
            return 'ecommerce';
        }
        if ($this->startsWithAny($route, ['pos-registers.', 'pos-register-flow.'])) {
            return 'pos_register';
        }
        if ($this->startsWithAny($route, ['pos.', 'pos_return.'])) {
            return 'general_pos';
        }

        return null;
    }

    private function isOnlineDeliveryAssignmentRoute(string $route): bool
    {
        return $this->startsWithAny($route, ['ecommerce.delivery_assignments.']);
    }

    private function isSharedDeliveryRoute(string $route): bool
    {
        return $this->startsWithAny($route, ['delivery-orders.', 'delivery-men.', 'vehicles.']);
    }

    private function isPosRoute(string $route): bool
    {
        return $this->startsWithAny($route, ['pos.', 'pos-registers.', 'pos-register-flow.', 'pos_return.', 'pharmacy.', 'restaurant.pos.']);
    }

    private function isItemManagementRoute(string $route): bool
    {
        return $this->startsWithAny($route, [
            'products.', 'categories.', 'brands.', 'product_units.', 'attributes.',
            'addons.', 'product-bundles.', 'products-quick.', 'products.quick_price.',
            'barcode_labels.', 'opening.stock.', 'stock_adjustments.',
        ]);
    }

    private function startsWithAny(string $value, array $prefixes): bool
    {
        foreach ($prefixes as $prefix) {
            if (str_starts_with($value, $prefix)) {
                return true;
            }
        }
        return false;
    }
}
