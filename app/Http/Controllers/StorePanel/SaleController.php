<?php

namespace App\Http\Controllers\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;
use App\Models\StorePanel\AccountTransaction;
use App\Models\StorePanel\Account;
use App\Models\StorePanel\PaymentMethod;
use App\Models\StorePanel\Warehouse;
use App\Models\StorePanel\User;
use App\Models\StorePanel\Product;
use App\Models\StorePanel\ProductUnit;
use App\Models\StorePanel\Sale;
use App\Models\StorePanel\SaleItem;
use App\Models\StorePanel\SalePayment;
use App\Models\StorePanel\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\StorePanel\Services\SaleInvoiceService;
use App\StorePanel\Services\InventoryService;
use Illuminate\Validation\ValidationException;

class SaleController extends Controller
{
    public function index()
    {
        $customers = User::forCurrentStore()->orderBy('name')->get(['id', 'name', 'phone']);
        return view('store-panel::sales.index', compact('customers'));
    }

    // AJAX list: pagination + search by invoice
    public function fetch(Request $request)
    {
        $q          = trim((string) $request->get('q', ''));
        $customerId = $request->get('customer_id');
        $from       = $request->get('from_date');
        $to         = $request->get('to_date');
        $perPage    = (int) ($request->get('per_page', 10) ?: 10);

        if ($perPage <= 0) {
            $perPage = 10;
        }
        if ($perPage > 100) {
            $perPage = 100;
        }

        $items = Sale::query()
            ->with([
                'customer:id,name,phone',
                'items:id,sale_id,product_id,qty,unit_price,line_total',
            ])
            ->withSum('salePayments as paid_from_sale_payments', 'amount')
            ->withSum('customerPaymentAllocations as allocated_discount', 'discount')
            ->when($q, fn($qr) => $qr->where('invoice_no', 'like', "%{$q}%"))
            ->when($customerId, fn($qr) => $qr->where('customer_id', $customerId))
            ->when($from, fn($qr) => $qr->whereDate('sale_date', '>=', $from))
            ->when($to, fn($qr) => $qr->whereDate('sale_date', '<=', $to))
            ->orderByDesc('id')
            ->paginate($perPage)
            ->appends([
                'q'           => $q,
                'customer_id' => $customerId,
                'from_date'   => $from,
                'to_date'     => $to,
                'per_page'    => $perPage,
            ]);

        return response()->json([
            'ok'              => true,
            'rows_html'       => view('store-panel::sales.partials.rows', compact('items'))->render(),
            'pagination_html' => view('store-panel::sales.partials.pagination', compact('items'))->render(),
            'total'           => $items->total(),
        ]);
    }
    // AJAX modal details
    public function show(Sale $sale)
    {
        $sale->load([
            'customer:id,name,phone,email,address',
            'items.product:id,name,sku',
            'items.unit:id,unit',
            'payments:id,sale_id,payment_method_id,account_id,amount,reference',
            'payments.paymentMethod:id,name',
            'payments.account:id,name',
            'customerPaymentAllocations:id,sale_id,discount',
        ]);

        $paid = round((float) $sale->payments->sum('amount'), 2);
        $discount = round((float) $sale->customerPaymentAllocations->sum('discount'), 2);
        $due  = max(0, round((float) $sale->total - $paid - $discount, 2));

        $sale->paid_amount = $paid;
        $sale->due_amount  = $due;

        return response()->json([
            'ok'   => true,
            'html' => view('store-panel::sales.partials.show_modal', compact('sale'))->render(),
        ]);
    }

    public function create()
    {
        $customers = User::forCurrentStore()->orderBy('name')->get(['id', 'name', 'phone', 'email', 'address']);

        $products = Product::orderBy('name')->get([
            'id',
            'name',
            'sku',
            'price',
            'b2b_price',
            'buy_price',
            'stock',
            'unit_id',
        ]);

        if (storeConfigHelper::isB2b()) {
            $products->each(function ($product) {
                $product->sell_price = (float) ($product->b2b_price ?? $product->price ?? 0);
            });
        }

        $units = ProductUnit::orderBy('unit')->get(['id', 'unit']);

        return view('store-panel::sales.create', compact('customers', 'products', 'units'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateSale($request);

        return DB::transaction(function () use ($validated) {
            $inv = SaleInvoiceService::next('INV', storeConfigHelper::storeId());

            [$subtotal, $total, $itemsPrepared] = $this->prepareItemsAndTotals($validated['items']);

            $paymentType = $validated['payment_type'];
            $paid = ($paymentType === 'cash' && $validated['status'] === 'confirmed') ? $total : 0;
            $due  = max(0, round($total - $paid, 2));

            $sale = Sale::create([
                'invoice_no'   => $inv,
                'sale_date'    => $validated['sale_date'],
                'customer_id'  => $validated['customer_id'] ?? null,
                'payment_type' => $paymentType,
                'subtotal'     => $subtotal,
                'total'        => $total,
                'paid_amount'  => $paid, // stored snapshot
                'due_amount'   => $due,  // stored snapshot
                'status'       => $validated['status'],
                'remark'       => $validated['remark'] ?? null,
            ]);

            foreach ($itemsPrepared as $it) {
                $sale->items()->create($it);
            }

            // A one-off sale price must never mutate the product master price.
            if ($sale->status === 'confirmed') {
                $this->applyStockForSale($sale->id, -1);

                if ($paymentType === 'cash' && $total > 0) {
                    $this->recordCashPayment($sale, $total);
                }
            }

            return response()->json([
                'ok'        => true,
                'message'   => 'Sale created successfully.',
                'print_url' => route('store-panel.sales.print', $sale),
                'redirect'  => route('store-panel.sales.index'),
            ]);
        });
    }

    public function edit(Sale $sale)
    {
        if ($sale->payment_type !== 'credit') {
            return redirect()->route('store-panel.sales.index')
                ->with('error', 'Only credit sales are editable.');
        }

        $sale->load([
            'items.product:id,name,sku,price,b2b_price,buy_price,unit_id',
            'items.unit:id,unit',
            'customer:id,name,phone,email,address',
        ]);

        $customers = User::forCurrentStore()->orderBy('name')->get(['id', 'name', 'phone', 'email', 'address']);

        $products = Product::orderBy('name')->get([
            'id',
            'name',
            'sku',
            'price',
            'b2b_price',
            'buy_price',
            'stock',
            'unit_id',
        ]);

        if (storeConfigHelper::isB2b()) {
            $products->each(function ($product) {
                $product->sell_price = (float) ($product->b2b_price ?? $product->price ?? 0);
            });
        }

        $units = ProductUnit::orderBy('unit')->get(['id', 'unit']);

        return view('store-panel::sales.edit', compact('sale', 'customers', 'products', 'units'));
    }

    public function update(Request $request, Sale $sale)
    {
        if ($sale->payment_type !== 'credit') {
            return response()->json([
                'ok'      => false,
                'message' => 'Only credit sales are editable.',
            ], 422);
        }

        if ($sale->status === 'cancelled') {
            return response()->json([
                'ok'      => false,
                'message' => 'Cancelled sale cannot be updated.',
            ], 422);
        }

        $validated = $this->validateSale($request);
        $validated['payment_type'] = 'credit';

        if (empty($validated['customer_id'])) {
            return response()->json([
                'message' => 'Validation error',
                'errors'  => ['customer_id' => ['Customer is required for credit sales.']],
            ], 422);
        }

        return DB::transaction(function () use ($sale, $validated) {
            if ($sale->status === 'confirmed') {
                $this->applyStockForSale($sale->id, +1);
            }

            $sale->items()->delete();

            [$subtotal, $total, $itemsPrepared] = $this->prepareItemsAndTotals($validated['items']);

            $paymentType = 'credit';
            $paid = (float) SalePayment::where('sale_id', $sale->id)->sum('amount');
            $discount = (float) $sale->customerPaymentAllocations()->sum('discount');
            $due  = max(0, round($total - $paid - $discount, 2));

            $sale->update([
                'sale_date'    => $validated['sale_date'],
                'customer_id'  => $validated['customer_id'],
                'payment_type' => $paymentType,
                'subtotal'     => $subtotal,
                'total'        => $total,
                'paid_amount'  => $paid,
                'due_amount'   => $due,
                'status'       => $validated['status'],
                'remark'       => $validated['remark'] ?? null,
            ]);

            foreach ($itemsPrepared as $it) {
                $sale->items()->create($it);
            }

            if ($sale->status === 'confirmed') {
                $this->applyStockForSale($sale->id, -1);
            }

            return response()->json([
                'ok'        => true,
                'message'   => 'Credit sale updated successfully.',
                'print_url' => route('store-panel.sales.print', $sale),
                'redirect'  => route('store-panel.sales.index'),
            ]);
        });
    }

    public function destroy(Sale $sale)
    {
        return DB::transaction(function () use ($sale) {
            $sale->load(['items', 'payments']);

            if ($sale->status === 'confirmed') {
                $this->applyStockForSale($sale->id, +1);
            }

            AccountTransaction::where('reference_table', 'sales')
                ->where('reference_id', $sale->id)
                ->delete();

            SalePayment::where('sale_id', $sale->id)->delete();
            SaleItem::where('sale_id', $sale->id)->delete();

            $sale->delete();

            return response()->json([
                'ok'      => true,
                'message' => 'Sale deleted successfully.',
            ]);
        });
    }

    public function print(Sale $sale)
    {
        $sale->load([
            'items.product',
            'items.productUnit',
            'customer',
            'user',
            'payments.paymentMethod',
            'payments.account',
            'customerPaymentAllocations',
        ]);

        $sale->paid_amount = round((float) $sale->payments->sum('amount'), 2);
        $allocatedDiscount = round((float) $sale->customerPaymentAllocations->sum('discount'), 2);
        $sale->due_amount  = max(0, round((float) $sale->total - (float) $sale->paid_amount - $allocatedDiscount, 2));

        return view('store-panel::pos.receipt_80mm', compact('sale'));
    }

    private function validateSale(Request $request): array
    {
        $data = $request->validate([
            'sale_date'    => ['required', 'date'],
            'status'       => ['required', Rule::in(['draft', 'confirmed', 'cancelled'])],
            'payment_type' => ['required', Rule::in(['cash', 'credit'])],
            'customer_id'  => ['nullable', User::existsRuleForCurrentStore()],
            'remark'       => ['nullable', 'string', 'max:255'],

            'items'                   => ['required', 'array', 'min:1'],
            'items.*.product_id'      => ['required', Product::existsRuleForCurrentStore()],
            'items.*.product_unit_id' => ['nullable', 'exists:units,id'],
            'items.*.unit_price'      => ['required', 'numeric', 'min:0'],
            'items.*.qty'             => ['required', 'numeric', 'min:0.001'],
        ]);

        if (($data['payment_type'] ?? '') === 'credit' && empty($data['customer_id'])) {
            abort(response()->json([
                'message' => 'Validation error',
                'errors'  => ['customer_id' => ['Customer is required for credit sales.']],
            ], 422));
        }

        return $data;
    }

    private function prepareItemsAndTotals(array $items): array
    {
        $subtotal = 0;
        $prepared = [];

        $unitIds = collect($items)->pluck('product_unit_id')->filter()->unique()->values();
        $unitMap = $unitIds->isEmpty()
            ? collect()
            : ProductUnit::whereIn('id', $unitIds)->get(['id', 'unit'])->keyBy('id');

        $productIds = collect($items)->pluck('product_id')->filter()->unique()->values();

        $productMap = $productIds->isEmpty()
            ? collect()
            : Product::whereIn('id', $productIds)
                ->get(['id', 'buy_price', 'price', 'retail_price', 'b2b_price'])
                ->keyBy('id');

        $productBuyMap = $productMap->mapWithKeys(fn ($product) => [$product->id => $product->buy_price]);

        $avgBuyRows = $productIds->isEmpty()
            ? collect()
            : DB::table('purchase_items')
            ->selectRaw('product_id,
                    CASE WHEN SUM(qty) > 0
                         THEN (SUM(unit_cost * qty) / SUM(qty))
                         ELSE 0 END as avg_buy')
            ->whereIn('product_id', $productIds)
            ->groupBy('product_id')
            ->get();

        $avgBuyMap = $avgBuyRows->pluck('avg_buy', 'product_id');

        foreach ($items as $row) {
            $pid = (int) ($row['product_id'] ?? 0);

            $product = $productMap->get($pid);
            $unitPrice = storeConfigHelper::isB2b()
                ? (float) ($product?->b2b_price ?? $product?->price ?? 0)
                : (float) ($row['unit_price'] ?? 0);
            $qty       = (float) ($row['qty'] ?? 0);

            $line = round($unitPrice * $qty, 2);
            $subtotal += $line;

            $unitId = !empty($row['product_unit_id']) ? (int) $row['product_unit_id'] : null;
            $baseValue = $unitId ? (float) ($unitMap[$unitId]->base_value ?? 1) : 1;
            if ($baseValue <= 0) {
                $baseValue = 1;
            }

            $qtyBase = $qty * $baseValue;
            $unitPriceBase = $unitPrice / $baseValue;

            $avgBuy   = (float) ($avgBuyMap[$pid] ?? 0);
            $fallback = (float) ($productBuyMap[$pid] ?? 0);
            $buyAvg   = $avgBuy > 0 ? $avgBuy : $fallback;

            $buyPrice = $buyAvg;
            $buyTotal = round($buyAvg * $qty, 2);

            $prepared[] = [
                'product_id'       => $pid,
                'product_unit_id'  => $unitId,
                'unit_price'       => $unitPrice,
                'qty'              => $qty,
                'qty_base'         => $qtyBase,
                'unit_price_base'  => $unitPriceBase,
                'buy_price'        => round($buyPrice, 2),
                'buy_price_base'   => $buyAvg,
                'buy_total'        => $buyTotal,
                'line_total'       => $line,
            ];
        }

        $subtotal = round($subtotal, 2);
        $total = $subtotal;

        return [$subtotal, $total, $prepared];
    }

    /**
     * Post a manual cash sale to the same payment/account ledger used by POS.
     */
    private function recordCashPayment(Sale $sale, float $amount): void
    {
        $cashMethod = PaymentMethod::query()
            ->where('is_active', 1)
            ->where(function ($q) {
                $q->where('type', 'cash')->orWhere('code', 'cash');
            })
            ->orderBy('id')
            ->first();

        if (! $cashMethod) {
            throw ValidationException::withMessages([
                'payment_type' => ['No active Cash payment method is configured.'],
            ]);
        }

        $account = Account::query()
            ->where('payment_method_id', $cashMethod->id)
            ->where('is_active', 1)
            ->orderByDesc('is_primary')
            ->orderBy('id')
            ->lockForUpdate()
            ->first();

        if (! $account) {
            throw ValidationException::withMessages([
                'payment_type' => ['Create an active Cash account before saving a cash sale.'],
            ]);
        }

        SalePayment::create([
            'sale_id' => $sale->id,
            'payment_method_id' => $cashMethod->id,
            'account_id' => $account->id,
            'amount' => round($amount, 2),
            'reference' => $sale->invoice_no,
            'source_type' => 'manual_sale',
            'source_id' => $sale->id,
        ]);

        AccountTransaction::create([
            'account_id' => $account->id,
            'dc' => 'credit',
            'amount' => round($amount, 2),
            'type' => 'sale',
            'reference_no' => $sale->invoice_no,
            'reference_id' => $sale->id,
            'reference_table' => 'sales',
            'tx_date' => $sale->sale_date->toDateString(),
            'remark' => 'Manual cash sale',
            'created_by' => storeConfigHelper::actorId(),
        ]);
    }

    /**
     * Reverse/reapply inventory through InventoryService whenever a warehouse is
     * configured. This keeps warehouse_stocks and stock_movements synchronized
     * and rejects negative stock. Legacy installations without a warehouse use
     * the product movement balance with the same negative-stock protection.
     */
    private function applyStockForSale(int $saleId, int $direction): void
    {
        $storeId = (int) storeConfigHelper::storeId();

        if ($direction === +1) {
            InventoryService::reverseSource('sale', $saleId, $storeId);
            return;
        }

        // Ensure a previous source movement is never duplicated.
        InventoryService::reverseSource('sale', $saleId, $storeId);

        $sale = Sale::select('id', 'sale_date', 'invoice_no')->findOrFail($saleId);
        $items = SaleItem::where('sale_id', $saleId)->get([
            'product_id', 'qty_base', 'product_unit_id', 'buy_price_base', 'buy_price'
        ]);

        $warehouse = Warehouse::query()
            ->active()
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->first();

        if ($warehouse) {
            foreach ($items as $it) {
                InventoryService::move([
                    'warehouse_id' => $warehouse->id,
                    'product_id' => (int) $it->product_id,
                    'movement_type' => 'sale',
                    'qty' => (float) $it->qty_base,
                    'cost' => (float) ($it->buy_price_base ?: $it->buy_price ?: 0),
                    'date' => $sale->sale_date->toDateString(),
                    'product_unit_id' => $it->product_unit_id,
                    'source' => 'sale',
                    'source_id' => $sale->id,
                    'reference_type' => Sale::class,
                    'reference_id' => $sale->id,
                    'note' => 'Sale ' . $sale->invoice_no,
                ]);
            }
            return;
        }

        foreach ($items as $it) {
            $product = Product::query()->whereKey($it->product_id)->lockForUpdate()->firstOrFail();
            $qty = (float) $it->qty_base;

            if ((bool) $product->track_stock && (float) $product->current_stock + 0.000001 < $qty) {
                throw ValidationException::withMessages([
                    'items' => ["Insufficient stock for {$product->name}. Available: "
                        . number_format((float) $product->current_stock, 3)
                        . ', requested: ' . number_format($qty, 3) . '.'],
                ]);
            }

            StockMovement::create([
                'product_id' => (int) $it->product_id,
                'product_unit_id' => $it->product_unit_id,
                'date' => $sale->sale_date,
                'type' => 'out',
                'movement_type' => 'sale',
                'quantity' => $qty,
                'signed_qty' => -$qty,
                'cost' => (float) ($it->buy_price_base ?: $it->buy_price ?: 0),
                'source' => 'sale',
                'source_id' => $sale->id,
                'reference_type' => Sale::class,
                'reference_id' => $sale->id,
                'note' => 'Sale ' . $sale->invoice_no,
            ]);
        }
    }

}
