<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\Brand;
use App\Models\StorePanel\Product;
use App\StorePanel\Helpers\storeConfigHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

class BrandController extends Controller
{
    public function brands()
    {
        return view('store-panel::ecommerce.brands.index');
    }

    public function brandFetch(Request $request)
    {
        $q = trim((string) $request->get('q', ''));

        $items = Brand::query()
            ->when($q, function ($query) use ($q) {
                $query->where('name', 'like', "%{$q}%")
                    ->orWhere('slug', 'like', "%{$q}%");
            })
            ->orderByDesc('id')
            ->paginate(10)
            ->appends(['q' => $q]);

        $storeId = (int) storeConfigHelper::storeId();
        $items->getCollection()->transform(function ($brand) use ($storeId) {
            $brand->products_count = Schema::hasTable('ecommerce_item_details')
                ? DB::table('ecommerce_item_details')
                    ->join('items', 'items.id', '=', 'ecommerce_item_details.item_id')
                    ->where('ecommerce_item_details.brand_id', $brand->id)
                    ->where('items.store_id', $storeId)
                    ->count()
                : 0;

            return $brand;
        });

        return $this->ajaxRows('ecommerce.brands.partials.rows', $items);
    }

    public function brandStore(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:brands,name'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'status' => ['nullable', Rule::in([0, 1, '0', '1'])],
        ]);

        $slug = $this->uniqueSlug(Str::slug($data['name']));

        $imageName = null;

        if ($request->hasFile('image')) {
            $imageName = $this->uploadImage($request);
        }

        try {
            $brand = DB::transaction(fn () => Brand::create([
                'name' => $data['name'],
                'slug' => $slug,
                'image' => $imageName,
                'status' => $request->input('status', 1),
            ]));
        } catch (Throwable $e) {
            if ($imageName) {
                $this->deleteImage($imageName);
            }
            throw $e;
        }

        return response()->json([
            'ok' => true,
            'message' => 'Brand created successfully.',
            'data' => $brand,
        ]);
    }

    public function brandUpdate(Request $request, string $brand)
    {
        $brandModel = Brand::findOrFail($brand);
        $storeId = (int) storeConfigHelper::storeId();

        if (Schema::hasTable('ecommerce_item_details')) {
            $usedByOtherStore = DB::table('ecommerce_item_details')
                ->join('items', 'items.id', '=', 'ecommerce_item_details.item_id')
                ->where('ecommerce_item_details.brand_id', $brandModel->id)
                ->where('items.store_id', '!=', $storeId)
                ->exists();
            if ($usedByOtherStore) {
                return response()->json([
                    'ok' => false,
                    'message' => 'This shared brand is used by another store and cannot be renamed here.',
                ], 422);
            }
        }

        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('brands', 'name')->ignore($brandModel->id),
            ],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'status' => ['nullable', Rule::in([0, 1, '0', '1'])],
        ]);

        $slug = $this->uniqueSlug(Str::slug($data['name']), $brandModel->id);

        $oldImage = $brandModel->image;
        $imageName = $oldImage;
        $newImage = null;

        if ($request->hasFile('image')) {
            $newImage = $this->uploadImage($request);
            $imageName = $newImage;
        }

        try {
            DB::transaction(function () use ($brandModel, $data, $slug, $imageName, $request) {
                $brandModel->update([
                    'name' => $data['name'],
                    'slug' => $slug,
                    'image' => $imageName,
                    'status' => $request->input('status', 1),
                ]);
            });
        } catch (Throwable $e) {
            if ($newImage) {
                $this->deleteImage($newImage);
            }
            throw $e;
        }

        if ($newImage && $oldImage && $oldImage !== $newImage) {
            $this->deleteImage($oldImage);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Brand updated successfully.',
            'data' => $brandModel,
        ]);
    }

    public function brandDestroy(string $brand)
    {
        $brandModel = Brand::findOrFail($brand);
        $storeId = (int) storeConfigHelper::storeId();

        if (Schema::hasTable('ecommerce_item_details')) {
            $otherStoreUses = DB::table('ecommerce_item_details')
                ->join('items', 'items.id', '=', 'ecommerce_item_details.item_id')
                ->where('ecommerce_item_details.brand_id', $brandModel->id)
                ->where('items.store_id', '!=', $storeId)
                ->exists();

            if ($otherStoreUses) {
                return response()->json([
                    'ok' => false,
                    'message' => 'This brand is used by another store and cannot be deleted.',
                ], 422);
            }

        }

        $oldImage = $brandModel->image;
        DB::transaction(function () use ($brandModel, $storeId) {
            if (Schema::hasTable('ecommerce_item_details')) {
                DB::table('ecommerce_item_details')
                    ->whereIn('item_id', Product::query()->where('store_id', $storeId)->select('id'))
                    ->where('brand_id', $brandModel->id)
                    ->update(['brand_id' => null, 'updated_at' => now()]);
            }
            $brandModel->delete();
        });
        $this->deleteImage($oldImage);

        return response()->json([
            'ok' => true,
            'message' => 'Brand deleted successfully.',
        ]);
    }

    private function uniqueSlug(string $baseSlug, ?int $ignoreId = null): string
    {
        $baseSlug = Str::slug($baseSlug);

        if ($baseSlug === '') {
            $baseSlug = 'brand';
        }

        $slug = $baseSlug;
        $i = 1;

        while (
            Brand::query()
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->where('slug', $slug)
                ->exists()
        ) {
            $slug = $baseSlug . '-' . $i;
            $i++;
        }

        return $slug;
    }

    private function uploadImage(Request $request): string
    {
        $file = $request->file('image');

        $imageName = now()->format('Y-m-d') . '-' . uniqid() . '.' . strtolower($file->getClientOriginalExtension());

        $destination = public_path('uploads/brands');

        if (! File::exists($destination)) {
            File::makeDirectory($destination, 0755, true);
        }

        $file->move($destination, $imageName);

        return $imageName;
    }

    private function deleteImage(?string $image): void
    {
        if (! $image) {
            return;
        }

        $path = public_path('uploads/brands/' . $image);

        if (File::exists($path)) {
            File::delete($path);
        }
    }

    private function ajaxRows(string $rowView, $items)
    {
        return response()->json([
            'ok' => true,
            'rows_html' => view('store-panel::'.$rowView, compact('items'))->render(),
            'pagination_html' => $items->links()->render(),
            'total' => $items->total(),
        ]);
    }
}