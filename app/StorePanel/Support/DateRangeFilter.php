<?php

namespace App\StorePanel\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DateRangeFilter
{
    public static function from(Request $request): array
    {
        $hasExplicitMode = $request->filled('date_range');
        $hasLegacyRange = $request->filled('from_date') || $request->filled('to_date');
        $mode = (string) ($hasExplicitMode ? $request->get('date_range') : ($hasLegacyRange ? 'custom' : 'this_month'));
        if (!array_key_exists($mode, self::modes())) {
            $mode = 'this_month';
        }
        $today = now();
        [$from, $to] = match ($mode) {
            'today' => [$today->copy()->startOfDay(), $today->copy()->endOfDay()],
            'last_month' => [$today->copy()->subMonthNoOverflow()->startOfMonth(), $today->copy()->subMonthNoOverflow()->endOfMonth()],
            'this_year' => [$today->copy()->startOfYear(), $today->copy()->endOfYear()],
            'custom' => [
                Carbon::parse($request->get('from_date', $today->copy()->startOfMonth()->toDateString()))->startOfDay(),
                Carbon::parse($request->get('to_date', $today->toDateString()))->endOfDay(),
            ],
            default => [$today->copy()->startOfMonth(), $today->copy()->endOfMonth()],
        };
        if ($from->gt($to)) [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        return [
            'mode' => $mode,
            'from' => $from,
            'to' => $to,
            'from_date' => $from->toDateString(),
            'to_date' => $to->toDateString(),
            'label' => $from->isSameDay($to) ? $from->format('d M Y') : $from->format('d M Y').' - '.$to->format('d M Y'),
        ];
    }

    public static function modes(): array
    {
        return ['today' => 'Today', 'this_month' => 'This Month', 'last_month' => 'Last Month', 'this_year' => 'This Year', 'custom' => 'Custom Range'];
    }
}
