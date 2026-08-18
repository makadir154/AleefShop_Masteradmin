<?php
namespace App\Http\Controllers\StorePanel;
use App\Models\StorePanel\StoreActivityLog; use Illuminate\Http\Request;
class ActivityLogController extends Controller {
 public function index(Request $request){
   $q=trim((string)$request->get('q','')); $module=$request->get('module'); $action=$request->get('action');
   $logs=StoreActivityLog::query()->where('store_id',$this->currentStoreId())
      ->when($q,fn($x)=>$x->where(fn($w)=>$w->where('description','like',"%{$q}%")->orWhere('reference_no','like',"%{$q}%")->orWhere('route_name','like',"%{$q}%")))
      ->when($module,fn($x)=>$x->where('module',$module))->when($action,fn($x)=>$x->where('action',$action))->latest('occurred_at')->paginate(30)->withQueryString();
   $modules=StoreActivityLog::where('store_id',$this->currentStoreId())->whereNotNull('module')->distinct()->orderBy('module')->pluck('module');
   return view('store-panel::activity.index',compact('logs','modules','q','module','action'));
 }
}
