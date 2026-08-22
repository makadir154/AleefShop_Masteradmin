<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\Store;
use App\Models\StorePanel\StoreConfig;
use App\StorePanel\Helpers\storeConfigHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class VatSettingController extends Controller
{
    public function edit(): View
    {
        $storeId = (int) storeConfigHelper::storeId();
        abort_if($storeId <= 0, 403, 'No store selected.');
        $store = Store::query()->whereKey($storeId)->firstOrFail();
        $config = StoreConfig::firstOrCreate(['store_id' => $storeId]);
        return view('store-panel::vat-settings.edit', compact('store','config'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'vat_enabled' => ['nullable','boolean'],
            'vat_name' => ['required','string','max:60'],
            'vat_registration_no' => ['nullable','string','max:120'],
            'vat_rate' => ['required','numeric','min:0','max:100'],
            'vat_price_mode' => ['required','in:exclusive,inclusive'],
            'vat_rounding' => ['required','integer','min:0','max:4'],
        ]);
        $storeId = (int) storeConfigHelper::storeId();
        abort_if($storeId <= 0, 403, 'No store selected.');
        $enabled = $request->boolean('vat_enabled');
        DB::transaction(function () use ($storeId,$data,$enabled) {
            StoreConfig::updateOrCreate(['store_id'=>$storeId],[
                'vat_enabled'=>$enabled,
                'vat_name'=>$data['vat_name'],
                'vat_registration_no'=>$data['vat_registration_no'] ?? null,
                'vat_rate'=>$data['vat_rate'],
                'vat_price_mode'=>$data['vat_price_mode'],
                'vat_rounding'=>$data['vat_rounding'],
            ]);
            $store = Store::query()->whereKey($storeId)->firstOrFail();
            $gst = json_decode((string)$store->gst, true) ?: [];
            $gst['status'] = $enabled ? '1' : '0';
            $gst['code'] = $data['vat_registration_no'] ?? ($gst['code'] ?? null);
            $store->update(['tax'=>$enabled ? $data['vat_rate'] : 0, 'gst'=>json_encode($gst)]);
        });
        return back()->with('success','VAT configuration updated.');
    }
}
