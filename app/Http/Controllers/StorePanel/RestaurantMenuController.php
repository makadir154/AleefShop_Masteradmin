<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\Category;
use App\Models\StorePanel\Product;
use App\Models\StorePanel\RestaurantMenu;
use App\Models\StorePanel\RestaurantMenuVariation;
use App\StorePanel\Helpers\storeConfigHelper;
use App\StorePanel\Services\Restaurant\RestaurantMenuService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RestaurantMenuController extends Controller
{
    private function context(): array
    {
        abort_unless(strtolower((string)storeConfigHelper::moduleType()) === 'restaurant', 403);
        return [(int)storeConfigHelper::storeId(), (int)storeConfigHelper::moduleId()];
    }

    public function index()
    {
        [$storeId,$moduleId]=$this->context();
        $categories = Category::query()->where('module_id',$moduleId)->where('status',1)->orderBy('name')->get(['id','name']);
        return view('store-panel::restaurant_menus.index', compact('categories'));
    }

    public function fetch(Request $request)
    {
        [$storeId,$moduleId]=$this->context();
        $q=trim((string)$request->get('q',''));
        $categoryId=$request->get('category_id');
        $menus=RestaurantMenu::query()->with(['category','directProduct','variations'])
            ->where('module_id',$moduleId)
            ->when($q,fn($x)=>$x->where(fn($w)=>$w->where('name','like',"%{$q}%")->orWhere('code','like',"%{$q}%")))
            ->when($categoryId,fn($x)=>$x->where('category_id',$categoryId))
            ->orderBy('sort_order')->orderBy('name')->paginate(20);
        return response()->json([
            'ok'=>true,
            'rows_html'=>view('store-panel::restaurant_menus.partials.rows',compact('menus'))->render(),
            'pagination_html'=>view('store-panel::restaurant_menus.partials.pagination',compact('menus'))->render(),
            'total'=>$menus->total(),
        ]);
    }

    public function create()
    {
        [$storeId,$moduleId]=$this->context();
        return view('store-panel::restaurant_menus.create', $this->formData($storeId, $moduleId, null));
    }

    public function store(Request $request)
    {
        [$storeId,$moduleId]=$this->context();
        $data=$this->validateData($request,null,$storeId,$moduleId);
        $image=$this->uploadImage($request);
        DB::transaction(function() use($data,$storeId,$moduleId,$image){
            $menu=RestaurantMenu::create([
                'store_id'=>$storeId,'module_id'=>$moduleId,'category_id'=>$data['category_id'] ?: null,
                'name'=>$data['name'],'code'=>$data['code'] ?: null,'description'=>$data['description'] ?? null,
                'image'=>$image,'base_price'=>(float)$data['base_price'],'send_to_kitchen'=>(bool)$data['send_to_kitchen'],
                'status'=>(bool)$data['status'],'sort_order'=>(int)($data['sort_order']??0),'created_by'=>storeConfigHelper::actorId(),
            ]);
            $this->syncVariationsAndRecipes($menu,$data);
        });
        return redirect()->route('store-panel.restaurant.menus.index')->with('success','Restaurant menu created.');
    }

    public function edit(RestaurantMenu $menu)
    {
        [$storeId,$moduleId]=$this->context();
        abort_unless((int)$menu->module_id===$moduleId,404);
        $menu->load(['variations','recipes.product','directProduct']);
        return view('store-panel::restaurant_menus.edit', $this->formData($storeId, $moduleId, $menu) + compact('menu'));
    }

    public function update(Request $request, RestaurantMenu $menu)
    {
        [$storeId,$moduleId]=$this->context(); abort_unless((int)$menu->module_id===$moduleId,404);
        $data=$this->validateData($request,$menu,$storeId,$moduleId);
        $newImage=$this->uploadImage($request);
        DB::transaction(function() use($menu,$data,$newImage){
            $payload=['category_id'=>$data['category_id']?:null,'name'=>$data['name'],'code'=>$data['code']?:null,
                'description'=>$data['description']??null,'base_price'=>(float)$data['base_price'],
                'send_to_kitchen'=>$menu->direct_product_id?0:(bool)$data['send_to_kitchen'],'status'=>(bool)$data['status'],
                'sort_order'=>(int)($data['sort_order']??0)];
            if($newImage) $payload['image']=$newImage;
            $menu->update($payload);
            $this->syncVariationsAndRecipes($menu,$data);
        });
        return redirect()->route('store-panel.restaurant.menus.index')->with('success','Restaurant menu updated.');
    }

    public function destroy(RestaurantMenu $menu)
    {
        [$storeId,$moduleId]=$this->context(); abort_unless((int)$menu->module_id===$moduleId,404);
        if (Schema::hasColumn('restaurant_order_items','restaurant_menu_id') && DB::table('restaurant_order_items')->where('restaurant_menu_id',$menu->id)->exists()) {
            $menu->update(['status'=>0]);
            return response()->json(['ok'=>true,'message'=>'Menu has order history and was disabled instead of deleted.']);
        }
        $menu->recipes()->delete(); $menu->variations()->delete(); $menu->delete();
        return response()->json(['ok'=>true,'message'=>'Menu deleted.']);
    }

    private function formData(int $storeId, int $moduleId, ?RestaurantMenu $menu = null): array
    {
        $categories = Category::query()
            ->where('module_id', $moduleId)
            ->where('status', 1)
            ->orderBy('name')
            ->get(['id', 'name']);

        $ingredients = Product::query()
            ->where('module_id', $moduleId)
            ->where('status', 1)
            ->orderBy('name')
            ->get(['id', 'name', 'sku', 'unit_id', 'stock', 'buy_price', 'cost_price']);

        $variationSeed = [];
        $recipeSeed = [];

        if ($menu) {
            $menu->loadMissing(['variations', 'recipes']);
            $variationSeed = $menu->variations->values()->map(function ($variation) {
                return [
                    'id' => (int) $variation->id,
                    'name' => (string) $variation->name,
                    'price' => (float) $variation->price,
                    'is_default' => (bool) $variation->is_default,
                    'status' => (bool) $variation->status,
                ];
            })->all();

            $variationIndex = [];
            foreach ($menu->variations->values() as $index => $variation) {
                $variationIndex[(int) $variation->id] = $index;
            }

            if (! $menu->direct_product_id) {
                $recipeSeed = $menu->recipes->values()->map(function ($recipe) use ($variationIndex) {
                    return [
                        'variation_index' => $recipe->restaurant_menu_variation_id
                            ? ($variationIndex[(int) $recipe->restaurant_menu_variation_id] ?? '')
                            : '',
                        'product_id' => (int) $recipe->product_id,
                        'quantity' => (float) $recipe->quantity,
                        'note' => (string) ($recipe->note ?? ''),
                    ];
                })->all();
            }
        }

        $oldVariations = old('variations');
        if (is_array($oldVariations) && count($oldVariations) > 0) {
            $variationSeed = array_values(array_map(function ($row) {
                return [
                    'id' => ! empty($row['id']) ? (int) $row['id'] : null,
                    'name' => (string) ($row['name'] ?? ''),
                    'price' => (float) ($row['price'] ?? 0),
                    'is_default' => ! empty($row['is_default']),
                    'status' => array_key_exists('status', $row) ? (bool) $row['status'] : true,
                ];
            }, $oldVariations));
        }

        $oldRecipes = old('recipes');
        if (is_array($oldRecipes)) {
            $recipeSeed = array_values(array_map(function ($row) {
                return [
                    'variation_index' => $row['variation_index'] ?? '',
                    'product_id' => $row['product_id'] ?? '',
                    'quantity' => (float) ($row['quantity'] ?? 1),
                    'note' => (string) ($row['note'] ?? ''),
                ];
            }, $oldRecipes));
        }

        if (empty($variationSeed)) {
            $variationSeed = [[
                'id' => null,
                'name' => 'Regular',
                'price' => (float) old('base_price', 0),
                'is_default' => true,
                'status' => true,
            ]];
        }

        $ingredientSeed = $ingredients->map(function ($product) {
            return [
                'id' => (int) $product->id,
                'name' => (string) $product->name,
                'sku' => (string) ($product->sku ?? ''),
            ];
        })->values()->all();

        $jsonFlags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
        $variationSeedJson = json_encode($variationSeed, $jsonFlags) ?: '[]';
        $recipeSeedJson = json_encode($recipeSeed, $jsonFlags) ?: '[]';
        $ingredientSeedJson = json_encode($ingredientSeed, $jsonFlags) ?: '[]';

        return compact(
            'categories',
            'ingredients',
            'variationSeedJson',
            'recipeSeedJson',
            'ingredientSeedJson'
        );
    }

    private function validateData(Request $request, ?RestaurantMenu $menu, int $storeId,int $moduleId): array
    {
        return $request->validate([
            'name'=>['required','string','max:220'],
            'code'=>['nullable','string','max:80',Rule::unique('restaurant_menus','code')->where(fn($q)=>$q->where('store_id',$storeId))->ignore($menu?->id)],
            'category_id'=>['nullable',Rule::exists('categories','id')->where(fn($q)=>$q->where('module_id',$moduleId))],
            'description'=>['nullable','string'], 'base_price'=>['required','numeric','min:0'],
            'send_to_kitchen'=>['required','boolean'],'status'=>['required','boolean'],'sort_order'=>['nullable','integer','min:0'],
            'image'=>['nullable','image','mimes:jpg,jpeg,png,webp','max:4096'],
            'variations'=>['required','array','min:1'],'variations.*.id'=>['nullable','integer'],
            'variations.*.name'=>['required','string','max:120'],'variations.*.price'=>['required','numeric','min:0'],
            'variations.*.is_default'=>['nullable','boolean'],'variations.*.status'=>['nullable','boolean'],
            'recipes'=>['nullable','array'],'recipes.*.variation_id'=>['nullable','integer'],
            'recipes.*.variation_index'=>['nullable','integer','min:0'],'recipes.*.product_id'=>['required_with:recipes','integer',Rule::exists('items','id')->where(fn($q)=>$q->where('store_id',$storeId)->where('module_id',$moduleId))],
            'recipes.*.quantity'=>['required_with:recipes','numeric','gt:0'],'recipes.*.note'=>['nullable','string','max:255'],
        ]);
    }

    private function syncVariationsAndRecipes(RestaurantMenu $menu,array $data): void
    {
        $keep=[];$indexMap=[];$defaultId=null;
        foreach(array_values($data['variations']) as $i=>$row){
            $v=null;
            if(!empty($row['id'])) $v=$menu->variations()->whereKey((int)$row['id'])->first();
            if(!$v) $v=$menu->variations()->where('name',$row['name'])->first();
            if(!$v) $v=new RestaurantMenuVariation(['restaurant_menu_id'=>$menu->id]);
            $v->fill(['name'=>$row['name'],'price'=>(float)$row['price'],'is_default'=>false,'status'=>(bool)($row['status']??true),'sort_order'=>$i]);
            $v->restaurant_menu_id=$menu->id; $v->save(); $keep[]=$v->id; $indexMap[$i]=$v->id;
            if($defaultId===null && (bool)($row['is_default']??false)) $defaultId=(int)$v->id;
        }
        $menu->variations()->whereIn('id',$keep)->update(['is_default'=>0]);
        if($keep){$defaultId=$defaultId ?: (int)$keep[0];$menu->variations()->whereKey($defaultId)->update(['is_default'=>1]);}
        $menu->variations()->whereNotIn('id',$keep)->update(['status'=>0,'is_default'=>0]);
        if($menu->direct_product_id){ $menu->recipes()->delete(); return; }
        $menu->recipes()->delete();
        foreach($data['recipes']??[] as $r){
            $variationId=!empty($r['variation_id'])?(int)$r['variation_id']:(isset($r['variation_index'])?$indexMap[(int)$r['variation_index']]??null:null);
            if($variationId && !in_array($variationId,$keep,true)) $variationId=null;
            $menu->recipes()->create(['restaurant_menu_variation_id'=>$variationId,'product_id'=>(int)$r['product_id'],'quantity'=>(float)$r['quantity'],'note'=>$r['note']??null]);
        }
    }

    private function uploadImage(Request $request): ?string
    {
        if(!$request->hasFile('image')) return null;
        $dir=public_path('restaurant-menus/'.storeConfigHelper::storeId()); if(!File::exists($dir)) File::makeDirectory($dir,0777,true);
        $f=$request->file('image'); $name=Str::random(16).'.'.strtolower($f->getClientOriginalExtension()); $f->move($dir,$name);
        return 'restaurant-menus/'.storeConfigHelper::storeId().'/'.$name;
    }
}
