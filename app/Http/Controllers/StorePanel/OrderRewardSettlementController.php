<?php

namespace App\Http\Controllers\StorePanel;

use App\Http\Controllers\Controller;
use App\Services\OrderRewardSettlementService;
use App\StorePanel\Helpers\storeConfigHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class OrderRewardSettlementController extends Controller
{
    public function index()
    {
        $storeId = (int) storeConfigHelper::storeId();
        abort_if($storeId <= 0, 403, 'No active Store context.');

        $settlements = DB::table('aleefshop_order_reward_settlements as s')
            ->where('s.store_id', $storeId)
            ->orderByRaw("CASE s.status WHEN 'held' THEN 0 WHEN 'review_required' THEN 1 WHEN 'pending' THEN 2 ELSE 3 END")
            ->orderBy('s.eligible_at')
            ->paginate(40);

        $entries = DB::table('aleefshop_order_reward_entries')
            ->whereIn('settlement_id', $settlements->pluck('id'))
            ->orderBy('id')->get()->groupBy('settlement_id');

        $holds = DB::table('aleefshop_order_reward_holds')
            ->whereIn('settlement_id', $settlements->pluck('id'))
            ->where('is_active', 1)->orderByDesc('held_at')->get()->groupBy('settlement_id');

        return view('vendor-views.order-reward-settlements.index', compact('settlements', 'entries', 'holds'));
    }

    public function hold(Request $request, string $sourceType, int $sourceId, OrderRewardSettlementService $settlements)
    {
        $storeId = (int) storeConfigHelper::storeId();
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:2000']]);
        $this->assertOwnSettlement($storeId, $sourceType, $sourceId);

        try {
            $settlements->hold($sourceType, $sourceId, 'vendor', (int) storeConfigHelper::actorId(), $data['reason']);
        } catch (RuntimeException $e) {
            return back()->withErrors(['settlement' => $e->getMessage()]);
        }

        return back()->with('success', 'This order settlement is on hold. Customer notification has been queued.');
    }

    public function releaseHold(Request $request, string $sourceType, int $sourceId, OrderRewardSettlementService $settlements)
    {
        $storeId = (int) storeConfigHelper::storeId();
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:2000']]);
        $this->assertOwnSettlement($storeId, $sourceType, $sourceId);

        try {
            $settlements->releaseHold($sourceType, $sourceId, 'vendor', (int) storeConfigHelper::actorId(), $data['reason']);
        } catch (RuntimeException $e) {
            return back()->withErrors(['settlement' => $e->getMessage()]);
        }

        return back()->with('success', 'Your manual hold has been removed. Master Admin or another active hold may still keep settlement blocked.');
    }

    private function assertOwnSettlement(int $storeId, string $sourceType, int $sourceId): void
    {
        abort_unless($storeId > 0 && in_array($sourceType, ['order', 'pos_sale'], true), 404);
        $exists = DB::table('aleefshop_order_reward_settlements')
            ->where('store_id', $storeId)
            ->where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->exists();
        abort_unless($exists, 404, 'Settlement not found for this Store.');
    }
}
