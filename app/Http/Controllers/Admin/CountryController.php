<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\Currency;
use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class CountryController extends Controller
{
    /**
     * Get all active countries
     */
    public function getCountries()
    {
        $countries = Country::where('is_active', true)
                           ->whereNotNull('currency_code')
                           ->whereNotNull('currency_symbol')
                           ->whereNotNull('flag_url')
                           ->orderBy('name')
                           ->get();
        return response()->json($countries);
    }

    /**
     * Switch to selected country
     */
    public function switchCountry(Request $request)
    {
        $request->validate([
            'country_code' => 'required|string|exists:countries,iso2'
        ]);

        $country = Country::where('iso2', $request->country_code)->where('is_active', true)->first();
        
        if (!$country) {
            return response()->json(['success' => false, 'message' => 'Country not found']);
        }

        // Get currency information
        $currency = Currency::where('currency_code', $country->currency_code)->first();

        // Store selected country in session
        Session::put('selected_country', $country->iso2);
        Session::put('selected_currency', $country->currency_code);
        Session::put('selected_country_name', $country->name);
        Session::put('selected_country_flag', $country->flag_url);
        Session::put('selected_currency_symbol', $currency ? $currency->currency_symbol : $country->currency_symbol);
        
        // Force session save
        Session::save();

        \Log::info('Country switched', [
            'new_country' => $country->iso2,
            'new_currency' => $country->currency_code,
            'session_after' => Session::all()
        ]);

        return response()->json([
            'success' => true, 
            'message' => 'Country switched successfully',
            'country' => $country,
            'session_country' => Session::get('selected_country'),
            'session_currency' => Session::get('selected_currency')
        ]);
    }

    /**
     * Get country-specific data (shops, currency info)
     */
    public function getCountryData(Request $request)
    {
        $countryCode = $request->get('country_code', Session::get('selected_country', 'AE'));
        $country = Country::where('iso2', $countryCode)->where('is_active', true)->first();
        
        if (!$country) {
            $country = Country::where('is_default', true)->where('is_active', true)->first();
        }

        // Get currency information
        $currency = Currency::where('currency_code', $country->currency_code)->first();

        // Get stores/shops for this country (you can modify this query based on your store structure)
        abort_unless($country, 404, 'No active default Country is configured.');

        abort_unless($country, 404, 'No active default Country is configured.');

        $countryZoneIds = \Illuminate\Support\Facades\DB::table('zones')
            ->where('country', $country->id)
            ->pluck('id');

        $stores = Store::query()
            ->where(function ($query) use ($country, $countryZoneIds) {
                $query->where('country_code', strtoupper($country->iso2));
                if ($countryZoneIds->isNotEmpty()) {
                    $query->orWhere(function ($legacy) use ($countryZoneIds) {
                        $legacy->whereNull('country_code')->whereIn('zone_id', $countryZoneIds);
                    });
                }
            })
            ->active()
            ->limit(10)
            ->get();

        return response()->json([
            'country' => $country,
            'currency' => $currency,
            'stores' => $stores,
            'store_count' => $stores->count()
        ]);
    }

    /**
     * Handle country change for dashboard filtering
     */
    public function changeCountry(Request $request)
    {
        $request->validate([
            'country_code' => 'required|string'
        ]);

        $countryCode = $request->country_code;
        
        if ($countryCode !== 'all') {
            $country = Country::where('iso2', $countryCode)->where('is_active', true)->first();
            if (!$country) {
                return response()->json(['success' => false, 'message' => 'Country not found']);
            }
        }

        // Store selected country in session
        Session::put('selected_country', $countryCode);
        if ($countryCode !== 'all') {
            Session::put('selected_currency', $country->currency_code);
        } else {
            Session::forget('selected_currency');
        }
        
        Session::save();

        return response()->json([
            'success' => true, 
            'message' => 'Country filter updated successfully',
            'country_code' => $countryCode
        ]);
    }

    /**
     * Get current selected country
     */
    public function getCurrentCountry()
    {
        $countryCode = Session::get('selected_country', 'AE');
        
        \Log::info('getCurrentCountry - Session data', [
            'selected_country' => $countryCode,
            'all_session' => Session::all()
        ]);
        
        $country = Country::where('iso2', $countryCode)->where('is_active', true)->first();
        
        if (!$country) {
            \Log::warning('Country not found for code: ' . $countryCode);
            // If selected country not found, get default
            $country = Country::where('is_default', true)->where('is_active', true)->first();
            if (!$country) {
                // Final fallback to UAE
                $country = Country::where('iso2', 'AE')->where('is_active', true)->first();
            }
        }

        \Log::info('getCurrentCountry - Result', [
            'session_country' => $countryCode,
            'found_country' => $country ? $country->name : 'none',
            'found_iso2' => $country ? $country->iso2 : 'none'
        ]);

        return response()->json($country);
    }

    /**
     * Apply country filter to query based on selected country
     */
    public static function applyCountryFilter($query, $countryCode, $filterType = 'orders')
    {
        if ($countryCode == 'all') {
            return $query;
        }

        switch ($filterType) {
            case 'orders':
                // Filter orders by currency_code matching the country's currency
                return $query->where('currency_code', function($subQuery) use ($countryCode) {
                    $subQuery->select('currency_code')
                            ->from('countries')
                            ->where('iso2', $countryCode)
                            ->limit(1);
                });
                
            case 'stores':
                // Filter stores by country_code
                return $query->where('country_code', $countryCode);
                
            case 'items':
                // Filter items by stores in the country
                return $query->whereHas('store', function($subQuery) use ($countryCode) {
                    $subQuery->where('country_code', $countryCode);
                });
                
            case 'customers':
                // Filter customers by addresses in the country
                return $query->whereHas('addresses', function($subQuery) use ($countryCode) {
                    $subQuery->where('country_code', $countryCode);
                });
                
            case 'transactions':
                // Filter transactions by currency_code matching the country's currency
                return $query->where('currency_code', function($subQuery) use ($countryCode) {
                    $subQuery->select('currency_code')
                            ->from('countries')
                            ->where('iso2', $countryCode)
                            ->limit(1);
                });
                
            default:
                return $query;
        }
    }
}
