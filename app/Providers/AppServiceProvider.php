<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Traits\AddonHelper;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Config;
use App\CentralLogics\Helpers;

class AppServiceProvider extends ServiceProvider
{
    use AddonHelper;
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register(): void
    {
        // StorePanel helper files are loaded by the host application because the
        // supplied source archive does not include a Composer files-autoload section.
        foreach (glob(app_path('StorePanel/Helpers/*.php')) ?: [] as $helperFile) {
            require_once $helperFile;
        }

        // Laravel Horizon requires the Unix-only PCNTL extension. Keep it
        // optional so the application can be installed with XAMPP on Windows.
        if (PHP_OS_FAMILY !== 'Windows'
            && class_exists(\Laravel\Horizon\HorizonApplicationServiceProvider::class)) {
            $this->app->register(HorizonServiceProvider::class);
        }
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerStorePanelModuleConfiguration();
        $this->loadViewsFrom(resource_path('views/store_panel'), 'store-panel');

        // Keep Store Panel operational documents and the Rapid-style double-entry
        // ledger synchronized from one central accounting bridge. Accounting is an
        // optional StorePanel extension, so a partial deployment, stale cache or
        // pending migration must never prevent /store-erp from loading.
        try {
            if (class_exists(\App\StorePanel\Services\Accounting\AccountingEventBridge::class)) {
                \App\StorePanel\Services\Accounting\AccountingEventBridge::register();
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('StorePanel accounting bridge was skipped during boot', [
                'message' => $e->getMessage(),
                'exception' => get_class($e),
            ]);
        }

        // Addon modules are optional. Always expose array defaults so Blade and
        // controller loops remain safe when the Modules directory is absent or an
        // addon contains an invalid configuration file.
        Config::set('addon_admin_routes', []);
        Config::set('get_payment_publish_status', []);

        try
        {
            Config::set('addon_admin_routes', (array) $this->get_addon_admin_routes());
            Config::set('get_payment_publish_status', (array) $this->get_payment_publish_status());
            Paginator::useBootstrap();
            foreach(Helpers::get_view_keys() as $key=>$value)
            {
                view()->share($key, $value);
            }
            
            // Register custom Blade directives for currency conversion
            $this->registerCurrencyBladeDirectives();
        }
        catch(\Exception $e)
        {

        }

    }
    
    /**
     * Extend AleefMart's module configuration for the integrated StorePanel.
     * Existing deployments may already have food/parcel settings, so those
     * arrays are used as safe defaults for restaurant/courier respectively.
     */
    protected function registerStorePanelModuleConfiguration(): void
    {
        $types = array_values(array_unique(array_merge(
            (array) Config::get('module.module_type', []),
            ['pharmacy', 'restaurant', 'courier', 'b2b']
        )));
        Config::set('module.module_type', $types);

        $fallbacks = [
            'pharmacy' => ['source' => 'grocery', 'label' => 'Pharmacy'],
            'restaurant' => ['source' => 'food', 'label' => 'Restaurant'],
            'courier' => ['source' => 'parcel', 'label' => 'Courier Service'],
            'b2b' => ['source' => 'grocery', 'label' => 'B2B Market'],
        ];

        foreach ($fallbacks as $type => $definition) {
            $current = Config::get("module.{$type}");
            if (!is_array($current) || $current === []) {
                $current = (array) Config::get("module.{$definition['source']}", []);
            }

            Config::set("module.{$type}", array_merge($current, [
                'name' => $type,
                'module_type' => $type,
                'title' => $definition['label'],
                'store_panel' => true,
            ]));
        }
    }

    /**
     * Register custom Blade directives for currency conversion
     */
    protected function registerCurrencyBladeDirectives()
    {
        // @currency(100, 'AED') - Convert and display amount
        \Blade::directive('currency', function ($expression) {
            return "<?php echo \App\Services\CurrencyConversionService::displayAmount({$expression}); ?>";
        });
        
        // @convertAmount(100, 'AED', 'BDT') - Convert amount between currencies
        \Blade::directive('convertAmount', function ($expression) {
            return "<?php echo \App\Services\CurrencyConversionService::convert({$expression}); ?>";
        });
        
        // @conversionRate('AED', 'BDT') - Show conversion rate
        \Blade::directive('conversionRate', function ($expression) {
            return "<?php echo \App\Services\CurrencyConversionService::getConversionRateDisplay({$expression}); ?>";
        });

        // @storeCurrency - Current StorePanel currency symbol.
        \Blade::directive('storeCurrency', function ($expression = null) {
            return "<?php echo e(\App\StorePanel\Helpers\storeConfigHelper::currencySymbol()); ?>";
        });
    }
}
