<?php

namespace App\StorePanel\Services;

use Illuminate\Support\Carbon;

class SaleInvoiceService
{
    public static function next(string $channel = 'POS', ?int $storeId = null, ?Carbon $date = null): string
    {
        return StoreDocumentNumberService::next(
            channel: $channel,
            targetTable: 'sales',
            targetColumn: 'invoice_no',
            storeId: $storeId,
            date: $date
        );
    }

    public static function nextReturn(?int $storeId = null, ?Carbon $date = null): string
    {
        return StoreDocumentNumberService::next(
            channel: 'SR',
            targetTable: 'sale_returns',
            targetColumn: 'return_no',
            storeId: $storeId,
            date: $date
        );
    }
}
