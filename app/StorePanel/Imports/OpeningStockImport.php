<?php

namespace App\StorePanel\Imports;

use App\Models\StorePanel\Product;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class OpeningStockImport implements ToCollection, WithHeadingRow
{
    public array $items = [];
    public array $errors = [];

    /**
     * Required headings:
     * qty (required)
     * product_code OR sku OR barcode (at least one)
     */
    public function collection(Collection $rows)
    {
        $tmp = [];

        foreach ($rows as $i => $row) {
            $rowNo = $i + 2; // heading row is 1

            $qty = (float)($row['qty'] ?? 0);
            if ($qty <= 0) {
                $this->errors[] = "Row {$rowNo}: qty must be > 0";
                continue;
            }

            $code = trim((string)($row['product_code'] ?? ''));
            $sku  = trim((string)($row['sku'] ?? ''));
            $bar  = trim((string)($row['barcode'] ?? ''));

            if ($code === '' && $sku === '' && $bar === '') {
                $this->errors[] = "Row {$rowNo}: need product_code OR sku OR barcode";
                continue;
            }

            $product = Product::query()
                ->where(function ($q) use ($code, $sku, $bar) {
                    if ($code !== '') $q->orWhere('product_code', $code);
                    if ($sku !== '')  $q->orWhere('sku', $sku);
                    if ($bar !== '')  $q->orWhere('barcode', $bar);
                })
                ->first(['id','name','sku','barcode','product_code','stock']);

            if (!$product) {
                $this->errors[] = "Row {$rowNo}: product not found ({$code} {$sku} {$bar})";
                continue;
            }

            // aggregate duplicates by product_id
            $pid = (int)$product->id;
            if (!isset($tmp[$pid])) {
                $tmp[$pid] = [
                    'product_id'     => $pid,
                    'name'           => $product->name,
                    'sku'            => $product->sku,
                    'barcode'        => $product->barcode,
                    'product_code'   => $product->product_code,
                    'current_stock'  => (int)$product->stock,
                    'qty'            => 0,
                ];
            }

            $tmp[$pid]['qty'] += $qty;
        }

        $this->items = array_values($tmp);
    }
}
