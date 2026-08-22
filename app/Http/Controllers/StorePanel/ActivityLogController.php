<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\StoreActivityLog;
use App\StorePanel\Helpers\storeConfigHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ActivityLogController extends Controller
{
    public function index()
    {
        return view('store-panel::activity_logs.index');
    }

    public function fetch(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        $method = strtoupper(trim((string) $request->get('method', '')));
        $actorType = trim((string) $request->get('actor_type', ''));
        $eventType = trim((string) $request->get('event_type', ''));
        $from = trim((string) $request->get('from_date', ''));
        $to = trim((string) $request->get('to_date', ''));
        $perPage = min(100, max(10, (int) $request->get('per_page', 25)));

        $modern = Schema::hasColumn('store_activity_logs', 'actor_name')
            && Schema::hasColumn('store_activity_logs', 'event_type')
            && Schema::hasColumn('store_activity_logs', 'request_data');

        if ($modern) {
            $query = StoreActivityLog::query()
                ->when($q !== '', function ($query) use ($q) {
                    $query->where(function ($where) use ($q) {
                        $where->where('actor_name', 'like', "%{$q}%")
                            ->orWhere('route_name', 'like', "%{$q}%")
                            ->orWhere('description', 'like', "%{$q}%")
                            ->orWhere('url', 'like', "%{$q}%")
                            ->orWhere('ip_address', 'like', "%{$q}%");
                    });
                })
                ->when($method !== '', fn ($query) => $query->where('method', $method))
                ->when($actorType !== '', fn ($query) => $query->where('actor_type', $actorType))
                ->when($eventType !== '', fn ($query) => $query->where('event_type', $eventType))
                ->when($from !== '', fn ($query) => $query->whereDate('created_at', '>=', $from))
                ->when($to !== '', fn ($query) => $query->whereDate('created_at', '<=', $to));
        } else {
            // Compatibility with the older AlefMart store_activity_logs table.
            $createdExpr = Schema::hasColumn('store_activity_logs', 'occurred_at')
                ? 'COALESCE(created_at, occurred_at)'
                : 'created_at';
            $metaExpr = Schema::hasColumn('store_activity_logs', 'meta') ? 'meta' : 'NULL';
            $actionExpr = Schema::hasColumn('store_activity_logs', 'action') ? 'action' : "'request'";
            $query = DB::table('store_activity_logs')
                ->where('store_id', (int) storeConfigHelper::storeId())
                ->selectRaw("id, store_id, actor_type, actor_id, NULL AS actor_name, method, route_name, NULL AS controller_action, {$actionExpr} AS event_type, description, NULL AS url, ip_address, user_agent, NULL AS response_status, 0 AS duration_ms, {$metaExpr} AS request_data, {$createdExpr} AS created_at")
                ->when($q !== '', function ($query) use ($q) {
                    $query->where(function ($where) use ($q) {
                        $where->where('route_name', 'like', "%{$q}%")
                            ->orWhere('description', 'like', "%{$q}%")
                            ->orWhere('ip_address', 'like', "%{$q}%");
                    });
                })
                ->when($method !== '', fn ($query) => $query->where('method', $method))
                ->when($actorType !== '', fn ($query) => $query->where('actor_type', $actorType))
                ->when($eventType !== '' && Schema::hasColumn('store_activity_logs', 'action'), fn ($query) => $query->where('action', $eventType))
                ->when($from !== '', fn ($query) => $query->whereDate(DB::raw($createdExpr), '>=', $from))
                ->when($to !== '', fn ($query) => $query->whereDate(DB::raw($createdExpr), '<=', $to));
        }

        $items = $query->latest('id')->paginate($perPage)->appends($request->query());

        return response()->json([
            'ok' => true,
            'rows_html' => view('store-panel::activity_logs.partials.rows', compact('items'))->render(),
            'pagination_html' => view('store-panel::activity_logs.partials.pagination', compact('items'))->render(),
            'total' => $items->total(),
        ]);
    }
}
