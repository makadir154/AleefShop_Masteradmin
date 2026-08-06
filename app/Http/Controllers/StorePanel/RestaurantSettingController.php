<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\RestaurantSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class RestaurantSettingController extends Controller
{
    public function edit()
    {
        $setting = RestaurantSetting::first();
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
        ]);

        $setting = RestaurantSetting::first() ?? new RestaurantSetting();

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

        $setting->save();

        return back()->with('success', 'Restaurant information updated successfully.');
    }
}
