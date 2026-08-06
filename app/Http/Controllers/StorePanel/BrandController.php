<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\Brand;
use App\Models\StorePanel\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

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

        $items->getCollection()->transform(function ($brand) {
            $brand->products_count = Product::where('name', $brand->name)->count();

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

        $brand = Brand::create([
            'name' => $data['name'],
            'slug' => $slug,
            'image' => $imageName,
            'status' => $request->input('status', 1),
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'Brand created successfully.',
            'data' => $brand,
        ]);
    }

    public function brandUpdate(Request $request, string $brand)
    {
        $brandModel = Brand::findOrFail($brand);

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

        $oldName = $brandModel->name;

        $slug = $this->uniqueSlug(Str::slug($data['name']), $brandModel->id);

        $imageName = $brandModel->image;

        if ($request->hasFile('image')) {
            $this->deleteImage($brandModel->image);
            $imageName = $this->uploadImage($request);
        }

        $brandModel->update([
            'name' => $data['name'],
            'slug' => $slug,
            'image' => $imageName,
            'status' => $request->input('status', 1),
        ]);

        Product::where('brand', $oldName)->update([
            'brand' => $brandModel->name,
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'Brand updated successfully.',
            'data' => $brandModel,
        ]);
    }

    public function brandDestroy(string $brand)
    {
        $brandModel = Brand::findOrFail($brand);

        Product::where('brand', $brandModel->name)->update([
            'brand' => null,
        ]);

        $this->deleteImage($brandModel->image);

        $brandModel->delete();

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
            'rows_html' => view($rowView, compact('items'))->render(),
            'pagination_html' => $items->links()->render(),
            'total' => $items->total(),
        ]);
    }
}