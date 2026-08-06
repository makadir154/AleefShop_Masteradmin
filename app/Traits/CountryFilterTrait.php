<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Session;

trait CountryFilterTrait
{
    /**
     * Apply country filter to any query
     */
    public function applyCountryFilter($query, $modelType = 'store')
    {
        $selectedCountry = Session::get('selected_country');
        
        // If 'all' is selected or no country is selected, don't filter
        if (!$selectedCountry || $selectedCountry === 'all') {
            return $query;
        }

        switch ($modelType) {
            case 'store':
            case 'vendor':
                return $query->where('country_code', $selectedCountry);
                
            case 'order':
                return $query->whereHas('store', function($q) use ($selectedCountry) {
                    $q->where('country_code', $selectedCountry);
                });
                
            case 'item':
            case 'food':
            case 'product':
                return $query->whereHas('store', function($q) use ($selectedCountry) {
                    $q->where('country_code', $selectedCountry);
                });
                
            case 'customer':
            case 'user':
                return $query->whereHas('addresses', function($q) use ($selectedCountry) {
                    $q->where('country_code', $selectedCountry);
                });
                
            case 'delivery_man':
            case 'deliveryman':
                // Filter by stores they're assigned to
                return $query->whereHas('stores', function($q) use ($selectedCountry) {
                    $q->where('country_code', $selectedCountry);
                });
                
            case 'transaction':
            case 'wallet_transaction':
                // Filter by store's country
                return $query->whereHas('store', function($q) use ($selectedCountry) {
                    $q->where('country_code', $selectedCountry);
                });
                
            case 'review':
                // Filter by store's country
                return $query->whereHas('store', function($q) use ($selectedCountry) {
                    $q->where('country_code', $selectedCountry);
                });
                
            case 'campaign':
                // Filter campaigns by stores in the country
                return $query->whereHas('stores', function($q) use ($selectedCountry) {
                    $q->where('country_code', $selectedCountry);
                });
                
            default:
                return $query;
        }
    }

    /**
     * Get selected country code
     */
    public function getSelectedCountry()
    {
        return Session::get('selected_country', 'all');
    }

    /**
     * Check if a specific country is selected (not 'all')
     */
    public function isCountryFilterActive()
    {
        $country = $this->getSelectedCountry();
        return $country && $country !== 'all';
    }

    /**
     * Get country name for display
     */
    public function getSelectedCountryName()
    {
        $countryCode = $this->getSelectedCountry();
        
        if ($countryCode === 'all') {
            return 'All Countries';
        }
        
        $country = \App\Models\Country::where('iso2', $countryCode)->first();
        return $country ? $country->name : 'Unknown';
    }
}
