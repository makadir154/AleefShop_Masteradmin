<?php

namespace App\Http\Controllers\StorePanel;

use App\StorePanel\Imports\OpeningStockImport;
use App\Models\StorePanel\Product;
use App\Models\StorePanel\ProductVariant;
use App\StorePanel\Services\InventoryService;
use App\StorePanel\Services\Accounting\AccountingJournalService;
use App\StorePanel\Services\Accounting\ChartOfAccountsService;
use App\StorePanel\Helpers\storeConfigHelper;
use Illuminate\Validation\Rule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;

class OpeningStockController extends Controller
{
    public function screen()
    {
        return view('store-panel::opening_stock.pos_fullscreen');
    }

    public function searchProducts(Request $r)
    {
        // Reuse the Purchase POS search so Opening Stock gets identical product,
        // barcode, SKU, item-code and variant suggestions with warehouse stock.
        return app(PurchasePosController::class)->searchProducts($r);
    }

    /**
     * Manual UI Save (AJAX)
     * products.stock += qty (aggregate duplicates)
     * stock_movements: type=in, source=opening
     */
    public function store(Request $r)
    {
        $data = $r->validate([
            'date' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => [
                'required', 'integer',
                Rule::exists('items', 'id')->where(fn ($query) => $query->where('store_id', storeConfigHelper::storeId())),
            ],
            'items.*.product_variant_id' => ['nullable', 'integer', Rule::exists('product_variants', 'id')],
            'items.*.qty' => ['required', 'numeric', 'gt:0'],
        ]);

        // Aggregate duplicates by product + variant, never merge two variants together.
        $map = [];
        foreach ($data['items'] as $index => $row) {
            $productId = (int) $row['product_id'];
            $variantId = ! empty($row['product_variant_id']) ? (int) $row['product_variant_id'] : null;
            $qty = round((float) $row['qty'], 6);

            if ($variantId && ! ProductVariant::query()
                ->whereKey($variantId)
                ->where('product_id', $productId)
                ->exists()) {
                throw ValidationException::withMessages([
                    "items.$index.product_variant_id" => 'The selected variant does not belong to this product.',
                ]);
            }

            $key = $productId . ':' . ($variantId ?? 0);
            if (! isset($map[$key])) {
                $map[$key] = [
                    'product_id' => $productId,
                    'product_variant_id' => $variantId,
                    'qty' => 0,
                ];
            }
            $map[$key]['qty'] += $qty;
        }

        DB::transaction(function () use ($map, $data) {
            $warehouseId = InventoryService::defaultWarehouseId();
            $movementIds = [];

            foreach ($map as $item) {
                $qty = round((float) $item['qty'], 6);
                if ($qty <= 0) {
                    continue;
                }

                $movement = InventoryService::move([
                    'warehouse_id' => $warehouseId,
                    'product_id' => (int) $item['product_id'],
                    'product_variant_id' => $item['product_variant_id'],
                    'movement_type' => 'opening',
                    'qty' => $qty,
                    'date' => $data['date'],
                    'source' => 'opening',
                    'source_id' => null,
                    'user_id' => storeConfigHelper::actorId(),
                    'note' => $data['note'] ? ('Opening: ' . $data['note']) : 'Opening stock',
                ]);
                $movementIds[] = (int) $movement->id;
            }

            $this->postOpeningStockJournal($map, $data['date'], $data['note'] ?? null, $movementIds ? max($movementIds) : null);
        });

        return response()->json([
            'ok' => true,
            'message' => 'Opening stock saved successfully.',
        ]);
    }

    /**
     * Excel Upload -> Preview (Maatwebsite Excel)
     * headings: qty + (product_code or sku or barcode)
     */
    public function importUpload(Request $r)
    {
        $r->validate([
            'file' => ['required','file','mimes:xlsx,xls,csv'],
        ]);

        $import = new OpeningStockImport();
        Excel::import($import, $r->file('file'));

        $items  = $import->items ?? [];
        $errors = $import->errors ?? [];

        if (empty($items)) {
            throw ValidationException::withMessages([
                'file' => 'No valid rows found. Required: qty + product_code/sku/barcode',
            ]);
        }

        // Preserve fractional quantities (KG, gram, litre, etc.).
        foreach ($items as &$it) {
            $it['qty'] = round((float) ($it['qty'] ?? 0), 6);
        }
        unset($it);
        $items = array_values(array_filter($items, fn ($x) => (float) ($x['qty'] ?? 0) > 0));

        $token = Str::random(40);

        Cache::put("opening_import:$token", [
            'items' => $items,
        ], now()->addMinutes(30));

        return view('store-panel::opening_stock.import_preview', [
            'token'  => $token,
            'items'  => $items,
            'errors' => $errors,
        ]);
    }

    /**
     * Commit preview -> save to DB
     * products.stock += qty
     * stock_movements (in/opening)
     */
    public function importCommit(Request $r)
    {
        $data = $r->validate([
            'token' => ['required','string'],
            'date'  => ['required','date'],
            'note'  => ['nullable','string','max:2000'],
        ]);

        $payload = Cache::get("opening_import:{$data['token']}");
        if (!$payload) {
            throw ValidationException::withMessages([
                'token' => 'Import session expired. Upload again.',
            ]);
        }

        $items = $payload['items'] ?? [];
        if (!$items) {
            throw ValidationException::withMessages([
                'token' => 'No valid rows found to save.',
            ]);
        }

        // Aggregate again (safety). Current Excel format imports base products;
        // variant support remains available in the manual POS-style entry.
        $map = [];
        foreach ($items as $row) {
            $productId = (int) ($row['product_id'] ?? 0);
            $qty = round((float) ($row['qty'] ?? 0), 6);
            if ($productId > 0 && $qty > 0) {
                $key = $productId . ':0';
                if (! isset($map[$key])) {
                    $map[$key] = ['product_id' => $productId, 'product_variant_id' => null, 'qty' => 0];
                }
                $map[$key]['qty'] += $qty;
            }
        }

        if (!$map) {
            throw ValidationException::withMessages([
                'token' => 'Nothing to save.',
            ]);
        }

        DB::transaction(function () use ($map, $data) {
            $warehouseId = InventoryService::defaultWarehouseId();
            $movementIds = [];

            foreach ($map as $item) {
                $movement = InventoryService::move([
                    'warehouse_id' => $warehouseId,
                    'product_id' => (int) $item['product_id'],
                    'product_variant_id' => $item['product_variant_id'],
                    'movement_type' => 'opening',
                    'qty' => (float) $item['qty'],
                    'date' => $data['date'],
                    'source' => 'opening',
                    'source_id' => null,
                    'user_id' => storeConfigHelper::actorId(),
                    'note' => $data['note'] ? ('Opening (Excel): ' . $data['note']) : 'Opening stock (Excel)',
                ]);
                $movementIds[] = (int) $movement->id;
            }
            $this->postOpeningStockJournal($map, $data['date'], $data['note'] ?? 'Excel import', $movementIds ? max($movementIds) : null);
        });

        Cache::forget("opening_import:{$data['token']}");

        return redirect()
            ->route('store-panel.opening.stock.screen')
            ->with('success', 'Opening stock imported successfully.');
    }
    private function postOpeningStockJournal(array $map, string $date, ?string $note = null, ?int $sourceId = null): void
    {
        $productIds = collect($map)->pluck('product_id')->map(fn ($id) => (int) $id)->unique()->values();
        $variantIds = collect($map)->pluck('product_variant_id')->filter()->map(fn ($id) => (int) $id)->unique()->values();

        $products = Product::query()
            ->whereIn('id', $productIds)
            ->get(['id', 'buy_price', 'cost_price'])
            ->keyBy('id');
        $variants = $variantIds->isEmpty()
            ? collect()
            : ProductVariant::query()->whereIn('id', $variantIds)->get(['id', 'product_id', 'buy_price'])->keyBy('id');

        $value = 0.0;
        foreach ($map as $item) {
            $product = $products->get((int) $item['product_id']);
            $variant = ! empty($item['product_variant_id'])
                ? $variants->get((int) $item['product_variant_id'])
                : null;
            $cost = (float) ($variant?->buy_price ?: $product?->buy_price ?: $product?->cost_price ?: 0);
            $value += (float) $item['qty'] * $cost;
        }

        $value = round($value, 2);
        if ($value <= 0) {
            return;
        }

        $coa = app(ChartOfAccountsService::class);
        $inventory = $coa->byCode('INVENTORY-RESALE');
        $equity = $coa->byCode('OPENING-STOCK');
        if (! $inventory || ! $equity) {
            return;
        }

        app(AccountingJournalService::class)->post([
            'journal_date' => $date,
            'journal_type' => 'system',
            'source_type' => 'opening_stock_live',
            'source_id' => $sourceId ?: abs(crc32($date . '|' . microtime(true))),
            'source_event' => 'opening_stock',
            'description' => 'Opening stock' . ($note ? ' - ' . $note : ''),
        ], [
            ['account_id' => $inventory->id, 'debit' => $value, 'narration' => 'Opening inventory'],
            ['account_id' => $equity->id, 'credit' => $value, 'narration' => 'Opening stock equity'],
        ]);
    }

}
