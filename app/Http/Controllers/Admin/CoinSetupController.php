<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CoinSetupRequest;
use App\Models\CoinSetup;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;

class CoinSetupController extends Controller
{


    public function index()
    {
        $coinData = CoinSetup::query()->get()->toArray();
        return view('admin-views.coin-settings.coin-setup', [
            'coinData' => $coinData
        ]);
    }

    public function update(CoinSetupRequest $coinSetupRequest)
    {

        $validationData = $coinSetupRequest->validated();

        foreach ($validationData as $action => $value) {
            CoinSetup::updateOrInsert(
                ['action' => $action],
                ['value' => $value]
            );
        }

        Toastr::success(translate('messages.coin_setup_updated'));

        return redirect()->back()->with('success', 'Coin setup updated successfully!');
    }
}