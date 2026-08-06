<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\CourierBranch;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CourierBranchController extends Controller
{
    public function index()
    {
        return view('store-panel::courier.branches.index');
    }

    public function fetch(Request $request)
    {
        $q = trim((string) $request->get('q', ''));

        $items = CourierBranch::query()
            ->when($q, function ($qr) use ($q) {
                $qr->where(function ($w) use ($q) {
                    $w->where('name', 'like', "%{$q}%")
                        ->orWhere('code', 'like', "%{$q}%")
                        ->orWhere('phone', 'like', "%{$q}%")
                        ->orWhere('address', 'like', "%{$q}%");
                });
            })
            ->orderByDesc('id')
            ->paginate(10)
            ->appends(['q' => $q]);

        return response()->json([
            'ok' => true,
            'rows_html' => view('store-panel::courier.branches.partials.rows', compact('items'))->render(),
            'pagination_html' => view('store-panel::courier.branches.partials.pagination', compact('items'))->render(),
            'total' => $items->total(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:40', 'unique:courier_branches,code'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        CourierBranch::create(array_merge($data, [
            'is_active' => $request->boolean('is_active', true),
        ]));

        return response()->json([
            'ok' => true,
            'message' => 'Branch saved successfully.',
        ]);
    }

    public function update(Request $request, CourierBranch $branch)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:40', Rule::unique('courier_branches', 'code')->ignore($branch->id)],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $branch->update(array_merge($data, [
            'is_active' => $request->boolean('is_active'),
        ]));

        return response()->json([
            'ok' => true,
            'message' => 'Branch updated successfully.',
        ]);
    }

    public function destroy(CourierBranch $branch)
    {
        if ($branch->pickupShipments()->exists() || $branch->destinationShipments()->exists()) {
            return response()->json([
                'ok' => false,
                'message' => 'This branch has shipments and cannot be deleted.',
            ], 422);
        }

        $branch->delete();

        return response()->json([
            'ok' => true,
            'message' => 'Branch deleted successfully.',
        ]);
    }
}
