<?php

namespace App\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Session;

class CountryScope implements Scope
{
    /**
     * Apply the scope to a given Eloquent query builder.
     */
    public function apply(Builder $builder, Model $model)
    {
        $selectedCountry = Session::get('selected_country');
        
        // If 'all' is selected or no country is selected, don't filter
        if (!$selectedCountry || $selectedCountry === 'all') {
            return;
        }

        // Get the table name
        $table = $model->getTable();

        // Apply country filter based on model type
        if ($table === 'stores' || $table === 'vendors') {
            $builder->where("{$table}.country_code", $selectedCountry);
        } 
        elseif ($table === 'orders') {
            // Filter orders by store's country
            $builder->whereHas('store', function($query) use ($selectedCountry) {
                $query->where('country_code', $selectedCountry);
            });
        }
        elseif ($table === 'items' || $table === 'food') {
            // Filter items by store's country
            $builder->whereHas('store', function($query) use ($selectedCountry) {
                $query->where('country_code', $selectedCountry);
            });
        }
        elseif ($table === 'users') {
            // Filter customers by their addresses
            $builder->whereHas('addresses', function($query) use ($selectedCountry) {
                $query->where('country_code', $selectedCountry);
            });
        }
        elseif ($table === 'delivery_men') {
            // Filter delivery men by zone's country (if applicable)
            // Or by their assigned stores' country
            $builder->whereHas('stores', function($query) use ($selectedCountry) {
                $query->where('country_code', $selectedCountry);
            });
        }
    }
}
