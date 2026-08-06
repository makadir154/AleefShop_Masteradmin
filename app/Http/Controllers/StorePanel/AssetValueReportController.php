<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\KitchenProduction;
use App\Models\StorePanel\Purchase;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class AssetValueReportController extends Controller
{
    private function filters(Request $request): array
    {
        $from = $request->get('from_date');
        $to   = $request->get('to_date');

        $fromDate = $from ? Carbon::parse($from)->startOfDay() : now()->startOfMonth()->startOfDay();
        $toDate   = $to ? Carbon::parse($to)->endOfDay() : now()->endOfDay();

        // Optional: opening asset value at start of period (manual)
        $opening = $request->get('opening_balance');
        $openingBalance = is_numeric($opening) ? (float)$opening : 0.0;

        return [$fromDate, $toDate, $openingBalance];
    }

    private function build(Request $request): array
    {
        [$fromDate, $toDate, $openingBalance] = $this->filters($request);

        // Purchases = Debit (increase asset)
        $purchases = Purchase::query()
            ->whereBetween('purchase_date', [$fromDate->toDateString(), $toDate->toDateString()])
            ->get(['id','po_number','purchase_date','supplier_id','total','status','notes'])
            ->map(function ($p) {
                return (object)[
                    'date' => $p->purchase_date,
                    'ref'  => $p->po_number,
                    'type' => 'purchase',
                    'description' => 'Purchase (' . $p->status . ')' . (!empty($p->notes) ? ' — ' . $p->notes : ''),
                    'debit'  => (float)$p->total,
                    'credit' => 0.0,
                ];
            });

        // Productions = Credit (decrease asset)
        $productions = KitchenProduction::query()
            ->whereBetween('production_date', [$fromDate->toDateString(), $toDate->toDateString()])
            ->get(['id','production_date','amount','status','notes'])
            ->map(function ($k) {
                $ref = 'PROD-' . str_pad((string)$k->id, 6, '0', STR_PAD_LEFT);
                $desc = 'Production (' . $k->status . ')';
                if (!empty($k->notes)) $desc .= ' — ' . $k->notes;

                return (object)[
                    'date' => $k->production_date,
                    'ref'  => $ref,
                    'type' => 'production',
                    'description' => $desc,
                    'debit'  => 0.0,
                    'credit' => (float)$k->amount,
                ];
            });

        // Opening row first
        $rows = collect();
        $rows->push((object)[
            'date' => $fromDate->toDateString(),
            'ref'  => 'OPENING',
            'type' => 'opening',
            'description' => 'Opening Asset Value',
            'debit'  => (float)$openingBalance,
            'credit' => 0.0,
        ]);

        // Merge and sort
        $rows = $rows
            ->merge($purchases)
            ->merge($productions)
            ->sortBy(function ($r) {
                $pri = match ($r->type) {
                    'opening' => 0,
                    'purchase' => 1,
                    'production' => 2,
                    default => 9,
                };
                return $r->date . '-' . $pri . '-' . $r->ref;
            })
            ->values();

        // Totals + running asset value
        $running = 0.0;
        $totalDebit = 0.0;
        $totalCredit = 0.0;

        $rows = $rows->map(function ($r) use (&$running, &$totalDebit, &$totalCredit) {
            $d = (float)($r->debit ?? 0);
            $c = (float)($r->credit ?? 0);

            $totalDebit += $d;
            $totalCredit += $c;

            // Asset Value: debit increases, credit decreases
            $running = $running + $d - $c;
            $r->balance = $running;

            return $r;
        });

        $currentAssetValue = $running;

        return compact(
            'fromDate','toDate','openingBalance',
            'rows','totalDebit','totalCredit','currentAssetValue'
        );
    }

    public function index(Request $request)
    {
        $data = $this->build($request);
        return view('store-panel::reports.asset_value.index', $data);
    }

    public function print(Request $request)
    {
        $data = $this->build($request);
        $data['isPrint'] = true;
        return view('store-panel::reports.asset_value.print', $data);
    }
}
