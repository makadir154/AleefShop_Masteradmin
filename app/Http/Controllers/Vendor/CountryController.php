<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\Currency;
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

        $country = Country::where('iso2', $request->country_code)->first();
        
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

        return response()->json([
            'success' => true, 
            'message' => 'Country switched successfully',
            'country' => $country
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
            $country = Country::where('iso2', $countryCode)->first();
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
        
        $country = Country::where('iso2', $countryCode)->first();
        
        if (!$country) {
            // If selected country not found, get default
            $country = Country::where('is_default', true)->first();
            if (!$country) {
                // Final fallback to UAE
                $country = Country::where('iso2', 'AE')->first();
            }
        }

        return response()->json($country);
    }
}
