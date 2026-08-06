<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Customer\Account\LevelTypeEnum;
use App\Http\Controllers\Controller;
use App\Models\LevelPoint;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

class LevelPointController extends Controller
{
    
    public function index()
    {
        $shoppingLevels = LevelPoint::where('type', LevelTypeEnum::SHOPPING->value)->first();
    
    $accountLevels = LevelPoint::where('type', LevelTypeEnum::ACCOUNT_UPGRADE->value)->first();
        return view('admin-views.level.level-point', [
            'shoppingLevels' => $shoppingLevels,
            'accountLevels' => $accountLevels
        ]);
    }

    public function update(Request $request)
    {
        $validatedData = $request->validate([
            'type' => ['required',Rule::enum(LevelTypeEnum::class)],
            'level_1' => 'required|numeric',
            'level_2' => 'required|numeric',
            'level_3' => 'required|numeric',
            'level_4' => 'required|numeric',
            'level_5' => 'required|numeric',
            'level_6' => 'required|numeric',
            'level_7' => 'required|numeric',
            'level_8' => 'required|numeric',
            'level_9' => 'required|numeric',
            'level_10' => 'required|numeric',
        ]);

        $levelData = Arr::except($validatedData, ['type']);

        LevelPoint::query()
        ->where('type',$request->type)
        ->update($levelData);
    
        Toastr::success(translate("messages.level_".$request->type."_updated"));

        return redirect()->back()->with('success', 'Coin setup updated successfully!');
    }
}