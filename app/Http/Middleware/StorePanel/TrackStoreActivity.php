<?php
namespace App\Http\Middleware\StorePanel;
use App\StorePanel\Services\StoreActivityService;
use Closure; use Illuminate\Http\Request;
class TrackStoreActivity {
 public function handle(Request $request, Closure $next) {
   $started=microtime(true); $response=$next($request);
   if (!$request->isMethodSafe()) {
      $name=(string)($request->route()?->getName() ?? 'store-panel.action');
      $module=explode('.', str_replace('store-panel.','',$name))[0] ?? 'store-panel';
      StoreActivityService::log('request_mutation',$module,$name,['status'=>$response->getStatusCode(),'duration_ms'=>(int)round((microtime(true)-$started)*1000)]);
   }
   return $response;
 }
}
