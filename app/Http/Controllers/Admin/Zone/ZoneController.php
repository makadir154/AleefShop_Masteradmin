<?php

namespace App\Http\Controllers\Admin\Zone;

use App\Models\Order;
use Illuminate\View\View;
use App\Exports\ZoneExport;
use Illuminate\Http\Request;
use App\Services\ZoneService;
use Illuminate\Http\JsonResponse;
use Brian2694\Toastr\Facades\Toastr;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Http\RedirectResponse;
use App\Http\Controllers\BaseController;
use App\Enums\ExportFileNames\Admin\Zone;
use App\Http\Requests\Admin\ZoneAddRequest;
use Illuminate\Database\Eloquent\Collection;
use App\Http\Requests\Admin\ZoneUpdateRequest;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Enums\ViewPaths\Admin\Zone as ZoneViewPath;
use App\Http\Requests\Admin\ZoneModuleUpdateRequest;
use App\Contracts\Repositories\ZoneRepositoryInterface;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use App\Contracts\Repositories\TranslationRepositoryInterface;

class ZoneController extends BaseController
{
    public function __construct(
        protected ZoneRepositoryInterface $zoneRepo,
        protected ZoneService $zoneService,
        protected TranslationRepositoryInterface $translationRepo
    )
    {
    }

    public function index(?Request $request): View|Collection|LengthAwarePaginator|null
    {
        return $this->getAddView($request);
    }

    private function getAddView(Request $request): View
    {
        $zones = $this->zoneRepo->getListWhere(
            searchValue: $request['search'],
            dataLimit: config('default_pagination')
        );
        $language = getWebConfig('language');
        $defaultLang = str_replace('_', '-', app()->getLocale());
        
        // Get countries for dropdown
        $countries = \App\Models\Country::active()->orderBy('name')->get();
        
        // Get selected country from session
        $selectedCountryCode = session('selected_country', 'all');
        $selectedCountryId = null;
        
        if ($selectedCountryCode && $selectedCountryCode !== 'all') {
            $selectedCountry = $countries->firstWhere('iso2', $selectedCountryCode);
            $selectedCountryId = $selectedCountry ? $selectedCountry->id : null;
        }
        
        if (!$selectedCountryId) {
            $defaultCountry = $countries->firstWhere('is_default', true);
            $selectedCountryId = $defaultCountry ? $defaultCountry->id : null;
        }
        
        return view(ZoneViewPath::INDEX[VIEW], compact('zones','language','defaultLang','countries','selectedCountryId'));
    }

    public function add(ZoneAddRequest $request): JsonResponse
    {
        $zoneId = $this->zoneRepo->getLatest()?->id + 1;
        $zone = $this->zoneRepo->add(data: $this->zoneService->getAddData(request: $request, zoneId: $zoneId));

        $this->translationRepo->addByModel(request: $request, model: $zone, modelPath: 'App\Models\Zone', attribute: 'name');
        $this->translationRepo->addByModel(request: $request, model: $zone, modelPath: 'App\Models\Zone', attribute: 'display_name');

        $zones = $this->zoneRepo->getListWhere(
            relations: ['stores','deliverymen'],
            dataLimit: config('default_pagination')
        );

        return response()->json([
            'view'=>view('admin-views.zone.partials._table',compact('zones'))->render(),
            'id'=>$zone->id,
            'total'=>$zones->count()
        ]);
    }

    public function getUpdateView(string|int $id): View|RedirectResponse
    {
        if(env('APP_MODE')=='demo' && $id == 1)
        {
            Toastr::warning(translate('messages.you_can_not_edit_this_zone_please_add_a_new_zone_to_edit'));
            return back();
        }

        $zone = $this->zoneRepo->getWithCoordinateWhere(
            params: ['id'=> $id]
        );

        $area = json_decode($zone['coordinates'][0]->toJson(),true);
        $language = getWebConfig('language');
        $defaultLang = str_replace('_', '-', app()->getLocale());

        return view(ZoneViewPath::UPDATE[VIEW], compact(['zone','area','language','defaultLang']));
    }

    public function update(ZoneUpdateRequest $request, $id): RedirectResponse
    {
        $zone = $this->zoneRepo->update(id: $id ,data: $this->zoneService->getUpdateData(request: $request, zoneId: $id));

        $this->translationRepo->updateByModel(request: $request, model: $zone, modelPath: 'App\Models\Zone', attribute: 'name');
        $this->translationRepo->updateByModel(request: $request, model: $zone, modelPath: 'App\Models\Zone', attribute: 'display_name');

        Toastr::success(translate('messages.zone_updated_successfully'));
        return back();
    }

    public function delete(Request $request): RedirectResponse
    {
        if(env('APP_MODE')=='demo' && $request['id'] == 1)
        {
            Toastr::warning(translate('messages.you_can_not_delete_this_zone_please_add_a_new_zone_to_delete'));
            return back();
        }
        if(Order::where('zone_id',$request['id'])->whereIn('order_status', ['pending','accepted','confirmed','processing','handover','picked_up'])->exists())
        {
            Toastr::warning(translate('messages.you_can_not_delete_this_zone_Please_complete_the_ongoing_orders_of_this_zone'));
            return back();
        }
        $this->zoneRepo->delete(id: $request['id']);
        Toastr::success(translate('messages.zone_deleted_successfully'));
        return back();
    }

    public function exportList(Request $request, string $type): BinaryFileResponse
    {
        $collection = $this->zoneRepo->getExportList($request);
        $data=[
            'data' =>$collection,
            'search' =>$request['search'] ?? null,
        ];
        if($type == 'csv'){
            return Excel::download(new ZoneExport($data), Zone::EXPORT_CSV);
        }
        return Excel::download(new ZoneExport($data), Zone::EXPORT_XLSX);
    }

    public function zoneFilter($id): RedirectResponse
    {
        if($id == 'all')
        {
            if(session()->has('zone_id')){
                session()->forget('zone_id');
            }
        }
        else{
            session()->put('zone_id', $id);
        }

        return back();
    }

    public function getModuleSetupView($id): View
    {
        $zone=$this->zoneRepo->getFirstWhere(
            params: ['id'=>$id],
            relations: ['modules']
        );
        return view(ZoneViewPath::MODULE_SETUP[VIEW], compact('zone'));
    }

    public function getLatestModuleSetupView(): View
    {
        $zone=$this->zoneRepo->getLatest(
            relations: ['modules']
        );
        return view(ZoneViewPath::MODULE_SETUP[VIEW], compact('zone'));
    }

    public function updateModuleSetup(ZoneModuleUpdateRequest $request, $id): RedirectResponse
    {
        $data = $this->zoneService->checkModuleDeliveryCharge(moduleData: $request->module_data);
        if (array_key_exists('flag', $data) && $data['flag'] == 'max_delivery_charge') {
            Toastr::error(translate('Maximum delivery charge must be greater than minimum delivery charge.'));
            return back();
        }
        $this->zoneRepo->zoneModuleSetupUpdate(id: $id ,data: $this->zoneService->getZoneModuleSetupData(request: $request),moduleData: $request->module_data);

        Toastr::success(translate('messages.zone_module_updated_successfully'));
        return redirect()->route('admin.business-settings.zone.home');
    }

    public function getInstruction(): View
    {
        session()->put('zone-instruction', 1);
        $zones = $this->zoneRepo->getWithCountLatest(
            relations: ['stores','deliverymen'],
            dataLimit: config('default_pagination')
        );
        return view(ZoneViewPath::INDEX[VIEW], compact('zones'));
    }

    public function updateStatus(Request $request): RedirectResponse
    {
        if(env('APP_MODE')=='demo' && $request['id'] == 1)
        {
            Toastr::warning('Sorry!You can not inactive this zone!');
            return back();
        }
        $this->zoneRepo->update(id: $request['id'], data: ['status' => $request['status']]);
        Toastr::success(translate('messages.zone_status_updated'));
        return back();
    }

    public function updateDigitalPayment(Request $request): RedirectResponse
    {
        $this->zoneRepo->update(id: $request['id'] ,data: ['digital_payment' => $request['digital_payment']]);
        Toastr::success(translate('messages.zone_digital_payment_status_updated'));
        return back();
    }

    public function updateCashOnDelivery(Request $request): RedirectResponse
    {
        $this->zoneRepo->update(id: $request['id'] ,data: ['cash_on_delivery' => $request['cash_on_delivery']]);
        Toastr::success(translate('messages.zone_cash_on_delivery_status_updated'));
        return back();
    }

    public function updateOfflinePayment(Request $request): RedirectResponse
    {
        $this->zoneRepo->update(id: $request['id'] ,data: ['offline_payment' => $request['offline_payment']]);
        Toastr::success(translate('messages.zone_offline_payment_status_updated'));
        return back();
    }

    public function getCoordinates($id): JsonResponse
    {
        $zone = $this->zoneRepo->getWithCoordinateWhere(
            params: ['id'=> $id]
        );
        $area = json_decode($zone['coordinates'][0]->toJson(),true);
        $data = $this->zoneService->formatCoordinates(coordinates: $area['coordinates']);
        $center = (object)['lat'=>(float)trim(explode(' ',$zone['center'])[1], 'POINT()'), 'lng'=>(float)trim(explode(' ',$zone['center'])[0], 'POINT()')];
        return response()->json(['coordinates'=>$data, 'center'=>$center]);
    }

    public function getAllZoneCoordinates($id = 0): JsonResponse
    {
        $zones = $this->zoneRepo->getActiveListExcept(
            params: ['id'=> $id]
        );

        $data = $this->zoneService->formatZoneCoordinates(zones: $zones);

        return response()->json($data);
    }

    public function getZonesByCountry(Request $request): JsonResponse
    {
        $countryCode = $request->input('country_code', 'all');
        
        $zones = $this->zoneRepo->getListWhere(
            orderBy: ['column' => 'name', 'direction' => 'asc']
        );

        // Apply country filter if not 'all'
        if ($countryCode && $countryCode !== 'all') {
            $zones = $zones->filter(function($zone) use ($countryCode) {
                return $zone->countryRelation && $zone->countryRelation->iso2 === $countryCode;
            });
        }

        $formattedZones = $zones->map(function($zone) {
            return [
                'id' => $zone->id,
                'name' => $zone->name,
                'display_name' => $zone->display_name ?? $zone->name,
            ];
        })->values();

        return response()->json([
            'success' => true,
            'zones' => $formattedZones
        ]);
    }

    public function getStatesByCountry(Request $request): JsonResponse
    {
        $countryId = $request->input('country_id');
        
        if (!$countryId) {
            return response()->json([
                'success' => false,
                'message' => 'Country ID is required',
                'states' => []
            ]);
        }

        $states = \App\Models\State::where('country_id', $countryId)
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json([
            'success' => true,
            'states' => $states
        ]);
    }

    public function getCitiesByState(Request $request): JsonResponse
    {
        $stateId = $request->input('state_id');
        
        if (!$stateId) {
            return response()->json([
                'success' => false,
                'message' => 'State ID is required',
                'cities' => []
            ]);
        }

        $cities = \App\Models\City::where('state_id', $stateId)
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json([
            'success' => true,
            'cities' => $cities
        ]);
    }

    public function getCountryCurrency(Request $request): JsonResponse
    {
        $countryId = $request->input('country_id');
        
        if (!$countryId) {
            return response()->json([
                'success' => false,
                'message' => 'Country ID is required'
            ]);
        }

        $country = \App\Models\Country::find($countryId);
        
        if (!$country) {
            return response()->json([
                'success' => false,
                'message' => 'Country not found'
            ]);
        }

        return response()->json([
            'success' => true,
            'currency_code' => $country->currency_code,
            'currency_symbol' => $country->currency_symbol
        ]);
    }

}
