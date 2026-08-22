<?php
namespace App\StorePanel\Services\Restaurant;

use App\Models\StorePanel\Product;
use App\Models\StorePanel\RestaurantMenu;
use App\Models\StorePanel\RestaurantMenuVariation;
use App\StorePanel\Helpers\storeConfigHelper;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class RestaurantMenuService
{
    public static function syncDirectProduct(Product $product): ?RestaurantMenu
    {
        if (! Schema::hasTable('restaurant_menus') || ! Schema::hasColumn('items','restaurant_direct_menu')) return null;
        if (strtolower((string) storeConfigHelper::moduleType()) !== 'restaurant') return null;

        $menu = RestaurantMenu::query()->withoutGlobalScope('current_store')
            ->where('store_id', $product->store_id)->where('direct_product_id', $product->id)->first();

        if (! $product->restaurant_direct_menu) {
            if ($menu) $menu->update(['status'=>0]);
            return $menu;
        }

        $menu = RestaurantMenu::query()->withoutGlobalScope('current_store')->updateOrCreate(
            ['store_id'=>$product->store_id,'direct_product_id'=>$product->id],
            [
                'module_id'=>$product->module_id,
                'category_id'=>$product->category_id,
                'name'=>$product->name,
                'code'=>'DR-'.$product->id,
                'description'=>$product->description,
                'image'=>$product->image,
                'base_price'=>(float)$product->price,
                'send_to_kitchen'=>0,
                'status'=>(bool)$product->status,
                'created_by'=>storeConfigHelper::actorId(),
            ]
        );

        if (! $menu->variations()->exists()) {
            $menu->variations()->create(['name'=>'Regular','price'=>(float)$product->price,'is_default'=>1,'status'=>1,'sort_order'=>0]);
        } else {
            $menu->variations()->where('is_default',1)->update(['price'=>(float)$product->price]);
        }
        return $menu;
    }

    public static function recipeRows(RestaurantMenu $menu, ?int $variationId): \Illuminate\Support\Collection
    {
        $specific = $menu->recipes()->with('product')->where('restaurant_menu_variation_id', $variationId)->get();
        if ($specific->isNotEmpty()) return $specific;
        return $menu->recipes()->with('product')->whereNull('restaurant_menu_variation_id')->get();
    }

    public static function standardCost(RestaurantMenu $menu, ?int $variationId = null): float
    {
        if ($menu->direct_product_id) {
            $p = $menu->directProduct;
            return (float)($p?->buy_price ?: $p?->cost_price ?: 0);
        }
        return round((float) self::recipeRows($menu,$variationId)->sum(function($r){
            $p=$r->product; return (float)$r->quantity * (float)($p?->buy_price ?: $p?->cost_price ?: 0);
        }), 6);
    }
}
