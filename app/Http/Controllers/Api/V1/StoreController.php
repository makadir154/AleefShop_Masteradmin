<?php

namespace App\Http\Controllers\Api\V1;

use App\CentralLogics\Helpers;
use App\CentralLogics\StoreLogic;
use App\CentralLogics\CategoryLogic;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Item;
use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\Review;
use Illuminate\Support\Facades\DB;
use App\Services\StoreServiceCoverageResolver;
use App\Scopes\ZoneScope;
use App\Models\Zone;
use MatanYadaev\EloquentSpatial\Objects\Point;

class StoreController extends Controller
{

    /**
     * AleefShop 3-mode discovery endpoint.
     * Legacy get_stores remains Zone-based for backwards compatibility.
     */
    public function discover_serviceable_stores(Request $request, StoreServiceCoverageResolver $coverage)
    {
        $data = $request->validate([
            'service_mode' => ['required', 'in:zone,nearby,global'],
            'fulfillment' => ['nullable', 'in:delivery,shipping,pickup'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'country_code' => ['required', 'string', 'size:2', 'exists:countries,iso2'],
            'module_id' => ['nullable', 'integer', 'exists:modules,id'],
            'search' => ['nullable', 'string', 'max:120'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
            'offset' => ['nullable', 'integer', 'min:0'],
        ]);

        $mode = $data['service_mode'];
        $fulfillment = $data['fulfillment'] ?? ($mode === 'global' ? 'shipping' : 'delivery');
        $countryCode = strtoupper($data['country_code']);
        $latitude = (float) $data['latitude'];
        $longitude = (float) $data['longitude'];

        if ($mode === 'global' && $fulfillment !== 'shipping') {
            return response()->json([
                'errors' => [['code' => 'fulfillment', 'message' => 'Global orders require a shipping fulfilment method.']],
            ], 422);
        }

        $query = Store::withoutGlobalScope(ZoneScope::class)
            ->with(['discount', 'store_sub'])
            ->where('stores.status', 1)
            ->where('stores.active', 1)
            ->whereExists(function ($subQuery) use ($mode, $countryCode) {
                $subQuery->select(DB::raw(1))
                    ->from('store_service_modes as service_modes')
                    ->whereColumn('service_modes.store_id', 'stores.id')
                    ->where('service_modes.'.$mode.'_enabled', 1);

                if ($mode === 'nearby') {
                    $subQuery->where('service_modes.store_id', '>', 0);
                }

                if ($mode === 'global') {
                    $subQuery->where('service_modes.international_shipping_enabled', 1)
                        ->whereNotNull('service_modes.shipping_provider_key')
                        ->whereJsonContains('service_modes.serviceable_countries', $countryCode);
                }
            });

        if ($mode !== 'global') {
            $query->where('stores.country_code', $countryCode);
        }
        if (! empty($data['module_id'])) {
            $query->where('stores.module_id', (int) $data['module_id']);
        }
        if (! empty($data['search'])) {
            $query->where('stores.name', 'like', '%'.$data['search'].'%');
        }

        if ($mode === 'zone') {
            $point = new Point($latitude, $longitude, defined('POINT_SRID') ? POINT_SRID : 4326);
            $matchingZoneIds = Zone::withoutGlobalScope(ZoneScope::class)
                ->where('status', 1)
                ->whereContains('coordinates', $point)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            if ($matchingZoneIds === []) {
                return response()->json(['stores' => [], 'total' => 0, 'service_mode' => $mode], 200);
            }

            $query->whereIn('stores.zone_id', $matchingZoneIds);
        }

        $candidates = $query->get();
        $eligible = [];
        $distanceByStore = [];

        foreach ($candidates as $store) {
            $decision = $coverage->evaluate(
                (int) $store->id,
                $mode,
                $latitude,
                $longitude,
                $countryCode,
                $fulfillment
            );

            if (! ($decision['allowed'] ?? false)) {
                continue;
            }

            $store->setAttribute('service_mode', $mode);
            $store->setAttribute('service_distance_km', $decision['distance_km'] ?? null);
            $distanceByStore[(int) $store->id] = $decision['distance_km'] ?? null;
            $eligible[] = $store;
        }

        usort($eligible, function ($left, $right) use ($mode) {
            $leftDistance = (float) ($left->service_distance_km ?? 0);
            $rightDistance = (float) ($right->service_distance_km ?? 0);
            return $mode === 'zone' ? 0 : ($leftDistance <=> $rightDistance);
        });

        $total = count($eligible);
        $offset = (int) ($data['offset'] ?? 0);
        $limit = (int) ($data['limit'] ?? 20);
        $pageStores = collect(array_slice($eligible, $offset, $limit));
        $formatted = Helpers::store_data_formatting($pageStores, true);

        foreach ($formatted as &$formattedStore) {
            $formattedStore['service_mode'] = $mode;
            $formattedStore['service_distance_km'] = $distanceByStore[(int) ($formattedStore['id'] ?? 0)] ?? null;
        }
        unset($formattedStore);

        return response()->json([
            'stores' => $formatted,
            'total' => $total,
            'limit' => $limit,
            'offset' => $offset,
            'service_mode' => $mode,
            'sort' => $mode === 'zone' ? 'store_default_order' : 'nearest_first',
        ], 200);
    }

    public function get_stores(Request $request, $filter_data="all")
    {
        if (!$request->hasHeader('zoneId')) {
            $errors = [];
            array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }

        $type = $request->query('type', 'all');
        $store_type = $request->query('store_type', 'all');
        $zone_id= $request->header('zoneId');
        $longitude= $request->header('longitude');
        $latitude= $request->header('latitude');
        $stores = StoreLogic::get_stores( $zone_id, $filter_data, $type, $store_type, $request['limit'], $request['offset'], $request->query('featured'),$longitude,$latitude);
        $stores['stores'] = Helpers::store_data_formatting($stores['stores'], true);

        return response()->json($stores, 200);
    }

    public function get_latest_stores(Request $request, $filter_data="all")
    {
        if (!$request->hasHeader('zoneId')) {
            $errors = [];
            array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }

        $type = $request->query('type', 'all');

        $zone_id= $request->header('zoneId');
        $longitude= $request->header('longitude');
        $latitude= $request->header('latitude');
        $stores = StoreLogic::get_latest_stores($zone_id, $request['limit'], $request['offset'], $type,$longitude,$latitude);
        $stores['stores'] = Helpers::store_data_formatting($stores['stores'], true);

        return response()->json($stores, 200);
    }

    public function get_popular_stores(Request $request)
    {
        if (!$request->hasHeader('zoneId')) {
            $errors = [];
            array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }
        $type = $request->query('type', 'all');
        $zone_id= $request->header('zoneId');
        $longitude= $request->header('longitude');
        $latitude= $request->header('latitude');
        $stores = StoreLogic::get_popular_stores($zone_id, $request['limit'], $request['offset'], $type,$longitude,$latitude);
        $stores['stores'] = Helpers::store_data_formatting($stores['stores'], true);

        return response()->json($stores, 200);
    }

    public function get_discounted_stores(Request $request)
    {
        if (!$request->hasHeader('zoneId')) {
            $errors = [];
            array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }
        $type = $request->query('type', 'all');
        $zone_id= $request->header('zoneId');
        $longitude= $request->header('longitude');
        $latitude= $request->header('latitude');
        $stores = StoreLogic::get_discounted_stores($zone_id, $request['limit'], $request['offset'], $type,$longitude,$latitude);
        $stores['stores'] = Helpers::store_data_formatting($stores['stores'], true);

        return response()->json($stores, 200);
    }

    public function get_top_rated_stores(Request $request)
    {
        if (!$request->hasHeader('zoneId')) {
            $errors = [];
            array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }
        $type = $request->query('type', 'all');
        $zone_id= $request->header('zoneId');
        $longitude= $request->header('longitude');
        $latitude= $request->header('latitude');
        $stores = StoreLogic::get_top_rated_stores($zone_id, $request['limit'], $request['offset'], $type,$longitude,$latitude);
        $stores['stores'] = Helpers::store_data_formatting($stores['stores'], true);

        usort($stores['stores'], function ($a, $b) {
            $key = 'avg_rating';
            return $b[$key] - $a[$key];
        });

        return response()->json($stores, 200);
    }

    public function get_popular_store_items(Request $request, $id, StoreServiceCoverageResolver $coverage)
    {
        $storeQuery = Store::withoutGlobalScope(ZoneScope::class);
        $store = is_numeric($id)
            ? $storeQuery->whereKey((int) $id)->first()
            : $storeQuery->where('slug', $id)->first();

        if (! $store) {
            return response()->json(['errors' => [['code' => 'store', 'message' => translate('messages.store_not_found')]]], 404);
        }

        $mode = $request->query('service_mode', 'zone');
        $latitude = $request->header('latitude') ?? $request->query('latitude');
        $longitude = $request->header('longitude') ?? $request->query('longitude');
        $countryCode = $request->query('country_code') ?? $request->header('countryCode');
        $fulfillment = $request->query('fulfillment', $mode === 'global' ? 'shipping' : 'delivery');
        $decision = $coverage->evaluate(
            (int) $store->id,
            $mode,
            is_numeric($latitude) ? (float) $latitude : null,
            is_numeric($longitude) ? (float) $longitude : null,
            $countryCode,
            $fulfillment
        );

        if (! ($decision['allowed'] ?? false)) {
            return response()->json(['errors' => [['code' => 'service_coverage', 'message' => 'This Store is not available for your selected service area.']]], 404);
        }

        $items = Item::where('store_id', $store->id)
            ->active()->popular()->limit(10)->get();
        $items = Helpers::product_data_formatting($items, true, true, app()->getLocale());

        return response()->json($items, 200);
    }

    public function get_details(Request $request, $id, StoreServiceCoverageResolver $coverage)
    {
        $longitude = $request->header('longitude') ?? $request->query('longitude');
        $latitude = $request->header('latitude') ?? $request->query('latitude');
        $countryCode = $request->query('country_code') ?? $request->header('countryCode');
        $mode = $request->query('service_mode', 'zone');
        $fulfillment = $request->query('fulfillment', $mode === 'global' ? 'shipping' : 'delivery');

        $candidateQuery = Store::withoutGlobalScope(ZoneScope::class);
        $candidate = is_numeric($id)
            ? $candidateQuery->whereKey((int) $id)->first()
            : $candidateQuery->where('slug', $id)->first();

        if (! $candidate) {
            return response()->json(['errors' => [['code' => 'store', 'message' => translate('messages.store_not_found')]]], 404);
        }

        $decision = $coverage->evaluate(
            (int) $candidate->id,
            $mode,
            is_numeric($latitude) ? (float) $latitude : null,
            is_numeric($longitude) ? (float) $longitude : null,
            $countryCode,
            $fulfillment
        );

        if (! ($decision['allowed'] ?? false)) {
            return response()->json(['errors' => [['code' => 'service_coverage', 'message' => 'This Store is not available for your selected service area.']]], 404);
        }

        $store = StoreLogic::get_store_details($id, $longitude, $latitude);
        if($store)
        {
            $category_ids = DB::table('items')
            ->join('categories', 'items.category_id', '=', 'categories.id')
            ->selectRaw('categories.position as positions, IF((categories.position = "0"), categories.id, categories.parent_id) as categories')
            ->where('items.store_id', $store->id)
            ->where('categories.status',1)
            ->groupBy('categories','positions')
            ->get();

            $store = Helpers::store_data_formatting($store);
            $store['category_ids'] = array_map('intval', $category_ids->pluck('categories')->toArray());
            $store['category_details'] = Category::whereIn('id',$store['category_ids'])->get();
            $store['price_range']  = Item::withoutGlobalScopes()->where('store_id', $store->id)
            ->select(DB::raw('MIN(price) AS min_price, MAX(price) AS max_price'))
            ->get(['min_price','max_price'])->toArray();
        }
        return response()->json($store, 200);
    }

    public function get_searched_stores(Request $request)
    {
        if (!$request->hasHeader('zoneId')) {
            $errors = [];
            array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }
        $validator = Validator::make($request->all(), [
            'name' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $type = $request->query('type', 'all');

        $zone_id= $request->header('zoneId');
        $longitude= $request->header('longitude');
        $latitude= $request->header('latitude');
        $stores = StoreLogic::search_stores($request['name'], $zone_id, $request->category_id,$request['limit'], $request['offset'], $type,$longitude,$latitude);
        $stores['stores'] = Helpers::store_data_formatting($stores['stores'], true);
        return response()->json($stores, 200);
    }

    public function reviews(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'store_id' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }
        $id = $request['store_id'];


        $reviews = Review::with(['customer', 'item'])
        ->whereHas('item', function($query)use($id){
            return $query->where('store_id', $id);
        })
        ->active()->latest()->get();

        $storage = [];
        foreach ($reviews as $temp) {
            $temp['attachment'] = json_decode($temp['attachment']);
            $temp['item_name'] = null;
            $temp['item_image'] = null;
            $temp['customer_name'] = null;
            // $temp->item=null;
            if($temp->item)
            {
                $temp['item_name'] = $temp->item->name;
                $temp['item_image'] = $temp->item->image;
                $temp['item_image_full_url'] = $temp->item->image_full_url;
                if(count(($temp->item->translations) ?? [])>0)
                {
                    $translate = array_column($temp->item->translations->toArray(), 'value', 'key');
                    $temp['item_name'] = $translate['name'];
                }
                unset($temp->item);
                $temp['item'] = Helpers::product_data_formatting($temp->item, false, false, app()->getLocale());
            }
            if($temp->customer)
            {
                $temp['customer_name'] = $temp->customer->f_name.' '.$temp->customer->l_name;
            }

            unset($temp['customer']);
            array_push($storage, $temp);
        }

        return response()->json($storage, 200);
    }


    public function get_recommended_stores(Request $request){


        if (!$request->hasHeader('zoneId')) {
            $errors = [];
            array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }
        $type = $request->query('type', 'all');
        $zone_id= $request->header('zoneId');
        $longitude= $request->header('longitude') ?? 0;
        $latitude= $request->header('latitude') ?? 0;
        $stores = StoreLogic::get_recommended_stores($zone_id, $request['limit'], $request['offset'], $type,$longitude,$latitude);
        $stores['stores'] = Helpers::store_data_formatting($stores['stores'], true);

        return response()->json($stores, 200);
    }

    public function get_combined_data(Request $request)
    {
        if (!$request->hasHeader('zoneId')) {
            $errors = [['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]];
            return response()->json(['errors' => $errors], 403);
        }

        $zone_id = $request->header('zoneId');
        $data_type = $request->query('data_type', 'all');
        $type = $request->query('type', 'all');
        $limit = $request->query('limit', 10);
        $offset = $request->query('offset', 1);
        $longitude =  $request->header('longitude') ?? 0;
        $latitude =  $request->header('latitude') ?? 0;
        $filter = $request->query('filter', '');
        $filter = $filter?(is_array($filter)?$filter:str_getcsv(trim($filter, "[]"), ',')):'';
        $rating_count = $request->query('rating_count');

        switch ($data_type) {
            case 'searched':
                $validator = Validator::make($request->all(), ['name' => 'required']);
                if ($validator->fails()) {
                    return response()->json(['errors' => Helpers::error_processor($validator)], 403);
                }
                $name = $request->input('name');

                $paginator = StoreLogic::search_stores($name, $zone_id, $request->category_id, $limit, $offset, $type, $longitude, $latitude, $filter, $rating_count);
                break;

            case 'discounted':

                $paginator = StoreLogic::get_discounted_stores($zone_id, $limit, $offset, $type, $longitude, $latitude, $filter, $rating_count);
                break;

            case 'category':
                $validator = Validator::make($request->all(), [
                    'category_ids' => 'required|array',
                    'category_ids.*' => 'integer'
                ]);

                if ($validator->fails()) {
                    return response()->json(['errors' => Helpers::error_processor($validator)], 403);
                }

                $category_ids = $request->input('category_ids');

                $paginator = CategoryLogic::category_stores($category_ids, $zone_id, $limit, $offset, $type, $longitude, $latitude, $filter, $rating_count);
                break;

            default:
                $filter_data = $request->query('filter_data', 'all');
                $store_type = $request->query('store_type', 'all');
                $featured = $request->query('featured');
                $paginator = StoreLogic::get_stores($zone_id, $filter_data, $type, $store_type, $limit, $offset, $featured, $longitude, $latitude, $filter, $rating_count);
                break;
        }

        $paginator['stores'] = Helpers::store_data_formatting($paginator['stores'], true);
        return response()->json($paginator, 200);
    }

    public function get_top_offer_near_me(Request $request)
    {
        if (!$request->hasHeader('zoneId')) {
            $errors = [];
            array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }
        $type = $request->query('type', 'all');
        $zone_id= $request->header('zoneId');
        $longitude= $request->header('longitude');
        $latitude= $request->header('latitude');
        $stores = StoreLogic::get_top_offer_near_me($zone_id, $request['limit'], $request['offset'], $type,$longitude,$latitude);
        $stores['stores'] = Helpers::store_data_formatting($stores['stores'], true);


        return response()->json($stores, 200);
    }

}
