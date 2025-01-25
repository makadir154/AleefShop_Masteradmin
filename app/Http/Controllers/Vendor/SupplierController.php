<?php

namespace App\Http\Controllers\Vendor;

use App\Exports\StoreSupplierExport;
use App\Http\Controllers\Controller;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;

class SupplierController extends Controller
{

    public function add_new()
    {
        return view('vendor-views.supplier.add-new');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'email' => 'required|unique:suppliers',
            'phone' => 'sometimes|regex:/^([0-9\s\-\+\(\)]*)$/|max:20|unique:suppliers',
            'address' => 'sometimes'

        ]);

        $supplier = new Supplier();
        $supplier->name = $request->name;
        $supplier->email = $request->email;
        $supplier->phone = $request->phone;
        $supplier->address = $request->address;
        $supplier->created_by = auth('vendor')->user()->id;
        $supplier->save();

        Toastr::success('Supplier added successfully!');
        return redirect()->route('vendor.supplier.list');
    }

    function list(Request $request)
    {
        $key = explode(' ', $request['search']);
        $suppliers = Supplier::where('created_by', auth('vendor')->user()->id)
            ->when(isset($key), function ($query) use ($key) {
                $query->where(function ($q) use ($key) {
                    foreach ($key as $value) {
                        $q->orWhere('name', 'like', "%{$value}%");
                        $q->orWhere('phone', 'like', "%{$value}%");
                        $q->orWhere('email', 'like', "%{$value}%");
                    }
                });
            })

            ->latest()->paginate(config('default_pagination'));
        return view('vendor-views.supplier.list', compact('suppliers'));
    }

    public function edit($id)
    {
        $supplier = Supplier::where('created_by', auth('vendor')->user()->id)->where(['id' => $id])->first();


        if (!$supplier) {
            Toastr::warning(translate('messages.access_denied'));
            return back();
        }

        return view('vendor-views.supplier.edit', compact('supplier'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required',
            'email' => 'sometimes|unique:suppliers,email,' . $id,
            'phone' => 'sometimes|regex:/^([0-9\s\-\+\(\)]*)$/|max:20|unique:suppliers,phone,' . $id,
            'is_active' => 'required|in:0,1'
        ]);

        $supplier = Supplier::where('created_by', auth('vendor')->user()->id)->where('id', $id)->first();

        if (!$supplier) {
            Toastr::error('no supplier found');
            return redirect()->route('vendor.supplier.list');
        }

        $supplier->name = $request->name;
        $supplier->phone = $request->phone;
        $supplier->email = $request->email;
        $supplier->address = $request->address;
        $supplier->is_active = $request->is_active;
        $supplier->save();

        Toastr::success('supplier updated successfully!');
        return redirect()->route('vendor.supplier.list');
    }

    public function distroy($id)
    {
        $role = Supplier::where('created_by', auth('vendor')->user()->id)->where(['id' => $id])->delete();
        Toastr::info(translate('messages.supplier_deleted_successfully'));
        return back();
    }

    public function list_export(Request $request)
    {

        $search = explode(' ', $request['search']);
        $em = Supplier::where('created_by', auth('vendor')->user()->id)
            ->when(isset($search), function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    foreach ($search as $value) {
                        $q->orWhere('name', 'like', "%{$value}%");
                        $q->orWhere('phone', 'like', "%{$value}%");
                        $q->orWhere('email', 'like', "%{$value}%");
                    }
                });
            })
            ->latest()->get();
        $data = [
            'suppliers' => $em,
            'search' => $request->search ?? null,
        ];

        if ($request->type == 'excel') {
            return Excel::download(new StoreSupplierExport($data), 'suppliers.xlsx');
        } else if ($request->type == 'csv') {
            return Excel::download(new StoreSupplierExport($data), 'suppliers.csv');
        }
    }
}