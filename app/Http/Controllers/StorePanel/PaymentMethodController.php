<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\PaymentMethod;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class PaymentMethodController extends Controller
{
    public function index()
    {
        return view('store-panel::payment_methods.index');
    }

    // AJAX list: pagination + search
    public function fetch(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        $status = $request->get('status'); // optional
        $type = $request->get('type');     // optional

        $items = PaymentMethod::query()
            ->when($q, function ($qr) use ($q) {
                $qr->where(function ($w) use ($q) {
                    $w->where('name', 'like', "%{$q}%")
                      ->orWhere('code', 'like', "%{$q}%");
                });
            })
            ->when($status, fn($qr) => $qr->where('status', $status))
            ->when($type, fn($qr) => $qr->where('type', $type))
            ->orderByDesc('id')
            ->paginate(10)
            ->appends([
                'q' => $q,
                'status' => $status,
                'type' => $type,
            ]);

        $rowsHtml = view('store-panel::payment_methods.partials.rows', compact('items'))->render();
        $paginationHtml = view('store-panel::payment_methods.partials.pagination', compact('items'))->render();

        return response()->json([
            'ok' => true,
            'rows_html' => $rowsHtml,
            'pagination_html' => $paginationHtml,
            'total' => $items->total(),
        ]);
    }

    public function store(Request $request)
    {
        $v = $request->validate([
            'name'   => ['required','string','max:120','unique:payment_methods,name'],
            'code'   => ['nullable','string','max:50','unique:payment_methods,code'],
            'type'   => ['required', Rule::in(['cash','bank','mobile','card','other'])],
            'status' => ['required', Rule::in(['active','inactive'])],
        ]);

        $v['code'] = $v['code'] ? Str::slug($v['code']) : Str::slug($v['name']);

        PaymentMethod::create($v);

        return response()->json([
            'ok' => true,
            'message' => 'Payment method created successfully.',
        ]);
    }

    public function update(Request $request, PaymentMethod $paymentMethod)
    {
        $v = $request->validate([
            'name'   => ['required','string','max:120', Rule::unique('payment_methods','name')->ignore($paymentMethod->id)],
            'code'   => ['nullable','string','max:50', Rule::unique('payment_methods','code')->ignore($paymentMethod->id)],
            'type'   => ['required', Rule::in(['cash','bank','mobile','card','other'])],
            'status' => ['required', Rule::in(['active','inactive'])],
        ]);

        $v['code'] = $v['code'] ? Str::slug($v['code']) : Str::slug($v['name']);

        $paymentMethod->update($v);

        return response()->json([
            'ok' => true,
            'message' => 'Payment method updated successfully.',
        ]);
    }

    public function destroy(PaymentMethod $paymentMethod)
    {
        $paymentMethod->delete();

        return response()->json([
            'ok' => true,
            'message' => 'Payment method deleted successfully.',
        ]);
    }
}
