<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CustomerRewardController extends Controller
{
    private const CATEGORIES = ['loyalty', 'action', 'shopping', 'referral', 'promo', 'prize'];

    /**
     * Read-only reward ledger view scoped to the authenticated beneficiary.
     * No caller-supplied customer ID is accepted. Entries are grouped into the
     * reward categories shown in My Account (loyalty, action, shopping, referral, promo, prize).
     */
    public function index(Request $request)
    {
        app(\App\Services\CustomerFeatureAccess::class)->assertEnabled($request, 'customer.rewards');

        abort_unless(Schema::hasTable('am_reward_ledger_entries'), 503, 'Reward ledger storage is not installed.');

        $userId = (int) $request->user()->id;
        $category = strtolower((string) $request->input('category', 'all'));
        if ($category !== 'all' && ! in_array($category, self::CATEGORIES, true)) {
            $category = 'all';
        }

        $base = DB::table('am_reward_ledger_entries')
            ->where('beneficiary_type', 'customer')
            ->where('beneficiary_id', $userId);

        $summary = (clone $base)->selectRaw(
            "asset_code, asset_type, currency_code, status, SUM(amount) as amount_total, SUM(points) as points_total, COUNT(*) as entries"
        )->groupBy('asset_code', 'asset_type', 'currency_code', 'status')->get();

        $breakdownRows = (clone $base)->selectRaw(
            "reward_key, asset_type, currency_code, status, SUM(amount) as amount_total, SUM(points) as points_total, COUNT(*) as entries"
        )->groupBy('reward_key', 'asset_type', 'currency_code', 'status')->get();

        $categories = [];
        foreach (self::CATEGORIES as $key) {
            $categories[$key] = ['key' => $key, 'entries' => 0, 'points_total' => 0.0, 'amount_total' => 0.0, 'statuses' => []];
        }
        foreach ($breakdownRows as $row) {
            $bucket = self::categorize((string) ($row->reward_key ?? ''), (string) ($row->asset_type ?? ''));
            $categories[$bucket]['entries'] += (int) $row->entries;
            $categories[$bucket]['points_total'] += (float) $row->points_total;
            $categories[$bucket]['amount_total'] += (float) $row->amount_total;
            if (! isset($categories[$bucket]['statuses'][$row->status])) {
                $categories[$bucket]['statuses'][$row->status] = ['count' => 0, 'points' => 0.0, 'amount' => 0.0];
            }
            $categories[$bucket]['statuses'][$row->status]['count'] += (int) $row->entries;
            $categories[$bucket]['statuses'][$row->status]['points'] += (float) $row->points_total;
            $categories[$bucket]['statuses'][$row->status]['amount'] += (float) $row->amount_total;
        }

        $entriesQuery = (clone $base)->select([
            'id', 'reward_key', 'asset_type', 'asset_code', 'amount', 'points',
            'currency_code', 'status', 'source_completed_at', 'fully_paid_at',
            'eligible_at', 'released_at', 'reversed_at', 'created_at',
        ]);
        if ($category !== 'all') {
            self::applyCategoryFilter($entriesQuery, $category);
        }

        $entries = $entriesQuery->orderByDesc('id')
            ->paginate(min(max((int) $request->input('per_page', 20), 1), 50));

        $items = collect($entries->items())->map(static function ($row): array {
            $row = (array) $row;
            $row['category'] = self::categorize((string) ($row['reward_key'] ?? ''), (string) ($row['asset_type'] ?? ''));
            return $row;
        })->all();
        $entries->setCollection(collect($items));

        return response()->json([
            'summary' => $summary,
            'categories' => array_values($categories),
            'category' => $category,
            'entries' => $entries,
        ]);
    }

    private static function categorize(string $rewardKey, string $assetType): string
    {
        $key = strtolower($rewardKey);
        if (str_contains($key, 'referral') || str_contains($key, 'invite')) {
            return 'referral';
        }
        if (str_contains($key, 'prize') || str_contains($key, 'contest') || str_contains($key, 'spin')
            || str_contains($key, 'lottery') || str_contains($key, 'jackpot') || str_contains($key, 'win')) {
            return 'prize';
        }
        if (str_contains($key, 'promo') || str_contains($key, 'campaign') || str_contains($key, 'coupon')
            || str_contains($key, 'voucher') || str_contains($key, 'festival') || str_contains($key, 'offer')) {
            return 'promo';
        }
        if (str_contains($key, 'shopping') || str_contains($key, 'purchase') || str_contains($key, 'order')
            || str_contains($key, 'product') || str_contains($key, 'store')) {
            return 'shopping';
        }
        if (str_contains($key, 'loyalty')) {
            return 'loyalty';
        }
        if (in_array(strtolower($assetType), ['points', 'loyalty_point', 'loyalty_points'], true)) {
            return 'loyalty';
        }
        return 'action';
    }

    private static function applyCategoryFilter($query, string $category): void
    {
        $patterns = match ($category) {
            'referral' => ['%referral%', '%invite%'],
            'prize' => ['%prize%', '%contest%', '%spin%', '%lottery%', '%jackpot%', '%win%'],
            'promo' => ['%promo%', '%campaign%', '%coupon%', '%voucher%', '%festival%', '%offer%'],
            'shopping' => ['%shopping%', '%purchase%', '%order%', '%product%', '%store%'],
            'loyalty' => [],
            default => ['%action%', '%task%', '%review%', '%signup%', '%sign_up%', '%profile%', '%milestone%', '%complete%'],
        };
        $query->where(function ($inner) use ($patterns, $category): void {
            foreach ($patterns as $pattern) {
                $inner->orWhere('reward_key', 'like', $pattern);
            }
            if ($category === 'loyalty') {
                $inner->orWhere('reward_key', 'like', '%loyalty%')
                    ->orWhereIn('asset_type', ['points', 'loyalty_point', 'loyalty_points']);
            }
        });
    }
}
