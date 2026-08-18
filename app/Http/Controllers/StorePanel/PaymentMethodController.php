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
            ->when($status, fn($qr) => $qr->where('is_active', $status === 'active' ? 1 : 0))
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
            'code'   => ['nullable','string','max:40','unique:payment_methods,code'],
            'type'   => ['required', Rule::in(['cash','bank','mobile','card','other'])],
            'status' => ['required', Rule::in(['active','inactive'])],
        ]);

        $v['code'] = $v['code'] ? Str::slug($v['code']) : Str::slug($v['name']);
        $v['is_active'] = $v['status'] === 'active';
        unset($v['status']);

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
            'code'   => ['nullable','string','max:40', Rule::unique('payment_methods','code')->ignore($paymentMethod->id)],
            'type'   => ['required', Rule::in(['cash','bank','mobile','card','other'])],
            'status' => ['required', Rule::in(['active','inactive'])],
        ]);

        $v['code'] = $v['code'] ? Str::slug($v['code']) : Str::slug($v['name']);
        $v['is_active'] = $v['status'] === 'active';
        unset($v['status']);

        $paymentMethod->update($v);

        return response()->json([
            'ok' => true,
            'message' => 'Payment method updated successfully.',
        ]);
    }

    public function destroy(PaymentMethod $paymentMethod)
    {
        if ($paymentMethod->accounts()->exists()
            || \Illuminate\Support\Facades\DB::table('sale_payments')->where('payment_method_id', $paymentMethod->id)->exists()
            || \Illuminate\Support\Facades\DB::table('customer_payments')->where('payment_method_id', $paymentMethod->id)->exists()
            || \Illuminate\Support\Facades\DB::table('supplier_payments')->where('payment_method_id', $paymentMethod->id)->exists()) {
            return response()->json(['ok' => false, 'message' => 'This payment method is already used. Deactivate it instead of deleting it.'], 422);
        }

        $paymentMethod->delete();

        return response()->json([
            'ok' => true,
            'message' => 'Payment method deleted successfully.',
        ]);
    }
}
