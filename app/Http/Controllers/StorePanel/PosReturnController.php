<?php

namespace App\Http\Controllers\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;
use App\Models\StorePanel\Account;
use App\Models\StorePanel\PosRegister;
use App\Models\StorePanel\Product;
use App\Models\StorePanel\Sale;
use App\Models\StorePanel\SaleReturn;
use App\StorePanel\Services\SaleReturnService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class PosReturnController extends Controller
{
    public function screen()
    {
        $storeId = $this->currentStoreId();

        $registers = PosRegister::query()
            ->when($this->hasColumn((new PosRegister())->getTable(), 'store_id'), function ($query) use ($storeId) {
                $query->where('store_id', $storeId);
            })
            ->where('status', 'active')
            ->orderBy('id')
            ->get();

        $accounts = Account::query()
            ->paymentTransaction()
            ->with('method:id,name,code,type')
            ->orderByDesc('is_primary')
            ->orderBy('name')
            ->get(['id', 'name', 'account_no', 'provider', 'payment_method_id', 'type', 'is_primary']);

        return view('store-panel::pos_returns.fullscreen', compact('registers', 'accounts'));
    }

    /**
     * Invoice return: show sold items + returned qty + available qty
     */
    public function findInvoice(Request $request)
    {
        $storeId = $this->currentStoreId();

        $request->validate([
            'invoice_no' => ['required', 'string', 'max:120'],
        ]);

        $invoiceNo = trim((string) $request->get('invoice_no'));

        $sale = Sale::query()
            ->with([
                'customer:id,name,phone',
                'items.product:id,name,sku,barcode,product_code,unit_id,store_id,price,stock',
            ])
            ->when($this->salesTableHasStoreId(), function ($query) use ($storeId) {
                $query->where('store_id', $storeId);
            })
            ->where('invoice_no', $invoiceNo)
            ->first();

        if (! $sale) {
            return response()->json([
                'ok' => false,
                'message' => 'Invoice not found',
            ]);
        }

        $saleItemIds = $sale->items->pluck('id')->filter()->values();

        $returnedQuery = DB::table('sale_return_items')
            ->join('sale_returns', 'sale_returns.id', '=', 'sale_return_items.sale_return_id')
            ->where('sale_returns.status', 'confirmed')
            ->whereNotNull('sale_return_items.sale_item_id')
            ->whereIn('sale_return_items.sale_item_id', $saleItemIds)
            ->groupBy('sale_return_items.sale_item_id')
            ->selectRaw('sale_return_items.sale_item_id, SUM(sale_return_items.qty) as returned_qty');

        if ($this->hasColumn('sale_returns', 'store_id')) {
            $returnedQuery->where('sale_returns.store_id', $storeId);
        }

        $returnedMap = $returnedQuery->pluck('returned_qty', 'sale_item_id');

        $items = $sale->items->map(function ($item) use ($returnedMap) {
            $sold = (float) ($item->qty ?? 0);
            $returned = (float) ($returnedMap[$item->id] ?? 0);
            $available = max(0, $sold - $returned);
            $product = $item->product;

            return [
                'sale_item_id' => $item->id,
                'product_id' => $item->product_id,

                'name' => $product?->name ?? '-',
                'sku' => $product?->sku,
                'barcode' => $product?->barcode,
                'product_code' => $product?->product_code,

                'sold_qty' => $sold,
                'returned_qty' => $returned,
                'available_qty' => $available,

                'unit_price' => (float) ($item->unit_price ?? $item->price ?? 0),
            ];
        })->values();

        return response()->json([
            'ok' => true,
            'sale' => [
                'id' => $sale->id,
                'invoice_no' => $sale->invoice_no,
                'sale_date' => $sale->sale_date,
                'customer_id' => $sale->customer_id,
                'customer' => $sale->customer ? [
                    'name' => $sale->customer->name,
                    'phone' => $sale->customer->phone,
                ] : null,
                'total' => (float) ($sale->total ?? 0),
            ],
            'items' => $items,
        ]);
    }

    /**
     * Direct Return product search (no invoice)
     */
    public function searchProducts(Request $request)
    {
        $storeId = $this->currentStoreId();

        $q = trim((string) $request->get('q', ''));

        if ($q === '') {
            return response()->json([
                'ok' => true,
                'items' => [],
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Current database
        |--------------------------------------------------------------------------
        | Product model uses items table.
        | Sell price is items.price, not sell_price.
        */
        $products = Product::query()
            ->where('items.store_id', $storeId)
            ->where(function ($qr) use ($q) {
                $qr->where('items.name', 'like', "%{$q}%")
                    ->orWhere('items.sku', 'like', "%{$q}%")
                    ->orWhere('items.barcode', 'like', "%{$q}%")
                    ->orWhere('items.product_code', 'like', "%{$q}%");
            })
            ->orderBy('items.name')
            ->limit(25)
            ->get([
                'items.id',
                'items.name',
                'items.sku',
                'items.barcode',
                'items.product_code',
                'items.price',
                'items.stock',
                'items.store_id',
            ]);

        $productIds = $products->pluck('id')->all();
        $movementMap = $this->movementStockMap($productIds, $storeId);

        $items = $products->map(function ($product) use ($movementMap) {
            $openingStock = (float) ($product->stock ?? 0);
            $movementStock = (float) ($movementMap[$product->id] ?? 0);

            return [
                'id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'barcode' => $product->barcode,
                'product_code' => $product->product_code,

                'sell_price' => (float) ($product->price ?? 0),
                'price' => (float) ($product->price ?? 0),

                'stock' => $openingStock + $movementStock,
            ];
        })->values();

        return response()->json([
            'ok' => true,
            'items' => $items,
        ]);
    }

    public function store(Request $request, SaleReturnService $service)
    {
        $storeId = $this->currentStoreId();

        $data = $request->validate([
            'mode' => ['required', Rule::in(['refund', 'exchange', 'adjustment'])],

            'sale_id' => [
                'nullable',
                'integer',
                $this->existsInStore('sales', 'id', $storeId),
            ],

            'customer_id' => [
                'nullable',
                'integer',
                $this->existsInStore('users', 'id', $storeId),
            ],

            'pos_register_id' => [
                'nullable',
                'integer',
                $this->existsInStore((new PosRegister())->getTable(), 'id', $storeId),
            ],

            'pos_register_session_id' => [
                'nullable',
                'integer',
                $this->existsInStore('pos_register_sessions', 'id', $storeId),
            ],

            'discount' => ['nullable', 'numeric', 'min:0'],
            'vat' => ['nullable', 'numeric', 'min:0'],

            'return_items' => ['required', 'array', 'min:1'],

            'return_items.*.product_id' => [
                'required',
                'integer',
                Rule::exists('items', 'id')->where(function ($query) use ($storeId) {
                    $query->where('store_id', $storeId);
                }),
            ],

            'return_items.*.sale_item_id' => [
                'nullable',
                'integer',
                Rule::exists('sale_items', 'id'),
            ],

            'return_items.*.qty' => ['required', 'numeric', 'min:0.001'],
            'return_items.*.price' => ['required', 'numeric', 'min:0'],

            'exchange_items' => ['nullable', 'array'],

            'exchange_items.*.product_id' => [
                'required_with:exchange_items',
                'integer',
                Rule::exists('items', 'id')->where(function ($query) use ($storeId) {
                    $query->where('store_id', $storeId);
                }),
            ],

            'exchange_items.*.qty' => ['required_with:exchange_items', 'numeric', 'min:0.001'],
            'exchange_items.*.price' => ['required_with:exchange_items', 'numeric', 'min:0'],

            'refund_payments' => ['nullable', 'array'],

            'refund_payments.*.account_id' => [
                'required_with:refund_payments',
                'integer',
                $this->existsInStore((new Account())->getTable(), 'id', $storeId),
            ],

            'refund_payments.*.amount' => ['required_with:refund_payments', 'numeric', 'min:0.01'],
            'refund_payments.*.reference' => ['nullable', 'string', 'max:120'],

            'reason' => ['nullable', 'string', 'max:120'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        if (! empty($data['refund_payments'])) {
            foreach ($data['refund_payments'] as $index => &$payment) {
                $account = Account::query()->paymentTransaction()->whereKey((int) ($payment['account_id'] ?? 0))->first();
                if (! $account) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        "refund_payments.{$index}.account_id" => 'Select a valid cash, bank or mobile bank account.',
                    ]);
                }
                if (! $account->payment_method_id) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        "refund_payments.{$index}.account_id" => 'Selected account must be linked to a payment method in Chart of Accounts.',
                    ]);
                }
                $payment['payment_method_id'] = (int) $account->payment_method_id;
            }
            unset($payment);
        }

        if (! empty($data['sale_id'])) {
            $sale = Sale::query()
                ->when($this->salesTableHasStoreId(), function ($query) use ($storeId) {
                    $query->where('store_id', $storeId);
                })
                ->find($data['sale_id']);

            abort_if(! $sale, 422, 'Invalid sale for this store.');
        }

        $this->validateReturnItemsBelongToSale($data, $storeId);
        $this->validateExchangeItemsStock($data, $storeId);

        /*
        |--------------------------------------------------------------------------
        | Store info
        |--------------------------------------------------------------------------
        | Keep this in payload so SaleReturnService can save store_id if the
        | sale_returns table/model supports it.
        */
        if ($this->hasColumn('sale_returns', 'store_id')) {
            $data['store_id'] = $storeId;
        }

        $result = $service->process($data, \App\StorePanel\Helpers\storeConfigHelper::actorId());

        return response()->json($result);
    }

    public function print(SaleReturn $saleReturn)
    {
        $storeId = $this->currentStoreId();
        $this->ensureOwnSaleReturn($saleReturn, $storeId);

        $saleReturn->load([
            'customer',
            'sale',
            'exchangeSale',
            'items.product',
            'payments.method',
            'payments.account',
            'user',
        ]);

        $return = $saleReturn;
        $items = $saleReturn->items;
        $payments = $saleReturn->payments;

        return view('store-panel::pos_returns.print_thermal', compact('return', 'items', 'payments'));
    }

    private function validateReturnItemsBelongToSale(array $data, int $storeId): void
    {
        if (empty($data['sale_id'])) {
            return;
        }

        $saleItemIds = collect($data['return_items'] ?? [])
            ->pluck('sale_item_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (empty($saleItemIds)) {
            return;
        }

        $validSaleItemIds = DB::table('sale_items')
            ->where('sale_id', $data['sale_id'])
            ->whereIn('id', $saleItemIds)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        foreach ($saleItemIds as $saleItemId) {
            if (! in_array((int) $saleItemId, $validSaleItemIds, true)) {
                abort(422, 'Invalid sale item for this invoice.');
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Available return qty check
        |--------------------------------------------------------------------------
        */
        $returnedQuery = DB::table('sale_return_items')
            ->join('sale_returns', 'sale_returns.id', '=', 'sale_return_items.sale_return_id')
            ->where('sale_returns.status', 'confirmed')
            ->whereIn('sale_return_items.sale_item_id', $saleItemIds)
            ->groupBy('sale_return_items.sale_item_id')
            ->selectRaw('sale_return_items.sale_item_id, SUM(sale_return_items.qty) as returned_qty');

        if ($this->hasColumn('sale_returns', 'store_id')) {
            $returnedQuery->where('sale_returns.store_id', $storeId);
        }

        $returnedMap = $returnedQuery->pluck('returned_qty', 'sale_item_id');

        $soldMap = DB::table('sale_items')
            ->whereIn('id', $saleItemIds)
            ->pluck('qty', 'id');

        $requestedMap = collect($data['return_items'])
            ->filter(fn ($row) => ! empty($row['sale_item_id']))
            ->groupBy('sale_item_id')
            ->map(fn ($rows) => $rows->sum(fn ($row) => (float) $row['qty']));

        foreach ($requestedMap as $saleItemId => $requestedQty) {
            $soldQty = (float) ($soldMap[$saleItemId] ?? 0);
            $returnedQty = (float) ($returnedMap[$saleItemId] ?? 0);
            $availableQty = max(0, $soldQty - $returnedQty);

            if ((float) $requestedQty > $availableQty + 0.000001) {
                abort(422, "Return qty exceeds available qty. Available: {$availableQty}");
            }
        }
    }

    private function validateExchangeItemsStock(array $data, int $storeId): void
    {
        $items = $data['exchange_items'] ?? [];

        if (empty($items)) {
            return;
        }

        $productIds = collect($items)
            ->pluck('product_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $products = Product::query()
            ->where('store_id', $storeId)
            ->whereIn('id', $productIds)
            ->get(['id', 'name', 'stock'])
            ->keyBy('id');

        $movementMap = $this->movementStockMap($productIds, $storeId);

        $requestedMap = collect($items)
            ->groupBy('product_id')
            ->map(fn ($rows) => $rows->sum(fn ($row) => (float) $row['qty']));

        foreach ($requestedMap as $productId => $requestedQty) {
            $product = $products[$productId] ?? null;

            if (! $product) {
                abort(422, 'Invalid exchange product selected.');
            }

            $availableStock = (float) ($product->stock ?? 0) + (float) ($movementMap[$productId] ?? 0);

            if ((float) $requestedQty > $availableStock + 0.000001) {
                abort(422, "Exchange qty exceeds stock for {$product->name}. Available: {$availableStock}");
            }
        }
    }

    private function movementStockMap(array $productIds, int $storeId)
    {
        $productIds = array_values(array_unique(array_filter($productIds)));

        if (empty($productIds)) {
            return collect();
        }

        return DB::table('stock_movements')
            ->where('store_id', $storeId)
            ->whereIn('product_id', $productIds)
            ->select(
                'product_id',
                DB::raw("
                    COALESCE(SUM(
                        CASE
                            WHEN type = 'in' THEN quantity
                            WHEN type = 'out' THEN -quantity
                            ELSE 0
                        END
                    ), 0) as movement_stock
                ")
            )
            ->groupBy('product_id')
            ->pluck('movement_stock', 'product_id');
    }

    private function existsInStore(string $table, string $column, int $storeId)
    {
        $rule = Rule::exists($table, $column);

        if ($this->hasColumn($table, 'store_id')) {
            $rule->where(function ($query) use ($storeId) {
                $query->where('store_id', $storeId);
            });
        }

        return $rule;
    }

    private function ensureOwnSaleReturn(SaleReturn $saleReturn, int $storeId): void
    {
        $returnTable = (new SaleReturn())->getTable();

        $exists = SaleReturn::query()
            ->when(
                $this->hasColumn($returnTable, 'store_id'),
                function ($query) use ($returnTable, $storeId) {
                    $query->where($returnTable . '.store_id', $storeId);
                },
                function ($query) use ($storeId) {
                    if ($this->salesTableHasStoreId()) {
                        $query->whereHas('sale', function ($sale) use ($storeId) {
                            $sale->where('store_id', $storeId);
                        });
                    }
                }
            )
            ->whereKey($saleReturn->getKey())
            ->exists();

        abort_if(! $exists, 403, 'This sale return does not belong to your store.');
    }

    private function salesTableHasStoreId(): bool
    {
        return $this->hasColumn('sales', 'store_id');
    }

    private function hasColumn(string $table, string $column): bool
    {
        return Schema::hasTable($table) && Schema::hasColumn($table, $column);
    }

    private function currentStoreId(): int
    {
        $storeId = storeConfigHelper::storeId();

        abort_if(! $storeId, 403, 'No store assigned to this vendor.');

        return (int) $storeId;
    }
}
