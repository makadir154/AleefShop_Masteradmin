<?php

namespace App\Http\Controllers\Vendor;

use App\CentralLogics\Helpers;
use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Services\OrderRewardSettlementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class OrderRewardSettlementController extends Controller
{
    private function currentStore(): Store
    {
        $storeId = (int) Helpers::get_store_id();
        $vendorId = (int) auth('vendor')->id();
        $store = Store::query()->whereKey($storeId)->where('vendor_id', $vendorId)->first();

        abort_unless($store, 403, 'You can only access reward settlements for your own store.');

        return $store;
    }

    public function index()
    {
        $store = $this->currentStore();
        $settlements = DB::table('aleefshop_order_reward_settlements')
            ->where('store_id', $store->id)
            ->orderByRaw("CASE status WHEN 'held' THEN 0 WHEN 'review_required' THEN 1 WHEN 'pending' THEN 2 ELSE 3 END")
            ->orderByDesc('completed_at')
            ->paginate(30);

        $entryTotals = DB::table('aleefshop_order_reward_entries')
            ->whereIn('settlement_id', $settlements->pluck('id'))
            ->selectRaw('settlement_id, COUNT(*) AS entry_count, SUM(amount) AS pending_amount, SUM(points) AS pending_points')
            ->groupBy('settlement_id')
            ->get()->keyBy('settlement_id');

        $activeHolds = DB::table('aleefshop_order_reward_holds')
            ->whereIn('settlement_id', $settlements->pluck('id'))
            ->where('is_active', 1)
            ->orderByDesc('held_at')->get()->groupBy('settlement_id');

        $entries = DB::table('aleefshop_order_reward_entries')->whereIn('settlement_id', $settlements->pluck('id'))->orderBy('id')->get()->groupBy('settlement_id');

        return view('vendor-views.order-reward-settlements.index', ['store' => $store, 'settlements' => $settlements, 'entries' => $entries, 'holds' => $activeHolds]);
    }

    public function hold(Request $request, string $sourceType, int $sourceId, OrderRewardSettlementService $settlements)
    {
        $store = $this->currentStore();
        abort_unless(in_array($sourceType, ['order', 'pos_sale'], true), 404);

        $settlement = DB::table('aleefshop_order_reward_settlements')
            ->where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->where('store_id', $store->id)
            ->first();

        abort_unless($settlement, 404);

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:2000'],
            'notify_customer' => ['nullable', 'boolean'],
        ]);

        try {
            $settlements->hold(
                $sourceType,
                $sourceId,
                'vendor',
                (int) auth('vendor')->id(),
                $data['reason'],
                (bool) ($data['notify_customer'] ?? true)
            );
        } catch (RuntimeException $exception) {
            return back()->withErrors(['settlement' => $exception->getMessage()]);
        }

        return back()->with('success', 'This order commission and reward settlement is now on manual hold.');
    }

    public function releaseHold(Request $request, string $sourceType, int $sourceId, OrderRewardSettlementService $settlements)
    {
        $store = $this->currentStore();
        abort_unless(in_array($sourceType, ['order', 'pos_sale'], true), 404);
        $settlement = DB::table('aleefshop_order_reward_settlements')->where('source_type', $sourceType)->where('source_id', $sourceId)->where('store_id', $store->id)->first();
        abort_unless($settlement, 404);
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:2000']]);
        try {
            $settlements->releaseHold($sourceType, $sourceId, 'vendor', (int) auth('vendor')->id(), $data['reason']);
        } catch (RuntimeException $exception) {
            return back()->withErrors(['settlement' => $exception->getMessage()]);
        }
        return back()->with('success', 'Your own manual hold has been removed. The seven-day timer and any other active holds still apply.');
    }

    public function notifyCustomer(Request $request, string $sourceType, int $sourceId, OrderRewardSettlementService $settlements)
    {
        $store = $this->currentStore();
        abort_unless(in_array($sourceType, ['order', 'pos_sale'], true), 404);
        abort_unless(DB::table('aleefshop_order_reward_settlements')->where('source_type', $sourceType)->where('source_id', $sourceId)->where('store_id', $store->id)->exists(), 404);
        $data = $request->validate(['message' => ['required', 'string', 'min:5', 'max:1000']]);
        try {
            $settlements->notifyCustomer($sourceType, $sourceId, 'vendor', (int) auth('vendor')->id(), $data['message']);
        } catch (RuntimeException $exception) {
            return back()->withErrors(['settlement' => $exception->getMessage()]);
        }
        return back()->with('success', 'Customer notification has been queued.');
    }
}
