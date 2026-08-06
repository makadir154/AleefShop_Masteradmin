<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Session;
use App\Models\Country;

class CountryFilterService
{
    /**
     * Apply country filter to stores query
     */
    public static function filterStores(Builder $query)
    {
        $selectedCountry = Session::get('selected_country');
        
        if (!$selectedCountry || $selectedCountry === 'all') {
            return $query;
        }
        
        return $query->where('country_code', $selectedCountry);
    }

    /**
     * Apply country filter to orders query
     */
    public static function filterOrders(Builder $query)
    {
        $selectedCountry = Session::get('selected_country');
        
        if (!$selectedCountry || $selectedCountry === 'all') {
            return $query;
        }
        
        return $query->whereHas('store', function($q) use ($selectedCountry) {
            $q->where('country_code', $selectedCountry);
        });
    }

    /**
     * Apply country filter to items/products query
     */
    public static function filterItems(Builder $query)
    {
        $selectedCountry = Session::get('selected_country');
        
        if (!$selectedCountry || $selectedCountry === 'all') {
            return $query;
        }
        
        return $query->whereHas('store', function($q) use ($selectedCountry) {
            $q->where('country_code', $selectedCountry);
        });
    }

    /**
     * Apply country filter to customers query
     */
    public static function filterCustomers(Builder $query)
    {
        $selectedCountry = Session::get('selected_country');
        
        if (!$selectedCountry || $selectedCountry === 'all') {
            return $query;
        }
        
        return $query->whereHas('addresses', function($q) use ($selectedCountry) {
            $q->where('country_code', $selectedCountry);
        });
    }

    /**
     * Apply country filter to delivery men query
     */
    public static function filterDeliveryMen(Builder $query)
    {
        $selectedCountry = Session::get('selected_country');
        
        if (!$selectedCountry || $selectedCountry === 'all') {
            return $query;
        }
        
        // Filter by zone's country or stores' country
        return $query->whereHas('zone', function($q) use ($selectedCountry) {
            $q->whereHas('stores', function($sq) use ($selectedCountry) {
                $sq->where('country_code', $selectedCountry);
            });
        });
    }

    /**
     * Apply country filter to transactions query
     */
    public static function filterTransactions(Builder $query)
    {
        $selectedCountry = Session::get('selected_country');
        
        if (!$selectedCountry || $selectedCountry === 'all') {
            return $query;
        }
        
        return $query->where('currency_code', function($subQuery) use ($selectedCountry) {
            $subQuery->select('currency_code')
                    ->from('countries')
                    ->where('iso2', $selectedCountry)
                    ->limit(1);
        });
    }

    /**
     * Apply country filter to reviews query
     */
    public static function filterReviews(Builder $query)
    {
        $selectedCountry = Session::get('selected_country');
        
        if (!$selectedCountry || $selectedCountry === 'all') {
            return $query;
        }
        
        return $query->whereHas('store', function($q) use ($selectedCountry) {
            $q->where('country_code', $selectedCountry);
        });
    }

    /**
     * Apply country filter to campaigns query
     */
    public static function filterCampaigns(Builder $query)
    {
        $selectedCountry = Session::get('selected_country');
        
        if (!$selectedCountry || $selectedCountry === 'all') {
            return $query;
        }
        
        return $query->whereHas('stores', function($q) use ($selectedCountry) {
            $q->where('country_code', $selectedCountry);
        });
    }

    /**
     * Get selected country code
     */
    public static function getSelectedCountry()
    {
        return Session::get('selected_country', 'all');
    }

    /**
     * Check if country filter is active
     */
    public static function isFilterActive()
    {
        $country = self::getSelectedCountry();
        return $country && $country !== 'all';
    }

    /**
     * Get selected country model
     */
    public static function getSelectedCountryModel()
    {
        $countryCode = self::getSelectedCountry();
        
        if ($countryCode === 'all') {
            return null;
        }
        
        return Country::where('iso2', $countryCode)->first();
    }

    /**
     * Get selected country name
     */
    public static function getSelectedCountryName()
    {
        $country = self::getSelectedCountryModel();
        return $country ? $country->name : 'All Countries';
    }

    /**
     * Apply generic country filter based on model type
     */
    public static function applyFilter(Builder $query, string $modelType)
    {
        $method = 'filter' . ucfirst($modelType);
        
        if (method_exists(self::class, $method)) {
            return self::$method($query);
        }
        
        return $query;
    }
}
