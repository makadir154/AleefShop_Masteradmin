<?php

namespace App\StorePanel\Services;

use App\StorePanel\Helpers\storeConfigHelper;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;

class StoreDocumentNumberService
{
    private const SEQUENCE_TABLE = 'store_invoice_sequences';

    /**
     * Generate a store-aware and globally unique business document number.
     *
     * Format: {CHANNEL}-S{STORE_ID}-{YEAR}-{SERIAL}
     * Example: PO-S0013-2026-000001
     */
    public static function next(
        string $channel,
        string $targetTable,
        string $targetColumn,
        ?int $storeId = null,
        ?Carbon $date = null,
        int $serialWidth = 6
    ): string {
        $storeId = (int) ($storeId ?: storeConfigHelper::storeId());

        if ($storeId <= 0) {
            throw new RuntimeException('A valid store is required before generating a document number.');
        }

        if (! Schema::hasTable($targetTable) || ! Schema::hasColumn($targetTable, $targetColumn)) {
            throw new RuntimeException("Document target {$targetTable}.{$targetColumn} is not available.");
        }

        $channel = self::normalizeChannel($channel);
        $date ??= now();
        $year = (int) $date->format('Y');
        $serialWidth = max(4, min(12, $serialWidth));

        if (! Schema::hasTable(self::SEQUENCE_TABLE)) {
            return self::fallback($channel, $storeId, $date, $targetTable, $targetColumn);
        }

        return DB::transaction(function () use (
            $channel,
            $storeId,
            $year,
            $serialWidth,
            $targetTable,
            $targetColumn
        ): string {
            $now = now();

            DB::table(self::SEQUENCE_TABLE)->insertOrIgnore([
                'store_id' => $storeId,
                'channel' => $channel,
                'year' => $year,
                'last_number' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $row = DB::table(self::SEQUENCE_TABLE)
                ->where('store_id', $storeId)
                ->where('channel', $channel)
                ->where('year', $year)
                ->lockForUpdate()
                ->first();

            if (! $row) {
                throw new RuntimeException('Unable to initialize the store document sequence.');
            }

            $next = (int) $row->last_number;

            for ($attempt = 0; $attempt < 1000; $attempt++) {
                $next++;
                $candidate = self::format($channel, $storeId, $year, $next, $serialWidth);

                if (! DB::table($targetTable)->where($targetColumn, $candidate)->exists()) {
                    DB::table(self::SEQUENCE_TABLE)
                        ->where('id', $row->id)
                        ->update([
                            'last_number' => $next,
                            'updated_at' => now(),
                        ]);

                    return $candidate;
                }
            }

            throw new RuntimeException('Unable to generate a unique store document number.');
        }, 5);
    }

    private static function format(
        string $channel,
        int $storeId,
        int $year,
        int $serial,
        int $serialWidth
    ): string {
        return sprintf(
            '%s-S%04d-%04d-%0' . $serialWidth . 'd',
            $channel,
            $storeId,
            $year,
            $serial
        );
    }

    private static function fallback(
        string $channel,
        int $storeId,
        Carbon $date,
        string $targetTable,
        string $targetColumn
    ): string {
        for ($attempt = 0; $attempt < 20; $attempt++) {
            // Compact enough for the shortest StorePanel document columns.
            $candidate = sprintf(
                '%s-S%s-%s-%s',
                $channel,
                strtoupper(base_convert((string) $storeId, 10, 36)),
                $date->format('ymdHisv'),
                strtoupper(Str::random(2))
            );

            if (! DB::table($targetTable)->where($targetColumn, $candidate)->exists()) {
                return $candidate;
            }
        }

        throw new RuntimeException('Unable to generate a fallback store document number.');
    }

    private static function normalizeChannel(string $channel): string
    {
        $channel = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $channel) ?: 'DOC');

        return substr($channel, 0, 12);
    }
}
