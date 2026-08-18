<?php
namespace App\StorePanel\Services;
use App\Models\StorePanel\StoreActivityLog;
use App\StorePanel\Helpers\storeConfigHelper;
use Illuminate\Support\Facades\Schema;
class StoreActivityService {
    public static function log(string $action, ?string $module=null, ?string $description=null, array $meta=[], ?int $referenceId=null, ?string $referenceNo=null): void {
        try {
            if (!Schema::hasTable('store_activity_logs')) return;
            StoreActivityLog::create([
                'store_id'=>self::resolveStoreId(), 'vendor_id'=>storeConfigHelper::vendorId(),
                'actor_type'=>storeConfigHelper::authType(), 'actor_id'=>storeConfigHelper::actorId(), 'action'=>$action,
                'module'=>$module, 'description'=>$description, 'route_name'=>request()?->route()?->getName(),
                'method'=>request()?->method(), 'ip_address'=>request()?->ip(), 'user_agent'=>substr((string)request()?->userAgent(),0,500),
                'reference_id'=>$referenceId, 'reference_no'=>$referenceNo, 'meta'=>$meta ?: null, 'occurred_at'=>now(),
            ]);
        } catch (\Throwable $e) { report($e); }
    }

    private static function resolveStoreId(): ?int
    {
        $id = storeConfigHelper::storeIdFromSessionOrActor();
        if ($id) return (int) $id;
        try {
            $vendor = storeConfigHelper::vendor();
            if ($vendor) {
                $first = $vendor->stores()->orderBy('id')->value('id');
                return $first ? (int) $first : null;
            }
        } catch (\Throwable $e) {}
        return null;
    }
}
