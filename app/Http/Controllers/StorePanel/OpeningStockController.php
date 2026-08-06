<?php

namespace App\Http\Controllers\StorePanel;

use App\StorePanel\Imports\OpeningStockImport;
use App\Models\StorePanel\Product;
use App\Models\StorePanel\StockMovement;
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
                'stock' => (int)$p->stock,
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
            'items.*.product_id' => ['required','integer','exists:items,id'],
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

            $products = Product::whereIn('id', array_keys($map))
                ->lockForUpdate()
                ->get(['id','stock'])
                ->keyBy('id');

            foreach ($map as $pid => $qtyFloat) {
                $p = $products->get($pid);
                if (!$p) continue;

                // quantity is integer in your stock_movements + products.stock
                $qty = (int) round($qtyFloat);

                if ($qty <= 0) continue;

                $p->increment('stock', $qty);

                StockMovement::create([
                    'product_id' => $pid,
                    'date'       => $data['date'],
                    'type'       => 'in',
                    'quantity'   => $qty,
                    'source'     => 'opening',
                    'source_id'  => null,
                    'note'       => $data['note'] ? ('Opening: '.$data['note']) : 'Opening stock',
                ]);
            }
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

        // Convert qty to integer aggregation for your DB
        foreach ($items as &$it) {
            $it['qty'] = (int) round((float)($it['qty'] ?? 0));
        }
        unset($it);

        // remove any 0 qty after rounding
        $items = array_values(array_filter($items, fn($x) => (int)($x['qty'] ?? 0) > 0));

        if (empty($items)) {
            throw ValidationException::withMessages([
                'file' => 'All qty became 0 after rounding. Use integer qty or change DB to decimal.',
            ]);
        }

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
            $qty = (int) round((float)($row['qty'] ?? 0));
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
            $products = Product::whereIn('id', array_keys($map))
                ->lockForUpdate()
                ->get(['id','stock'])
                ->keyBy('id');

            foreach ($map as $pid => $qty) {
                $p = $products->get($pid);
                if (!$p) continue;

                $p->increment('stock', $qty);

                StockMovement::create([
                    'product_id' => $pid,
                    'date'       => $data['date'],
                    'type'       => 'in',
                    'quantity'   => $qty,
                    'source'     => 'opening',
                    'source_id'  => null,
                    'note'       => $data['note']
                        ? ('Opening (Excel): '.$data['note'])
                        : 'Opening stock (Excel)',
                ]);
            }
        });

        Cache::forget("opening_import:{$data['token']}");

        return redirect()
            ->route('store-panel.opening.stock.screen')
            ->with('success', 'Opening stock imported successfully.');
    }
}
