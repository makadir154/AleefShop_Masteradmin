<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Session;
use App\Models\Country;
use App\Models\Currency;

class SetCountryCurrency
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Get selected country from session - default to 'all' to show all countries
        $selectedCountryCode = Session::get('selected_country');
        
        // If no country is selected, set default to 'all' (show all countries)
        if (!$selectedCountryCode) {
            $selectedCountryCode = 'all';
            Session::put('selected_country', 'all');
        }
        
        \Log::debug('SetCountryCurrency middleware - Start', [
            'session_country' => $selectedCountryCode,
            'request_path' => $request->path()
        ]);
        
        // Share the selected country code with all views
        view()->share('selectedCountryCode', $selectedCountryCode);
        
        // If 'all' is selected, use default currency (AED)
        if ($selectedCountryCode === 'all') {
            $country = Country::where('is_default', true)->first();
            if (!$country) {
                $country = Country::where('iso2', 'AE')->first();
            }
            
            if ($country) {
                Session::put('selected_currency', $country->currency_code);
                view()->share('selectedCountry', null); // null means 'all countries'
                
                $currency = Currency::where('currency_code', $country->currency_code)->first();
                if ($currency) {
                    view()->share('selectedCurrency', $currency);
                }
            }
            
            return $next($request);
        }
        
        // Get specific country
        $country = Country::where('iso2', $selectedCountryCode)->first();
        
        if (!$country) {
            \Log::warning('SetCountryCurrency - Country not found: ' . $selectedCountryCode);
            // Reset to 'all' if country not found
            Session::put('selected_country', 'all');
            return $this->handle($request, $next);
        }
        
        // Set currency for the selected country
        Session::put('selected_currency', $country->currency_code);
        
        // Share country and currency data with all views
        view()->share('selectedCountry', $country);
        
        $currency = Currency::where('currency_code', $country->currency_code)->first();
        if ($currency) {
            view()->share('selectedCurrency', $currency);
        }
        
        \Log::debug('SetCountryCurrency middleware - Final', [
            'country' => $country->name,
            'iso2' => $country->iso2,
            'currency' => $country->currency_code
        ]);
        
        return $next($request);
    }
}
