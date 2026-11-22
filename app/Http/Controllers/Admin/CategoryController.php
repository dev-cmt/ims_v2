<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Category;
use App\Models\Media;
use App\Models\Store;
use App\Helpers\ImageHelper;
use Illuminate\Support\Facades\Auth;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->query('query') ?? $request->query('search');

        // Get categories with media and parent
        $query = Category::with(['media', 'parent'])->orderBy('id', 'desc');

        if (!empty($search)) {
            $query->where('name', 'like', '%' . $search . '%');
        }

        $categories = $query->get();
        $stores     = Store::where('status', 1)->get();

        // Always load all categories for JS hierarchical dropdowns in modals
        $allCategories = Category::orderBy('id', 'desc')->get();
        $categoriesForJs = $allCategories->map(function ($category) {
            return [
                'id'         => $category->id,
                'parent_id'  => $category->parent_id,
                'name'       => $category->name,
                'status'     => $category->status,
                'image'      => $category->image,
                'is_menu'    => $category->is_menu,
                'is_home'    => $category->is_home,
                'is_section' => $category->is_section,
                'is_footer'  => $category->is_footer,
                'store_ids'  => $category->store_ids ?? [],
            ];
        });

        return view('backEnd.product.category.index', [
            'data'            => $categories,
            'categoriesForJs' => $categoriesForJs,
            'stores'          => $stores,
            'search'          => $search,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'       => 'required|string|max:255|unique:categories,name',
            'parent_id'  => 'nullable|exists:categories,id',
            'description'=> 'nullable|string',
            'status'     => 'required|boolean',
            'image'      => 'nullable|image|mimes:jpeg,jpg,png,gif,webp|max:2048',
            'is_menu'    => 'nullable|boolean',
            'is_home'    => 'nullable|boolean',
            'is_section' => 'nullable|boolean',
            'is_footer'  => 'nullable|boolean',
            'store_ids'  => 'nullable|array',
            'store_ids.*'=> 'exists:stores,id',
        ]);

        $imageFile = $request->file('image');
        unset($validated['image']);

        // Set boolean defaults for unchecked checkboxes
        $validated['is_menu']    = $validated['is_menu']    ?? 0;
        $validated['is_home']    = $validated['is_home']    ?? 0;
        $validated['is_section'] = $validated['is_section'] ?? 0;
        $validated['is_footer']  = $validated['is_footer']  ?? 0;
        $validated['store_ids']  = !empty($validated['store_ids']) ? $validated['store_ids'] : null;

        $category = Category::create($validated);

        if ($request->hasFile('image')) {
            $path = ImageHelper::uploadImage($imageFile, 'uploads/category', null, null, null, true, $validated['store_ids']);

            $fileSize = 0;
            if ($path && file_exists(public_path($path))) {
                $fileSize = filesize(public_path($path));
            }

            $category->media()->create([
                'name'       => $imageFile->getClientOriginalName(),
                'path'       => $path,
                'type'       => 'image',
                'alt_text'   => $category->name,
                'size'       => $fileSize,
                'sort_order' => 0,
                'user_id'    => Auth::id(),
            ]);
        }

        return redirect()->route('categories.index')->with('success', 'Category created successfully.');
    }

    public function update(Request $request)
    {
        $category = Category::findOrFail($request->id);

        $validated = $request->validate([
            'name'       => 'required|string|max:255|unique:categories,name,' . $category->id,
            'parent_id'  => 'nullable|exists:categories,id',
            'description'=> 'nullable|string',
            'status'     => 'required|boolean',
            'image'      => 'nullable|image|mimes:jpeg,jpg,png,gif,webp|max:2048',
            'is_menu'    => 'nullable|boolean',
            'is_home'    => 'nullable|boolean',
            'is_section' => 'nullable|boolean',
            'is_footer'  => 'nullable|boolean',
            'store_ids'  => 'nullable|array',
            'store_ids.*'=> 'exists:stores,id',
        ]);

        $imageFile = $request->file('image');
        unset($validated['image']);

        // Set boolean defaults for unchecked checkboxes
        $validated['is_menu']    = $validated['is_menu']    ?? 0;
        $validated['is_home']    = $validated['is_home']    ?? 0;
        $validated['is_section'] = $validated['is_section'] ?? 0;
        $validated['is_footer']  = $validated['is_footer']  ?? 0;
        $validated['store_ids']  = !empty($validated['store_ids']) ? $validated['store_ids'] : null;

        $category->update($validated);

        if ($request->hasFile('image')) {
            $oldMedia = $category->media()->ordered()->first();
            $oldPath = $oldMedia->path ?? null;

            $path = ImageHelper::uploadImage($imageFile, 'uploads/category', $oldPath, null, null, true, $validated['store_ids']);

            $fileSize = 0;
            if ($path && file_exists(public_path($path))) {
                $fileSize = filesize(public_path($path));
            }

            if ($oldMedia) {
                $oldMedia->delete();
            }

            $category->media()->create([
                'name' => $imageFile->getClientOriginalName(),
                'path' => $path,
                'type' => 'image',
                'alt_text' => $category->name,
                'size' => $fileSize,
                'sort_order' => 0,
                'user_id' => Auth::id(),
            ]);
        }

        return redirect()->route('categories.index')->with('success', 'Category updated successfully.');
    }

    public function destroy(Category $category)
    {
        $category->loadMissing('media');

        foreach ($category->media as $media) {
            ImageHelper::deleteImage($media->path);
            $media->delete();
        }

        // Delete category (subcategories will cascade if foreign key set with onDelete('cascade'))
        $category->delete(); // Observer fires automatically

        return redirect()->route('categories.index')->with('success', 'Category deleted successfully.');
    }
}
