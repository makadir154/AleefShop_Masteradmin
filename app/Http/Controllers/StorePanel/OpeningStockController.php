<?php

namespace App\Http\Controllers\StorePanel;

use App\StorePanel\Imports\OpeningStockImport;
use App\Models\StorePanel\Product;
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
        $q = trim((string)$r->q);
        if ($q === '') return response()->json(['ok' => true, 'items' => []]);

        $items = Product::query()
            ->select('id','name','sku','barcode','product_code','stock','buy_price','price')
            ->where(function($qr) use ($q){
                $qr->where('name','like',"%{$q}%")
                   ->orWhere('sku','like',"%{$q}%")
                   ->orWhere('product_code','like',"%{$q}%")
                   ->orWhere('barcode',$q);
            })
            ->orderBy('name')
            ->limit(30)
            ->get()
            ->map(fn($p) => [
                'id' => (int)$p->id,
                'name' => $p->name,
                'sku' => $p->sku,
                'barcode' => $p->barcode,
                'product_code' => $p->product_code,
                'stock' => (float)$p->stock,
                'buy_price' => (float)$p->buy_price,
                'sell_price' => (float)$p->price,
            ]);

        return response()->json(['ok' => true, 'items' => $items]);
    }

    /**
     * Manual UI Save (AJAX)
     * products.stock += qty (aggregate duplicates)
     * stock_movements: type=in, source=opening
     */
    public function store(Request $r)
    {
        $data = $r->validate([
            'date' => ['required','date'],
            'note' => ['nullable','string','max:2000'],

            'items' => ['required','array','min:1'],
            'items.*.product_id' => ['required','integer', Rule::exists('items','id')->where(fn ($q) => $q->where('store_id', storeConfigHelper::storeId()))],
            'items.*.qty' => ['required','numeric','gt:0'],
        ]);

        // Aggregate duplicates
        $map = [];
        foreach ($data['items'] as $row) {
            $pid = (int)$row['product_id'];
            $qty = (float)$row['qty'];
            $map[$pid] = ($map[$pid] ?? 0) + $qty;
        }

        DB::transaction(function () use ($map, $data) {
            $warehouseId = InventoryService::defaultWarehouseId();
            $movementIds = [];

            foreach ($map as $pid => $qty) {
                $qty = round((float) $qty, 6);
                if ($qty <= 0) continue;

                $movement = InventoryService::move([
                    'warehouse_id' => $warehouseId,
                    'product_id' => (int) $pid,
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

        // Aggregate again (safety)
        $map = [];
        foreach ($items as $row) {
            $pid = (int)($row['product_id'] ?? 0);
            $qty = round((float)($row['qty'] ?? 0), 6);
            if ($pid > 0 && $qty > 0) {
                $map[$pid] = ($map[$pid] ?? 0) + $qty;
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

            foreach ($map as $pid => $qty) {
                $movement = InventoryService::move([
                    'warehouse_id' => $warehouseId,
                    'product_id' => (int) $pid,
                    'movement_type' => 'opening',
                    'qty' => (float) $qty,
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
        $products = Product::query()->whereIn('id', array_keys($map))->get(['id','buy_price','cost_price'])->keyBy('id');
        $value = 0.0;
        foreach ($map as $productId => $qty) {
            $product = $products->get((int)$productId);
            $cost = (float)($product?->buy_price ?: $product?->cost_price ?: 0);
            $value += (float)$qty * $cost;
        }
        $value = round($value, 2); if ($value <= 0) return;
        $coa = app(ChartOfAccountsService::class); $inventory = $coa->byCode('INVENTORY-RESALE'); $equity = $coa->byCode('OPENING-STOCK');
        if (!$inventory || !$equity) return;
        app(AccountingJournalService::class)->post([
            'journal_date' => $date,
            'journal_type' => 'system',
            'source_type' => 'opening_stock_live',
            'source_id' => $sourceId ?: abs(crc32($date.'|'.microtime(true))),
            'source_event' => 'opening_stock',
            'description' => 'Opening stock'.($note ? ' - '.$note : ''),
        ], [
            ['account_id'=>$inventory->id,'debit'=>$value,'narration'=>'Opening inventory'],
            ['account_id'=>$equity->id,'credit'=>$value,'narration'=>'Opening stock equity'],
        ]);
    }

}
