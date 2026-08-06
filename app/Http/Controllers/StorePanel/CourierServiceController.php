<?php

namespace App\Http\Controllers\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;
use App\Models\StorePanel\CourierService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CourierServiceController extends Controller
{
    public function index()
    {
        return view('store-panel::courier.services.index');
    }

    public function fetch(Request $request)
    {
        $q = trim((string) $request->get('q', ''));

        $items = CourierService::query()
            ->when($q, function ($qr) use ($q) {
                $qr->where(function ($w) use ($q) {
                    $w->where('name', 'like', "%{$q}%")
                        ->orWhere('code', 'like', "%{$q}%");
                });
            })
            ->orderByDesc('id')
            ->paginate(10)
            ->appends(['q' => $q]);

        return response()->json([
            'ok' => true,
            'rows_html' => view('store-panel::courier.services.partials.rows', compact('items'))->render(),
            'pagination_html' => view('store-panel::courier.services.partials.pagination', compact('items'))->render(),
            'total' => $items->total(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => [
                'required',
                'string',
                'max:40',
                Rule::unique('courier_services', 'code')
                    ->where(fn ($query) => $query->where('store_id', storeConfigHelper::storeId())),
            ],
            'base_charge' => ['required', 'numeric', 'min:0'],
            'per_kg_charge' => ['required', 'numeric', 'min:0'],
            'cod_percent' => ['nullable', 'numeric', 'min:0'],
            'point_per_currency' => ['nullable', 'numeric', 'min:0'],
            'estimated_days' => ['required', 'integer', 'min:1'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        CourierService::create(array_merge($data, [
            'cod_percent' => $data['cod_percent'] ?? 0,
            'point_per_currency' => $data['point_per_currency'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]));

        return response()->json([
            'ok' => true,
            'message' => 'Service saved successfully.',
        ]);
    }

    public function update(Request $request, CourierService $service)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => [
                'required',
                'string',
                'max:40',
                Rule::unique('courier_services', 'code')
                    ->where(fn ($query) => $query->where('store_id', storeConfigHelper::storeId()))
                    ->ignore($service->id),
            ],
            'base_charge' => ['required', 'numeric', 'min:0'],
            'per_kg_charge' => ['required', 'numeric', 'min:0'],
            'cod_percent' => ['nullable', 'numeric', 'min:0'],
            'point_per_currency' => ['nullable', 'numeric', 'min:0'],
            'estimated_days' => ['required', 'integer', 'min:1'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $service->update(array_merge($data, [
            'cod_percent' => $data['cod_percent'] ?? 0,
            'point_per_currency' => $data['point_per_currency'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]));

        return response()->json([
            'ok' => true,
            'message' => 'Service updated successfully.',
        ]);
    }

    public function destroy(CourierService $service)
    {
        if ($service->shipments()->exists()) {
            return response()->json([
                'ok' => false,
                'message' => 'This service has shipments and cannot be deleted.',
            ], 422);
        }

        $service->delete();

        return response()->json([
            'ok' => true,
            'message' => 'Service deleted successfully.',
        ]);
    }
}
