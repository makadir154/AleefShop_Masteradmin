<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\KitchenProduction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class KitchenProductionController extends Controller
{
    public function index()
    {
        return view('store-panel::kitchen_production.index');
    }

    public function fetch(Request $request)
    {
        $q = trim((string) $request->get('q', ''));

        $base = KitchenProduction::query()
            ->when($q, function ($qr) use ($q) {
                $qr->where('notes', 'like', "%{$q}%")
                    ->orWhere('status', 'like', "%{$q}%")
                    ->orWhere('production_date', 'like', "%{$q}%")
                    ->orWhere('amount', 'like', "%{$q}%");
            });

        $summary = (clone $base)
            ->selectRaw('COALESCE(SUM(amount),0) as total_amount')
            ->first();

        $items = (clone $base)
            ->orderByDesc('id')
            ->paginate(10)
            ->appends(['q' => $q]);

        $rowsHtml = view('store-panel::kitchen_production.partials.rows', compact('items'))->render();
        $paginationHtml = view('store-panel::kitchen_production.partials.pagination', compact('items'))->render();

        return response()->json([
            'ok' => true,
            'rows_html' => $rowsHtml,
            'pagination_html' => $paginationHtml,
            'total' => $items->total(),
            'summary' => [
                'total_amount' => (float)($summary->total_amount ?? 0),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validateData($request);

        return DB::transaction(function () use ($data) {
            KitchenProduction::create([
                'production_date' => $data['production_date'],
                'amount'          => round((float)$data['amount'], 2),
                'status'          => $data['status'],
                'notes'           => $data['notes'] ?? null,
            ]);

            return response()->json([
                'ok' => true,
                'message' => 'Production saved successfully.',
            ]);
        });
    }

    public function update(Request $request, KitchenProduction $kitchenProduction)
    {
        $data = $this->validateData($request);

        return DB::transaction(function () use ($data, $kitchenProduction) {
            $kitchenProduction->update([
                'production_date' => $data['production_date'],
                'amount'          => round((float)$data['amount'], 2),
                'status'          => $data['status'],
                'notes'           => $data['notes'] ?? null,
            ]);

            return response()->json([
                'ok' => true,
                'message' => 'Production updated successfully.',
            ]);
        });
    }

    public function destroy(KitchenProduction $kitchenProduction)
    {
        return DB::transaction(function () use ($kitchenProduction) {
            $kitchenProduction->delete();

            return response()->json([
                'ok' => true,
                'message' => 'Production deleted successfully.',
            ]);
        });
    }

    private function validateData(Request $request): array
    {
        return $request->validate([
            'production_date' => ['required', 'date'],
            'amount'          => ['required', 'numeric', 'min:0'],
            'status'          => ['required', Rule::in(['in_progress', 'completed'])],
            'notes'           => ['nullable', 'string', 'max:255'],
        ]);
    }
}
