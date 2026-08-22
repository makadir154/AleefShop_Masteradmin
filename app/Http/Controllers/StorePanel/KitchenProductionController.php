<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\KitchenProduction;
use App\Models\StorePanel\Product;
use App\Models\StorePanel\RestaurantMenu;
use App\Models\StorePanel\RestaurantMenuVariation;
use App\Models\StorePanel\Warehouse;
use App\StorePanel\Helpers\storeConfigHelper;
use App\StorePanel\Services\InventoryService;
use App\StorePanel\Services\Restaurant\RestaurantMenuService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class KitchenProductionController extends Controller
{
    private function context(): array
    {
        abort_unless(strtolower((string)storeConfigHelper::moduleType())==='restaurant',403);
        return [(int)storeConfigHelper::storeId(),(int)storeConfigHelper::moduleId()];
    }

    public function index()
    {
        [$storeId,$moduleId]=$this->context();
        $menus=RestaurantMenu::query()->with(['variations'=>fn($q)=>$q->where('status',1)->orderByDesc('is_default')->orderBy('sort_order')])->where('module_id',$moduleId)->whereNull('direct_product_id')->where('status',1)->orderBy('name')->get();
        $menus->each(function($menu){$menu->variation_json=json_encode($menu->variations->map(fn($v)=>['id'=>(int)$v->id,'name'=>(string)$v->name])->values()->all(),JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);});
        $warehouses=Warehouse::query()->where('is_active',1)->orderByDesc('is_default')->orderBy('name')->get(['id','name']);
        return view('store-panel::kitchen_production.index',compact('menus','warehouses'));
    }

    public function fetch(Request $request)
    {
        $this->context();$q=trim((string)$request->get('q',''));
        $items=KitchenProduction::query()->with(['menu','variation','warehouse'])->when($q,fn($x)=>$x->where(fn($w)=>$w->where('notes','like',"%{$q}%")->orWhere('production_date','like',"%{$q}%")))->orderByDesc('id')->paginate(15);
        return response()->json(['ok'=>true,'rows_html'=>view('store-panel::kitchen_production.partials.rows',compact('items'))->render(),'pagination_html'=>view('store-panel::kitchen_production.partials.pagination',compact('items'))->render(),'total'=>$items->total(),'summary'=>['total_amount'=>(float)KitchenProduction::query()->sum('total_cost')]]);
    }

    public function store(Request $request)
    {
        [$storeId,$moduleId]=$this->context();$v=$this->validateData($request,$storeId,$moduleId);
        return DB::transaction(function() use($v,$storeId,$moduleId){
            $production=KitchenProduction::create(['store_id'=>$storeId,'module_id'=>$moduleId,'restaurant_menu_id'=>$v['restaurant_menu_id'],'restaurant_menu_variation_id'=>$v['restaurant_menu_variation_id']??null,'warehouse_id'=>$v['warehouse_id'],'production_date'=>$v['production_date'],'quantity'=>$v['quantity'],'amount'=>0,'total_cost'=>0,'status'=>$v['status'],'created_by'=>storeConfigHelper::actorId(),'notes'=>$v['notes']??null]);
            if($v['status']==='completed')$this->post($production);
            return response()->json(['ok'=>true,'message'=>'Production saved successfully.']);
        });
    }

    public function update(Request $request, KitchenProduction $kitchenProduction)
    {
        $this->context();
        if($kitchenProduction->posted_at) throw ValidationException::withMessages(['production'=>'Completed production is locked because ingredient stock is already consumed.']);
        $v=$this->validateData($request,(int)storeConfigHelper::storeId(),(int)storeConfigHelper::moduleId());
        return DB::transaction(function() use($v,$kitchenProduction){$kitchenProduction->update(['restaurant_menu_id'=>$v['restaurant_menu_id'],'restaurant_menu_variation_id'=>$v['restaurant_menu_variation_id']??null,'warehouse_id'=>$v['warehouse_id'],'production_date'=>$v['production_date'],'quantity'=>$v['quantity'],'status'=>$v['status'],'notes'=>$v['notes']??null]);if($v['status']==='completed')$this->post($kitchenProduction);return response()->json(['ok'=>true,'message'=>'Production updated.']);});
    }

    public function destroy(KitchenProduction $kitchenProduction)
    {
        $this->context(); if($kitchenProduction->posted_at)return response()->json(['ok'=>false,'message'=>'Completed production cannot be deleted because ingredient stock was already consumed.'],422);$kitchenProduction->items()->delete();$kitchenProduction->delete();return response()->json(['ok'=>true,'message'=>'Production deleted.']);
    }

    private function validateData(Request $r,int $storeId,int $moduleId): array
    {
        $data=$r->validate(['production_date'=>['required','date'],'restaurant_menu_id'=>['required',Rule::exists('restaurant_menus','id')->where(fn($q)=>$q->where('store_id',$storeId)->where('module_id',$moduleId)->whereNull('direct_product_id'))],'restaurant_menu_variation_id'=>['nullable','integer'],'warehouse_id'=>['required',Rule::exists('warehouses','id')->where(fn($q)=>$q->where('store_id',$storeId))],'quantity'=>['required','numeric','gt:0'],'status'=>['required',Rule::in(['in_progress','completed'])],'notes'=>['nullable','string','max:255']]);
        if(!empty($data['restaurant_menu_variation_id']) && !RestaurantMenuVariation::query()->whereKey((int)$data['restaurant_menu_variation_id'])->where('restaurant_menu_id',(int)$data['restaurant_menu_id'])->where('status',1)->exists()){
            throw ValidationException::withMessages(['restaurant_menu_variation_id'=>'The selected variation does not belong to this menu.']);
        }
        return $data;
    }

    private function post(KitchenProduction $production): void
    {
        $production=KitchenProduction::query()->whereKey($production->id)->lockForUpdate()->firstOrFail(); if($production->posted_at)return;
        $menu=RestaurantMenu::query()->with('directProduct')->findOrFail($production->restaurant_menu_id); if($menu->direct_product_id)throw ValidationException::withMessages(['restaurant_menu_id'=>'Direct product menus do not use production.']);
        $variationId=$production->restaurant_menu_variation_id?:(int)$menu->variations()->where('is_default',1)->value('id');
        $recipe=RestaurantMenuService::recipeRows($menu,$variationId); if($recipe->isEmpty())throw ValidationException::withMessages(['restaurant_menu_id'=>'This menu/variation has no recipe. Add ingredients before production.']);
        $production->items()->delete();$total=0;
        foreach($recipe as $row){$p=Product::query()->findOrFail($row->product_id);$qty=(float)$row->quantity*(float)$production->quantity;$cost=(float)($p->buy_price?:$p->cost_price?:0);InventoryService::move(['store_id'=>$production->store_id,'warehouse_id'=>$production->warehouse_id,'product_id'=>$p->id,'product_unit_id'=>$p->unit_id,'movement_type'=>'production','qty'=>$qty,'cost'=>$cost,'date'=>$production->production_date->toDateString(),'source'=>'kitchen_production','source_id'=>$production->id,'reference_type'=>KitchenProduction::class,'reference_id'=>$production->id,'user_id'=>storeConfigHelper::actorId(),'note'=>'Ingredient used for '.$menu->name]);$line=$qty*$cost;$total+=$line;$production->items()->create(['product_id'=>$p->id,'unit_id'=>$p->unit_id,'quantity'=>$qty,'unit_cost'=>$cost,'line_cost'=>$line]);}
        $production->update(['total_cost'=>round($total,6),'amount'=>round($total,2),'posted_at'=>now(),'status'=>'completed']);
    }
}
