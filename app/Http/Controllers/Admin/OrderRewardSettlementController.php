<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\OrderRewardSettlementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use RuntimeException;

class OrderRewardSettlementController extends Controller
{
    private function authorizeMasterAdmin(): void
    {
        abort_unless(auth('admin')->check() && (int) auth('admin')->user()->role_id === 1, 403, 'Only Global Super Admin can manage reward holds.');
    }

    public function index()
    {
        $this->authorizeMasterAdmin();

        $settlements = DB::table('aleefshop_order_reward_settlements as s')
            ->leftJoin('stores as st', 'st.id', '=', 's.store_id')
            ->select([
                's.*',
                'st.name as store_name',
            ])
            ->orderByRaw("CASE s.status WHEN 'held' THEN 0 WHEN 'review_required' THEN 1 WHEN 'pending' THEN 2 ELSE 3 END")
            ->orderBy('s.eligible_at')
            ->paginate(50);

        $entryTotals = DB::table('aleefshop_order_reward_entries')
            ->whereIn('settlement_id', $settlements->pluck('id'))
            ->selectRaw('settlement_id, COUNT(*) AS entry_count, SUM(amount) AS pending_amount, SUM(points) AS pending_points')
            ->groupBy('settlement_id')
            ->get()->keyBy('settlement_id');

        $activeHolds = DB::table('aleefshop_order_reward_holds')
            ->whereIn('settlement_id', $settlements->pluck('id'))
            ->where('is_active', 1)
            ->orderByDesc('held_at')->get()->groupBy('settlement_id');

        return view('admin-views.order-reward-settlements.index', compact('settlements', 'entryTotals', 'activeHolds'));
    }

    public function hold(Request $request, string $sourceType, int $sourceId, OrderRewardSettlementService $settlements)
    {
        $this->authorizeMasterAdmin();
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:2000'],
            'notify_customer' => ['nullable', 'boolean'],
        ]);
        $this->assertSource($sourceType);
        try {
            $settlements->hold($sourceType, $sourceId, 'admin', (int) auth('admin')->id(), $data['reason'], (bool) ($data['notify_customer'] ?? true));
        } catch (RuntimeException $e) {
            return back()->withErrors(['settlement' => $e->getMessage()]);
        }

        return back()->with('success', 'Order rewards and commissions are now on manual hold.');
    }

    public function releaseHold(Request $request, string $sourceType, int $sourceId, OrderRewardSettlementService $settlements)
    {
        $this->authorizeMasterAdmin();
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:2000'],
        ]);
        $this->assertSource($sourceType);
        try {
            $settlements->releaseHold($sourceType, $sourceId, 'admin', (int) auth('admin')->id(), $data['reason']);
        } catch (RuntimeException $e) {
            return back()->withErrors(['settlement' => $e->getMessage()]);
        }

        return back()->with('success', 'Eligible manual holds have been removed. Seven-day and order checks still apply.');
    }

    private function assertSource(string $sourceType): void
    {
        abort_unless(in_array($sourceType, ['order', 'pos_sale'], true), 404);
    }

    public function notifyCustomer(Request $request, string $sourceType, int $sourceId, OrderRewardSettlementService $settlements)
    {
        $this->authorizeMasterAdmin();
        $this->assertSource($sourceType);
        $data = $request->validate(['message' => ['required', 'string', 'min:5', 'max:1000']]);
        try {
            $settlements->notifyCustomer($sourceType, $sourceId, 'admin', (int) auth('admin')->id(), $data['message']);
        } catch (RuntimeException $exception) {
            return back()->withErrors(['settlement' => $exception->getMessage()]);
        }
        return back()->with('success', 'Customer notification has been queued.');
    }

}
