<?php

namespace App\Http\Controllers\Vendor;

use App\CentralLogics\Helpers;
use App\Exports\StorePurchaseExport;
use App\Exports\StoreSupplierExport;
use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\Purchase;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Brian2694\Toastr\Facades\Toastr;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class PurchaseController extends Controller
{

    public function add_new()
    {
        $storeId = Helpers::get_store_id();

        $items = Item::select('id', 'name')
            ->where('store_id', $storeId)
            ->get();


        $suppliers = Supplier::select('id', 'name')
            ->where('created_by', auth('vendor')->user()->id)
            ->get();


        return view('vendor-views.purchase.add-new', ['items' => $items, 'suppliers' => $suppliers]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'item_id' => 'required|exists:items,id',
            'quantity' => 'required|integer|min:1',
            'unit_cost' => 'nullable|numeric|min:1',
            'purchase_date' => 'required|date',
            'note' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            $purchase = new Purchase();
            $purchase->supplier_id = $request->supplier_id;
            $purchase->item_id = $request->item_id;
            $purchase->quantity = $request->quantity;
            $purchase->unit_cost = $request->unit_cost;
            $purchase->purchase_date = $request->purchase_date;
            $purchase->note = $request->note;
            $purchase->created_by = auth('vendor')->user()->id;
            $purchase->save();

            $item = Item::find($request->item_id);
            $item->stock += $request->quantity;
            $item->save();


            DB::commit();
        } catch (Exception $ex) {
            DB::rollBack();
            logs()->error($ex);
            Toastr::error('Somthing went wrong on server!');
            return redirect()->route('vendor.purchase.list');
        }

        Toastr::success('Purchase recorded successfully!');
        return redirect()->route('vendor.purchase.list');
    }

    function list(Request $request)
    {
        $key =  $request->input('search', ''); // Get the search term

        $purchases = Purchase::with([
            'supplier:id,name',
            'item:id,name'
        ])->where('created_by', auth('vendor')->user()->id)
            ->when(!empty($key), function ($query) use ($key) {
                $query->where(function ($q) use ($key) {

                    $q->orWhereHas('supplier', function ($supplierQuery) use ($key) {
                        $supplierQuery->where('name', 'like', "%{$key}%")
                            ->orWhere('phone', 'like', "%{$key}%")
                            ->orWhere('email', 'like', "%{$key}%");
                    })
                        ->orWhereHas('item', function ($itemQuery) use ($key) {
                            $itemQuery->where('name', 'like', "%{$key}%");
                        });
                });
            })
            ->latest()
            ->paginate(config('default_pagination'));

        return view('vendor-views.purchase.list', compact('purchases'));
    }


    public function list_export(Request $request)
    {

        $key = $request['search'];
        $purchases = Purchase::with([
            'supplier:id,name',
            'item:id,name'
        ])->where('created_by', auth('vendor')->user()->id)
            ->when(!empty($key), function ($query) use ($key) {
                $query->where(function ($q) use ($key) {

                    $q->orWhereHas('supplier', function ($supplierQuery) use ($key) {
                        $supplierQuery->where('name', 'like', "%{$key}%")
                            ->orWhere('phone', 'like', "%{$key}%")
                            ->orWhere('email', 'like', "%{$key}%");
                    })
                        ->orWhereHas('item', function ($itemQuery) use ($key) {
                            $itemQuery->where('name', 'like', "%{$key}%");
                        });
                });
            })
            ->latest()
            ->paginate(config('default_pagination'));
        $data = [
            'purchases' => $purchases,
            'search' => $request->search ?? null,
        ];

        if ($request->type == 'excel') {
            return Excel::download(new StorePurchaseExport($data), 'purchases.xlsx');
        } else if ($request->type == 'csv') {
            return Excel::download(new StorePurchaseExport($data), 'purchases.csv');
        }
    }
}