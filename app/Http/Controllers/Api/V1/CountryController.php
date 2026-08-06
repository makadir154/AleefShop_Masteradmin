<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\Currency;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;

class CountryController extends Controller
{
    /**
     * Get all active countries for frontend
     * Public endpoint - no authentication required
     */
    public function getCountries()
    {
        try {
            $countries = Country::where('is_active', true)
                               ->whereNotNull('currency_code')
                               ->whereNotNull('currency_symbol')
                               ->whereNotNull('flag_url')
                               ->orderBy('name')
                               ->get(['id', 'name', 'iso2', 'iso3', 'currency_code', 'currency_symbol', 'flag_url']);
            
            return response()->json($countries, 200);
        } catch (\Exception $e) {
            return response()->json([
                'errors' => [['code' => 'countries', 'message' => 'Failed to fetch countries']]
            ], 500);
        }
    }

    /**
     * Switch to selected country
     * Public endpoint - works for both guest and authenticated users
     */
    public function switchCountry(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'country_code' => 'required|string|exists:countries,iso2'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors()->all()
            ], 422);
        }

        try {
            $country = Country::where('iso2', $request->country_code)
                             ->where('is_active', true)
                             ->first();
            
            if (!$country) {
                return response()->json([
                    'errors' => [['code' => 'country', 'message' => 'Country not found or inactive']]
                ], 404);
            }

            $currency = Currency::where('currency_code', $country->currency_code)->first();

            // Store in session
            Session::put('selected_country', $country->iso2);
            Session::put('selected_currency', $country->currency_code);
            Session::put('selected_country_name', $country->name);
            Session::put('selected_country_flag', $country->flag_url);
            Session::put('selected_currency_symbol', $currency ? $currency->currency_symbol : $country->currency_symbol);
            Session::save();

            // Update user preference if authenticated
            if ($request->user()) {
                $request->user()->update([
                    'preferred_country' => $country->iso2,
                    'preferred_currency' => $country->currency_code
                ]);
            }

            return response()->json([
                'message' => 'Country switched successfully',
                'country' => [
                    'iso2' => $country->iso2,
                    'name' => $country->name,
                    'flag_url' => $country->flag_url,
                    'currency_code' => $country->currency_code,
                    'currency_symbol' => $currency ? $currency->currency_symbol : $country->currency_symbol
                ]
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'errors' => [['code' => 'switch', 'message' => 'Failed to switch country']]
            ], 500);
        }
    }

    /**
     * Get current selected country
     * Public endpoint
     */
    public function getCurrentCountry(Request $request)
    {
        try {
            // Try user preference first
            if ($request->user() && $request->user()->preferred_country) {
                $countryCode = $request->user()->preferred_country;
            } else {
                $countryCode = Session::get('selected_country', 'AE');
            }
            
            $country = Country::where('iso2', $countryCode)
                             ->where('is_active', true)
                             ->first();
            
            if (!$country) {
                $country = Country::where('is_default', true)
                                 ->where('is_active', true)
                                 ->first();
                
                if (!$country) {
                    $country = Country::where('iso2', 'AE')
                                     ->where('is_active', true)
                                     ->first();
                }
            }

            if (!$country) {
                return response()->json([
                    'errors' => [['code' => 'country', 'message' => 'No active country found']]
                ], 404);
            }

            $currency = Currency::where('currency_code', $country->currency_code)->first();

            return response()->json([
                'iso2' => $country->iso2,
                'name' => $country->name,
                'flag_url' => $country->flag_url,
                'currency_code' => $country->currency_code,
                'currency_symbol' => $currency ? $currency->currency_symbol : $country->currency_symbol,
                'exchange_rate' => $currency ? $currency->exchange_rate : 1
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'errors' => [['code' => 'current', 'message' => 'Failed to get current country']]
            ], 500);
        }
    }
}
