<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\RestaurantSetting;
use App\StorePanel\Helpers\storeConfigHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RestaurantSettingController extends Controller
{
    public function edit()
    {
        $store = storeConfigHelper::store();
        abort_unless($store && strtolower((string) storeConfigHelper::moduleType()) === 'restaurant', 403);

        $setting = RestaurantSetting::query()->firstOrNew(['store_id' => $store->id]);
        $setting->fill([
            'name' => $setting->name ?: $store->name,
            'address' => $setting->address ?: $store->address,
            'mobile' => $setting->mobile ?: $store->phone,
            'email' => $setting->email ?: $store->email,
            'logo_path' => $setting->logo_path ?: $store->logo,
        ]);

        return view('store-panel::restaurant-settings.edit', compact('setting'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'name'    => ['required', 'string', 'max:200'],
            'address' => ['nullable', 'string', 'max:255'],
            'mobile'  => ['nullable', 'string', 'max:40'],
            'email'   => ['nullable', 'email', 'max:120'],
            'logo'    => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'default_order_type' => ['required', Rule::in(['dine_in', 'takeaway', 'delivery'])],
            'kitchen_refresh_seconds' => ['required', 'integer', 'min:5', 'max:300'],
            'ongoing_refresh_seconds' => ['required', 'integer', 'min:5', 'max:300'],
        ]);

        $store = storeConfigHelper::store();
        abort_unless($store && strtolower((string) storeConfigHelper::moduleType()) === 'restaurant', 403);
        $setting = RestaurantSetting::query()->firstOrNew(['store_id' => $store->id]);

        // Upload into public/restaurant
        if ($request->hasFile('logo')) {
            // delete old file from public
            if ($setting->logo_path) {
                $old = public_path($setting->logo_path); // "restaurant/xxx.jpg"
                if (file_exists($old)) @unlink($old);
            }

            $file = $request->file('logo');
            $ext  = $file->getClientOriginalExtension();

            $filename = 'logo-' . now()->format('YmdHis') . '-' . Str::random(6) . '.' . $ext;
            $folder   = public_path('restaurant');

            if (!is_dir($folder)) {
                @mkdir($folder, 0755, true);
            }

            $file->move($folder, $filename);

            // save relative path used by asset()
            $setting->logo_path = 'restaurant/' . $filename;
        }

        $setting->name    = $data['name'];
        $setting->address = $data['address'] ?? null;
        $setting->mobile  = $data['mobile'] ?? null;
        $setting->email   = $data['email'] ?? null;
        $setting->kitchen_screen_enabled = $request->boolean('kitchen_screen_enabled');
        $setting->ongoing_orders_enabled = $request->boolean('ongoing_orders_enabled');
        $setting->show_prepaid_payment = $request->boolean('show_prepaid_payment');
        $setting->auto_send_to_kitchen = $request->boolean('auto_send_to_kitchen');
        $setting->allow_partial_payment = $request->boolean('allow_partial_payment');
        $setting->require_table_for_dine_in = $request->boolean('require_table_for_dine_in');
        $setting->default_order_type = $data['default_order_type'];
        $setting->kitchen_refresh_seconds = (int) $data['kitchen_refresh_seconds'];
        $setting->ongoing_refresh_seconds = (int) $data['ongoing_refresh_seconds'];

        $setting->save();

        return back()->with('success', 'Restaurant profile and order workflow updated successfully.');
    }
}
