<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CustomerCollaborationController extends Controller
{
    /**
     * Collaboration team workspace. Only the team owner and approved members can see the
     * team tree and performance; everyone else gets access=false with an empty payload.
     */
    public function index(Request $request)
    {
        app(\App\Services\CustomerFeatureAccess::class)->assertEnabled($request, 'customer.collaboration');

        if (! Schema::hasTable('customer_collaboration_members')) {
            return response()->json(['available' => false, 'access' => false, 'team' => [], 'tree' => []]);
        }

        $user = $request->user();
        $userId = (int) $user->id;

        $owned = DB::table('customer_collaboration_members')->where('owner_user_id', $userId)->orderBy('id')->get();
        $membership = DB::table('customer_collaboration_members')
            ->where('member_user_id', $userId)->where('status', 'approved')->orderBy('id')->get();

        $hasAccess = $owned->isNotEmpty() || $membership->isNotEmpty();
        if (! $hasAccess) {
            return response()->json([
                'available' => true,
                'access' => false,
                'role' => null,
                'message' => 'Collaboration access is available to approved team members only.',
                'team' => [],
                'tree' => [],
                'summary' => ['members' => 0, 'active' => 0, 'pending' => 0, 'total_orders' => 0, 'total_sales' => 0.0, 'total_points' => 0.0],
            ], 200);
        }

        $userIds = $owned->pluck('member_user_id')->push($userId)->merge($membership->pluck('owner_user_id'))->unique()->filter()->values()->all();
        $users = Schema::hasTable('users')
            ? DB::table('users')->whereIn('id', $userIds)->get(['id', 'f_name', 'l_name', 'image'])->keyBy('id')
            : collect();

        $nameOf = static function (int $id) use ($users): string {
            $row = $users->get($id);
            $name = trim(((string) ($row->f_name ?? '')) . ' ' . ((string) ($row->l_name ?? '')));
            return $name !== '' ? $name : 'User #' . $id;
        };
        $map = static fn ($row): array => [
            'user_id' => (int) $row->member_user_id,
            'name' => $nameOf((int) $row->member_user_id),
            'image' => $users->get((int) $row->member_user_id)->image ?? null,
            'role' => $row->role,
            'status' => $row->status,
            'orders_count' => (int) $row->orders_count,
            'sales_amount' => (float) $row->sales_amount,
            'points_awarded' => (float) $row->points_awarded,
            'approved_at' => $row->approved_at,
            'joined_at' => $row->created_at,
        ];

        $team = $owned->map($map)->values()->all();
        $summary = [
            'members' => count($team),
            'active' => $owned->where('status', 'approved')->count(),
            'pending' => $owned->whereIn('status', ['invited', 'pending'])->count(),
            'total_orders' => (int) $owned->sum('orders_count'),
            'total_sales' => (float) $owned->sum('sales_amount'),
            'total_points' => (float) $owned->sum('points_awarded'),
        ];

        $tree = $owned->isNotEmpty() ? [[
            'user_id' => $userId,
            'name' => $nameOf($userId),
            'role' => 'owner',
            'status' => 'approved',
            'children' => $owned->where('status', 'approved')->map($map)->values()->all(),
        ]] : [];

        // A member sees only the owner workspace they belong to and their own row.
        $workspaces = $owned->isNotEmpty() ? [] : $membership->map(static fn ($row): array => [
            'owner_user_id' => (int) $row->owner_user_id,
            'owner_name' => $nameOf((int) $row->owner_user_id),
            'my_role' => $row->role,
            'approved_at' => $row->approved_at,
        ])->values()->all();

        return response()->json([
            'available' => true,
            'access' => true,
            'role' => $owned->isNotEmpty() ? 'owner' : 'member',
            'team' => $team,
            'tree' => $tree,
            'workspaces' => $workspaces,
            'summary' => $summary,
        ], 200);
    }
}
