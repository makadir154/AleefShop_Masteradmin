<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Country;
use App\Models\Currency;
use App\Models\State;
use App\Models\Zone;
use App\Scopes\ZoneScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ZoneWorkspaceController extends Controller
{
    private function authorizeMasterAdmin(): void
    {
        abort_unless(
            auth('admin')->check() && (int) auth('admin')->user()->role_id === 1,
            403,
            'Zone business configuration is restricted to the Global Super Admin.'
        );
    }

    public function index(int $zone)
    {
        $this->authorizeMasterAdmin();

        $zoneModel = Zone::withoutGlobalScope(ZoneScope::class)->findOrFail($zone);
        $countries = Country::query()->orderBy('name')->get(['id', 'name', 'iso2']);
        $states = State::query()->where('country_id', $zoneModel->country)->orderBy('name')->get(['id', 'name', 'country_id']);
        $cities = City::query()->where('country_id', $zoneModel->country)
            ->when($zoneModel->state, fn ($query) => $query->where('state_id', $zoneModel->state))
            ->orderBy('name')->get(['id', 'name', 'state_id', 'country_id']);
        $currencies = Currency::query()->active()->orderBy('currency_code')->get(['id', 'currency_code', 'currency_symbol', 'country']);
        $modules = DB::table('modules')->orderBy('module_name')->get(['id', 'module_name', 'module_type', 'status']);
        $moduleIds = Schema::hasTable('module_zone')
            ? DB::table('module_zone')->where('zone_id', $zoneModel->id)->pluck('module_id')->map(fn ($id) => (int) $id)->all()
            : [];

        $storeCount = DB::table('stores')->where('zone_id', $zoneModel->id)->count();
        $activeStoreCount = DB::table('stores')->where('zone_id', $zoneModel->id)->where('active', 1)->count();

        return view('admin-views.zone-workspaces.index', compact(
            'zoneModel', 'countries', 'states', 'cities', 'currencies',
            'modules', 'moduleIds', 'storeCount', 'activeStoreCount'
        ));
    }

    public function update(Request $request, int $zone)
    {
        $this->authorizeMasterAdmin();

        $zoneModel = Zone::withoutGlobalScope(ZoneScope::class)->findOrFail($zone);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'display_name' => ['nullable', 'string', 'max:160'],
            'country' => ['required', 'integer', Rule::exists('countries', 'id')->where(fn ($query) => $query->where('is_active', true))],
            'state' => ['nullable', 'integer', 'exists:states,id'],
            'city' => ['nullable', 'integer', 'exists:cities,id'],
            'currency_id' => ['nullable', 'integer', Rule::exists('currencies', 'id')->where(fn ($query) => $query->where('is_active', true))],
            'status' => ['required', 'boolean'],
            'cash_on_delivery' => ['required', 'boolean'],
            'digital_payment' => ['required', 'boolean'],
            'offline_payment' => ['required', 'boolean'],
            'increased_delivery_fee_status' => ['required', 'boolean'],
            'increased_delivery_fee' => ['required', 'integer', 'min:0', 'max:999999'],
            'increase_delivery_charge_message' => ['nullable', 'string', 'max:500'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        if (! empty($data['state']) && ! DB::table('states')
            ->where('id', $data['state'])->where('country_id', $data['country'])->exists()) {
            throw ValidationException::withMessages(['state' => 'Selected State does not belong to the selected Country.']);
        }
        if (! empty($data['city']) && ! DB::table('cities')
            ->where('id', $data['city'])->where('country_id', $data['country'])
            ->when(! empty($data['state']), fn ($query) => $query->where('state_id', $data['state']))->exists()) {
            throw ValidationException::withMessages(['city' => 'Selected City does not belong to the selected Country / State.']);
        }

        $hasStores = DB::table('stores')->where('zone_id', $zoneModel->id)->exists();
        $geographyChanged = (int) $zoneModel->country !== (int) $data['country']
            || (int) ($zoneModel->state ?? 0) !== (int) ($data['state'] ?? 0)
            || (int) ($zoneModel->city ?? 0) !== (int) ($data['city'] ?? 0);
        abort_if(
            $hasStores && $geographyChanged,
            422,
            'This Zone already contains Stores. Move or reassign those Stores through the approved migration process before changing the Zone geography.'
        );

        DB::transaction(function () use ($zoneModel, $data) {
            $locked = Zone::withoutGlobalScope(ZoneScope::class)->lockForUpdate()->findOrFail($zoneModel->id);
            $before = $locked->only([
                'name', 'display_name', 'country', 'state', 'city', 'currency_id',
                'status', 'cash_on_delivery', 'digital_payment', 'offline_payment',
                'increased_delivery_fee_status', 'increased_delivery_fee',
                'increase_delivery_charge_message',
            ]);

            $locked->forceFill([
                'name' => $data['name'],
                'display_name' => $data['display_name'] ?? null,
                'country' => (int) $data['country'],
                'state' => $data['state'] ?: null,
                'city' => $data['city'] ?: null,
                'currency_id' => $data['currency_id'] ?: null,
                'status' => (int) $data['status'],
                'cash_on_delivery' => (bool) $data['cash_on_delivery'],
                'digital_payment' => (bool) $data['digital_payment'],
                'offline_payment' => (bool) $data['offline_payment'],
                'increased_delivery_fee_status' => (int) $data['increased_delivery_fee_status'],
                'increased_delivery_fee' => (float) $data['increased_delivery_fee'],
                'increase_delivery_charge_message' => $data['increase_delivery_charge_message'] ?? null,
            ])->save();

            if (Schema::hasTable('aleefshop_audit_events')) {
                DB::table('aleefshop_audit_events')->insert([
                    'event_key' => 'zone.business_settings.updated',
                    'subject_type' => Zone::class,
                    'subject_id' => $locked->id,
                    'actor_id' => auth('admin')->id(),
                    'actor_type' => 'admin',
                    'country_id' => (int) $locked->country,
                    'before_data' => json_encode($before),
                    'after_data' => json_encode($locked->only(array_keys($before))),
                    'reason' => $data['reason'],
                    'occurred_at' => now(),
                ]);
            }
        });

        return redirect()->route('admin.business-settings.zone-workspaces.index', $zoneModel->id)
            ->with('success', 'Zone business settings updated and audit logged.');
    }
}
