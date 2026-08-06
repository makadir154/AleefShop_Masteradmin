<?php

namespace App\Services;

use App\Models\Currency;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class LocationCurrencyService
{
    /**
     * Country to currency mapping
     */
    const COUNTRY_CURRENCY_MAP = [
        'US' => 'USD', 'United States' => 'USD',
        'GB' => 'GBP', 'United Kingdom' => 'GBP',
        'DE' => 'EUR', 'Germany' => 'EUR',
        'FR' => 'EUR', 'France' => 'EUR',
        'IT' => 'EUR', 'Italy' => 'EUR',
        'ES' => 'EUR', 'Spain' => 'EUR',
        'NL' => 'EUR', 'Netherlands' => 'EUR',
        'BE' => 'EUR', 'Belgium' => 'EUR',
        'AT' => 'EUR', 'Austria' => 'EUR',
        'IE' => 'EUR', 'Ireland' => 'EUR',
        'PT' => 'EUR', 'Portugal' => 'EUR',
        'FI' => 'EUR', 'Finland' => 'EUR',
        'GR' => 'EUR', 'Greece' => 'EUR',
        'JP' => 'JPY', 'Japan' => 'JPY',
        'CA' => 'CAD', 'Canada' => 'CAD',
        'AU' => 'AUD', 'Australia' => 'AUD',
        'CH' => 'CHF', 'Switzerland' => 'CHF',
        'CN' => 'CNY', 'China' => 'CNY',
        'IN' => 'INR', 'India' => 'INR',
        'BR' => 'BRL', 'Brazil' => 'BRL',
        'MX' => 'MXN', 'Mexico' => 'MXN',
        'KR' => 'KRW', 'South Korea' => 'KRW',
        'SG' => 'SGD', 'Singapore' => 'SGD',
        'HK' => 'HKD', 'Hong Kong' => 'HKD',
        'NO' => 'NOK', 'Norway' => 'NOK',
        'SE' => 'SEK', 'Sweden' => 'SEK',
        'DK' => 'DKK', 'Denmark' => 'DKK',
        'PL' => 'PLN', 'Poland' => 'PLN',
        'CZ' => 'CZK', 'Czech Republic' => 'CZK',
        'HU' => 'HUF', 'Hungary' => 'HUF',
        'RO' => 'RON', 'Romania' => 'RON',
        'BG' => 'BGN', 'Bulgaria' => 'BGN',
        'HR' => 'EUR', 'Croatia' => 'EUR',
        'RU' => 'RUB', 'Russia' => 'RUB',
        'TR' => 'TRY', 'Turkey' => 'TRY',
        'ZA' => 'ZAR', 'South Africa' => 'ZAR',
        'EG' => 'EGP', 'Egypt' => 'EGP',
        'SA' => 'SAR', 'Saudi Arabia' => 'SAR',
        'AE' => 'AED', 'United Arab Emirates' => 'AED',
        'IL' => 'ILS', 'Israel' => 'ILS',
        'TH' => 'THB', 'Thailand' => 'THB',
        'MY' => 'MYR', 'Malaysia' => 'MYR',
        'ID' => 'IDR', 'Indonesia' => 'IDR',
        'PH' => 'PHP', 'Philippines' => 'PHP',
        'VN' => 'VND', 'Vietnam' => 'VND',
        'BD' => 'BDT', 'Bangladesh' => 'BDT',
        'PK' => 'PKR', 'Pakistan' => 'PKR',
        'LK' => 'LKR', 'Sri Lanka' => 'LKR',
        'NZ' => 'NZD', 'New Zealand' => 'NZD',
        'AR' => 'ARS', 'Argentina' => 'ARS',
        'CL' => 'CLP', 'Chile' => 'CLP',
        'CO' => 'COP', 'Colombia' => 'COP',
        'PE' => 'PEN', 'Peru' => 'PEN',
        'UY' => 'UYU', 'Uruguay' => 'UYU',
        'NG' => 'NGN', 'Nigeria' => 'NGN',
        'KE' => 'KES', 'Kenya' => 'KES',
        'GH' => 'GHS', 'Ghana' => 'GHS',
        'MA' => 'MAD', 'Morocco' => 'MAD',
        'TN' => 'TND', 'Tunisia' => 'TND',
    ];

    /**
     * Get currency suggestion based on IP address
     */
    public static function getCurrencyByIP($ipAddress = null)
    {
        if (!$ipAddress) {
            $ipAddress = request()->ip();
        }

        // Skip for local/private IPs
        if (self::isLocalIP($ipAddress)) {
            return null;
        }

        $cacheKey = "location_currency_{$ipAddress}";
        
        return Cache::remember($cacheKey, now()->addHours(24), function () use ($ipAddress) {
            try {
                // Use ipapi.co for IP geolocation (free tier available)
                $response = Http::timeout(5)->get("https://ipapi.co/{$ipAddress}/json/");
                
                if ($response->successful()) {
                    $data = $response->json();
                    
                    if (isset($data['country_code']) && !isset($data['error'])) {
                        $countryCode = $data['country_code'];
                        $countryName = $data['country_name'] ?? '';
                        
                        $currencyCode = self::getCurrencyByCountry($countryCode, $countryName);
                        
                        if ($currencyCode) {
                            $currency = Currency::where('currency_code', $currencyCode)
                                              ->active()
                                              ->first();
                            
                            if ($currency) {
                                Log::info('Currency detected by IP', [
                                    'ip' => $ipAddress,
                                    'country' => $countryName,
                                    'country_code' => $countryCode,
                                    'currency' => $currencyCode
                                ]);
                                
                                return [
                                    'currency' => $currency,
                                    'country' => $countryName,
                                    'country_code' => $countryCode,
                                    'confidence' => 'high'
                                ];
                            }
                        }
                    }
                }
            } catch (\Exception $e) {
                Log::warning('Failed to detect currency by IP', [
                    'ip' => $ipAddress,
                    'error' => $e->getMessage()
                ]);
            }
            
            return null;
        });
    }

    /**
     * Get currency suggestion based on coordinates
     */
    public static function getCurrencyByCoordinates($latitude, $longitude)
    {
        $cacheKey = "location_currency_coords_{$latitude}_{$longitude}";
        
        return Cache::remember($cacheKey, now()->addHours(24), function () use ($latitude, $longitude) {
            try {
                // Use reverse geocoding to get country
                $response = Http::timeout(5)->get("https://api.bigdatacloud.net/data/reverse-geocode-client", [
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'localityLanguage' => 'en'
                ]);
                
                if ($response->successful()) {
                    $data = $response->json();
                    
                    if (isset($data['countryCode'])) {
                        $countryCode = $data['countryCode'];
                        $countryName = $data['countryName'] ?? '';
                        
                        $currencyCode = self::getCurrencyByCountry($countryCode, $countryName);
                        
                        if ($currencyCode) {
                            $currency = Currency::where('currency_code', $currencyCode)
                                              ->active()
                                              ->first();
                            
                            if ($currency) {
                                Log::info('Currency detected by coordinates', [
                                    'latitude' => $latitude,
                                    'longitude' => $longitude,
                                    'country' => $countryName,
                                    'country_code' => $countryCode,
                                    'currency' => $currencyCode
                                ]);
                                
                                return [
                                    'currency' => $currency,
                                    'country' => $countryName,
                                    'country_code' => $countryCode,
                                    'confidence' => 'high'
                                ];
                            }
                        }
                    }
                }
            } catch (\Exception $e) {
                Log::warning('Failed to detect currency by coordinates', [
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'error' => $e->getMessage()
                ]);
            }
            
            return null;
        });
    }

    /**
     * Get currency by country code or name
     */
    public static function getCurrencyByCountry($countryCode, $countryName = '')
    {
        // Try country code first
        if (isset(self::COUNTRY_CURRENCY_MAP[$countryCode])) {
            return self::COUNTRY_CURRENCY_MAP[$countryCode];
        }
        
        // Try country name
        if ($countryName && isset(self::COUNTRY_CURRENCY_MAP[$countryName])) {
            return self::COUNTRY_CURRENCY_MAP[$countryName];
        }
        
        return null;
    }

    /**
     * Get currency suggestion with user preference consideration
     */
    public static function getSuggestedCurrency($userId = null, $guestId = null, $ipAddress = null, $coordinates = null)
    {
        // First, get user's current preference
        $currentCurrency = CurrencyService::getUserCurrency($userId, $guestId);
        
        // Get location-based suggestion
        $locationSuggestion = null;
        
        if ($coordinates && isset($coordinates['latitude']) && isset($coordinates['longitude'])) {
            $locationSuggestion = self::getCurrencyByCoordinates($coordinates['latitude'], $coordinates['longitude']);
        } elseif ($ipAddress) {
            $locationSuggestion = self::getCurrencyByIP($ipAddress);
        } else {
            $locationSuggestion = self::getCurrencyByIP();
        }
        
        if (!$locationSuggestion) {
            return [
                'current_currency' => $currentCurrency,
                'suggested_currency' => null,
                'should_suggest' => false,
                'reason' => 'no_location_data'
            ];
        }
        
        $suggestedCurrency = $locationSuggestion['currency'];
        
        // Don't suggest if it's the same as current
        if ($currentCurrency && $currentCurrency->currency_code === $suggestedCurrency->currency_code) {
            return [
                'current_currency' => $currentCurrency,
                'suggested_currency' => $suggestedCurrency,
                'should_suggest' => false,
                'reason' => 'already_using_local_currency',
                'location_info' => $locationSuggestion
            ];
        }
        
        return [
            'current_currency' => $currentCurrency,
            'suggested_currency' => $suggestedCurrency,
            'should_suggest' => true,
            'reason' => 'location_based_suggestion',
            'location_info' => $locationSuggestion
        ];
    }

    /**
     * Check if IP is local/private
     */
    private static function isLocalIP($ip)
    {
        return in_array($ip, ['127.0.0.1', '::1']) || 
               filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
    }

    /**
     * Get timezone-based currency suggestion (fallback method)
     */
    public static function getCurrencyByTimezone($timezone)
    {
        $timezoneCountryMap = [
            'America/New_York' => 'USD',
            'America/Chicago' => 'USD',
            'America/Denver' => 'USD',
            'America/Los_Angeles' => 'USD',
            'America/Toronto' => 'CAD',
            'America/Vancouver' => 'CAD',
            'Europe/London' => 'GBP',
            'Europe/Paris' => 'EUR',
            'Europe/Berlin' => 'EUR',
            'Europe/Rome' => 'EUR',
            'Europe/Madrid' => 'EUR',
            'Europe/Amsterdam' => 'EUR',
            'Asia/Tokyo' => 'JPY',
            'Asia/Shanghai' => 'CNY',
            'Asia/Kolkata' => 'INR',
            'Asia/Singapore' => 'SGD',
            'Asia/Hong_Kong' => 'HKD',
            'Australia/Sydney' => 'AUD',
            'Australia/Melbourne' => 'AUD',
            'Pacific/Auckland' => 'NZD',
        ];

        foreach ($timezoneCountryMap as $tz => $currency) {
            if (strpos($timezone, $tz) !== false) {
                return Currency::where('currency_code', $currency)->active()->first();
            }
        }

        return null;
    }
}