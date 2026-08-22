<?php

namespace App\Http\Controllers\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;
use App\Models\StorePanel\Category;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index()
    {
        $moduleId = $this->currentModuleId();
        $parents = Category::query()
            ->where('module_id', $moduleId)
            ->where('parent_id', 0)
            ->orderBy('priority')
            ->orderBy('name')
            ->get(['id', 'name', 'parent_id']);

        return view('store-panel::categories.index', compact('parents'));
    }

    public function fetch(Request $request)
    {
        $moduleId = $this->currentModuleId();

        $q = trim((string) $request->get('q', ''));
        $parentId = $request->get('parent_id');
        $status = $request->get('status');

        $items = Category::query()
            ->with('parent:id,name')
            ->where('module_id', $moduleId)
            ->when($q, function ($qr) use ($q) {
                $qr->where(function ($w) use ($q) {
                    $w->where('name', 'like', "%{$q}%")
                        ->orWhere('slug', 'like', "%{$q}%");
                });
            })
            ->when($parentId !== null && $parentId !== '', function ($qr) use ($parentId) {
                if ((int) $parentId === 0) {
                    $qr->where('parent_id', 0);
                } else {
                    $qr->where('parent_id', (int) $parentId);
                }
            })
            ->when($status !== null && $status !== '', function ($qr) use ($status) {
                $qr->where('status', (int) $status);
            })
            ->orderBy('parent_id')
            ->orderBy('priority')
            ->orderByDesc('id')
            ->paginate(10)
            ->appends([
                'q' => $q,
                'parent_id' => $parentId,
                'status' => $status,
            ]);

        return response()->json([
            'ok' => true,
            'rows_html' => view('store-panel::categories.partials.rows', compact('items'))->render(),
            'pagination_html' => view('store-panel::categories.partials.pagination', compact('items'))->render(),
            'total' => $items->total(),
        ]);
    }

    public function store(Request $request)
    {
        $moduleId = $this->currentModuleId();

        $validated = $this->validatedData($request);

        $parentId = (int) ($validated['parent_id'] ?? 0);

        if (
            $parentId > 0 &&
            ! Category::where('id', $parentId)
                ->where('module_id', $moduleId)
                ->exists()
        ) {
            return response()->json([
                'message' => 'Invalid parent category.',
                'errors' => [
                    'parent_id' => ['Invalid parent category.'],
                ],
            ], 422);
        }

        $image = 'def.png';

        if ($request->hasFile('image')) {
            $image = $this->uploadImage($request->file('image'));
        }

        $slug = $this->uniqueSlug(Str::slug($validated['name']));

        $category = Category::create([
            'name' => $validated['name'],
            'image' => $image,
            'parent_id' => $parentId,
            'position' => $validated['position'] ?? ($parentId > 0 ? 1 : 0),
            'status' => $this->statusToBool($validated['status']),
            'priority' => $validated['priority'] ?? 0,
            'module_id' => $moduleId,
            'slug' => $slug,
            'featured' => $request->boolean('featured', false),
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'Category created successfully.',
            'data' => $category,
        ]);
    }

    public function update(Request $request, Category $category)
    {
        $moduleId = $this->currentModuleId();

        abort_if(
            (int) $category->module_id !== (int) $moduleId,
            403,
            'This category does not belong to your module.'
        );

        $storeId = (int) \App\StorePanel\Helpers\storeConfigHelper::storeId();
        $usedByOtherStore = DB::table('items')
            ->where('store_id', '!=', $storeId)
            ->where(function ($query) use ($category) {
                $id = (int) $category->id;
                $query->where('category_id', $id)
                    ->orWhere('category_ids', 'like', '%"id":"' . $id . '"%')
                    ->orWhere('category_ids', 'like', '%"id":' . $id . '%');
            })->exists();
        if ($usedByOtherStore) {
            return response()->json(['ok' => false, 'message' => 'This shared category is used by another store and cannot be changed here.'], 422);
        }

        $validated = $this->validatedData($request, $category);

        $parentId = (int) ($validated['parent_id'] ?? 0);

        if ($parentId === (int) $category->id) {
            return response()->json([
                'message' => 'Category cannot be its own parent.',
                'errors' => [
                    'parent_id' => ['Category cannot be its own parent.'],
                ],
            ], 422);
        }

        if (
            $parentId > 0 &&
            ! Category::where('id', $parentId)
                ->where('module_id', $moduleId)
                ->exists()
        ) {
            return response()->json([
                'message' => 'Invalid parent category.',
                'errors' => [
                    'parent_id' => ['Invalid parent category.'],
                ],
            ], 422);
        }

        if ($request->boolean('remove_image')) {
            $this->deleteImage($category->image);
            $category->image = 'def.png';
        }

        if ($request->hasFile('image')) {
            $this->deleteImage($category->image);
            $category->image = $this->uploadImage($request->file('image'));
        }

        $category->name = $validated['name'];
        $category->slug = $this->uniqueSlug(Str::slug($validated['name']), $category->id);
        $category->parent_id = $parentId;
        $category->position = $validated['position'] ?? ($parentId > 0 ? 1 : 0);
        $category->status = $this->statusToBool($validated['status']);
        $category->priority = $validated['priority'] ?? 0;
        $category->module_id = $moduleId;
        $category->featured = $request->boolean('featured', false);
        $category->save();

        return response()->json([
            'ok' => true,
            'message' => 'Category updated successfully.',
            'data' => $category,
        ]);
    }

    public function destroy(Category $category)
    {
        $moduleId = $this->currentModuleId();

        abort_if(
            (int) $category->module_id !== (int) $moduleId,
            403,
            'This category does not belong to your module.'
        );

        if ($category->children()->exists()) {
            return response()->json([
                'ok' => false,
                'message' => 'Cannot delete this category because it has sub-categories.',
            ], 422);
        }

        $categoryId = (int) $category->id;
        $usedByProducts = DB::table('items')->where(function ($query) use ($categoryId) {
            $query->where('category_id', $categoryId)
                ->orWhere('category_ids', 'like', '%"id":"' . $categoryId . '"%')
                ->orWhere('category_ids', 'like', '%"id":' . $categoryId . '%');
        })->exists();
        if ($usedByProducts) {
            return response()->json(['ok' => false, 'message' => 'Cannot delete this category because it is used by products.'], 422);
        }

        try {
            $this->deleteImage($category->image);
            $category->delete();

            return response()->json([
                'ok' => true,
                'message' => 'Category deleted successfully.',
            ]);
        } catch (QueryException $e) {
            return response()->json([
                'ok' => false,
                'message' => 'Cannot delete this category because it is used by products.',
            ], 422);
        }
    }

    private function validatedData(Request $request, ?Category $category = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:191'],

            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_image' => ['nullable', 'boolean'],

            'parent_id' => ['nullable', 'integer', 'min:0'],
            'position' => ['nullable', 'integer', 'min:0'],
            'priority' => ['nullable', 'integer', 'min:0'],

            'status' => ['required', Rule::in(['active', 'inactive', '1', '0', 1, 0])],
            'featured' => ['nullable', 'boolean'],
        ]);
    }

    private function currentModuleId(): int
    {
        $moduleId = storeConfigHelper::moduleId();

        abort_if(!$moduleId, 403, 'No module assigned to this vendor store.');

        return (int) $moduleId;
    }

    private function statusToBool($status): bool
    {
        return in_array($status, ['active', '1', 1, true], true);
    }

    private function uniqueSlug(string $base, ?int $ignoreId = null): string
    {
        $base = trim($base) !== '' ? Str::slug($base) : 'category';

        if ($base === '') {
            $base = 'category';
        }

        $slug = $base;
        $i = 1;

        while (
            Category::query()
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->where('slug', $slug)
                ->exists()
        ) {
            $slug = $base . '-' . $i;
            $i++;
        }

        return $slug;
    }

    private function uploadImage($file): string
    {
        $dir = public_path('categories');

        if (! File::exists($dir)) {
            File::makeDirectory($dir, 0777, true);
        }

        $name = 'cat_' . date('Ymd_His') . '_' . Str::random(10) . '.' . strtolower($file->getClientOriginalExtension());

        $file->move($dir, $name);

        return 'categories/' . $name;
    }

    private function deleteImage(?string $path): void
    {
        if (! $path || $path === 'def.png') {
            return;
        }

        $fullPath = public_path($path);

        if (File::exists($fullPath)) {
            File::delete($fullPath);
        }
    }
}