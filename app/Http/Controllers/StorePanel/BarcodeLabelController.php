<?php

namespace App\Http\Controllers\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;
use App\Models\StorePanel\Product;
use App\Models\StorePanel\ProductBatch;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BarcodeLabelController extends Controller
{
    public function index()
    {
        $templates = config('label_templates', []);

        return view('store-panel::barcode_labels.index', compact('templates'));
    }

    public function search(Request $request)
    {
        $storeId = $this->currentStoreId();

        $q = trim((string) $request->get('q', ''));

        $items = Product::query()
            ->where('items.store_id', $storeId)
            ->when($q, function ($qr) use ($q) {
                $qr->where(function ($w) use ($q) {
                    $w->where('items.name', 'like', "%{$q}%")
                        ->orWhere('items.sku', 'like', "%{$q}%")
                        ->orWhere('items.barcode', 'like', "%{$q}%")
                        ->orWhere('items.product_code', 'like', "%{$q}%");
                });
            })
            ->orderByDesc('items.id')
            ->limit(20)
            ->get([
                'items.id',
                'items.name',
                'items.sku',
                'items.price',
                'items.barcode',
                'items.product_code',
                'items.currency_code',
                'items.stock',
                'items.image',
            ])
            ->map(function ($product) {
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'sku' => $product->sku,
                    'sell_price' => (float) ($product->price ?? 0),
                    'barcode' => $product->barcode,
                    'product_code' => $product->product_code,
                    'currency_code' => $product->currency_code,
                    'stock' => (float) ($product->stock ?? 0),
                    'image' => $product->image,
                ];
            })
            ->values();

        return response()->json([
            'ok' => true,
            'items' => $items,
        ]);
    }

    public function print(Request $request)
    {
        $storeId = $this->currentStoreId();

        $templates = config('label_templates', []);
        $templateKey = $request->get('template');

        if (! isset($templates[$templateKey])) {
            abort(422, 'Invalid template');
        }

        $tpl = $templates[$templateKey];

        $data = $request->validate([
            'template' => ['required', 'string'],
            'code_source' => ['required', Rule::in(['barcode', 'product_code', 'sku'])],

            'show_company' => ['nullable', 'boolean'],
            'show_name' => ['nullable', 'boolean'],
            'show_price' => ['nullable', 'boolean'],
            'show_code' => ['nullable', 'boolean'],
            'show_mfg_date' => ['nullable', 'boolean'],
            'show_expiry_date' => ['nullable', 'boolean'],

            'barcode_height' => ['nullable', 'numeric', 'min:6', 'max:40'],
            'bar_width' => ['nullable', 'numeric', 'min:0.8', 'max:3.0'],

            'items' => ['required', 'array', 'min:1'],

            'items.*.id' => [
                'required',
                'integer',
                Rule::exists('items', 'id')->where(function ($query) use ($storeId) {
                    $query->where('store_id', $storeId);
                }),
            ],

            'items.*.qty' => ['required', 'integer', 'min:1', 'max:2000'],
        ]);

        $show_company = (bool) $request->boolean(
            'show_company',
            $tpl['defaults']['show_company'] ?? false
        );

        $show_name = (bool) $request->boolean(
            'show_name',
            $tpl['defaults']['show_name'] ?? true
        );

        $show_price = (bool) $request->boolean(
            'show_price',
            $tpl['defaults']['show_price'] ?? true
        );

        $show_code = (bool) $request->boolean(
            'show_code',
            $tpl['defaults']['show_code'] ?? true
        );

        $show_mfg_date = (bool) $request->boolean(
            'show_mfg_date',
            $tpl['defaults']['show_mfg_date'] ?? false
        );

        $show_expiry_date = (bool) $request->boolean(
            'show_expiry_date',
            $tpl['defaults']['show_expiry_date'] ?? false
        );

        $barcodeHeight = (float) ($request->get('barcode_height', $tpl['barcode']['h'] ?? 16));
        $barWidth = (float) ($request->get('bar_width', $tpl['barcode']['w'] ?? 1.35));

        $ids = collect($data['items'])
            ->pluck('id')
            ->unique()
            ->values();

        $products = Product::query()
            ->where('items.store_id', $storeId)
            ->whereIn('items.id', $ids)
            ->get()
            ->keyBy('id');

        // Use the newest active received batch as a fallback for label dates.
        // Product-level manufactured_at / expiry_date are preferred because GRN receipt
        // already keeps those fields in sync with the latest received batch.
        $latestBatches = ProductBatch::query()
            ->whereIn('product_id', $ids)
            ->where(function ($query) {
                $query->where('status', 'active')->orWhereNull('status');
            })
            ->orderByDesc('id')
            ->get()
            ->unique('product_id')
            ->keyBy('product_id');

        foreach ($products as $product) {
            $batch = $latestBatches->get($product->id);
            $product->setAttribute('label_mfg_date', $product->manufactured_at ?: $batch?->mfg_date);
            $product->setAttribute('label_expiry_date', $product->expiry_date ?: $batch?->expiry_date);
        }

        $labels = [];

        foreach ($data['items'] as $row) {
            $product = $products[$row['id']] ?? null;

            if (! $product) {
                continue;
            }

            $qty = (int) $row['qty'];

            for ($i = 0; $i < $qty; $i++) {
                $labels[] = $product;
            }
        }

        $perPage = (int) ($tpl['cols'] * $tpl['rows']);
        $pad = ($perPage - (count(($labels) ?? []) % $perPage)) % $perPage;

        for ($i = 0; $i < $pad; $i++) {
            $labels[] = null;
        }

        return view('store-panel::barcode_labels.print', [
            'tpl' => $tpl,
            'labels' => $labels,
            'perPage' => $perPage,

            'code_source' => $data['code_source'],
            'show_company' => $show_company,
            'show_name' => $show_name,
            'show_price' => $show_price,
            'show_code' => $show_code,
            'show_mfg_date' => $show_mfg_date,
            'show_expiry_date' => $show_expiry_date,

            'barcodeHeight' => $barcodeHeight,
            'barWidth' => $barWidth,

            'companyName' => $this->companyName(),
        ]);
    }

    private function currentStoreId(): int
    {
        $storeId = storeConfigHelper::storeId();

        abort_if(!$storeId, 403, 'No store assigned to this vendor.');

        return (int) $storeId;
    }

    private function companyName(): string
    {
        $store = storeConfigHelper::store();

        if ($store?->name) {
            return $store->name;
        }

        if (function_exists('restaurant')) {
            return restaurant('name', 'My Store');
        }

        return 'My Store';
    }
}