<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Helpers\ImageHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use App\Models\Product;
use App\Models\Category;
use App\Models\ProductCombo;

use App\Models\Store;

class ProductComboController extends Controller
{
    // ==============================
    // INDEX (LIST)
    // ==============================
    public function index(Request $request)
    {
        $query = $request->input('query');

        $data = Product::whereNotNull('combo_products')
            ->when($query, fn($q) => $q->where('name', 'LIKE', "%{$query}%"))
            ->orderBy('id', 'desc')
            ->paginate(25);
        $settings = DB::table('settings')->where('id', 1)->first();

        return view('backEnd.products-combo.index', compact('data', 'settings', 'query'));
    }

    // ==============================
    // CREATE
    // ==============================
    public function create()
    {
        $categories      = Category::with('children')->where('status', 1)->get();
        $stores          = DB::table('stores')->where('status', 1)->get();
        $allProducts     = Product::with('get_product_attributes')->where('status', 1)->whereNull('combo_products')->get();
        $relatedProducts = Product::withoutGlobalScopes()->whereNull('combo_products')->where('parent_id', null)->select('id', 'name')->get();

        return view('backEnd.products-combo.create', compact('categories', 'stores', 'allProducts', 'relatedProducts'));
    }

    // ==============================
    // STORE
    // ==============================
    public function store(Request $request)
    {
        $request->validate([
            'name'        => 'required|string|max:255',
            'sku'         => 'required|string|unique:products,sku',
            'image'       => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'hover_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        try {
            DB::transaction(function () use ($request, &$product) {

                $storeIds = $request->input('store_ids');
                // Handle image uploads
                $url          = ImageHelper::uploadImage($request->file('image'), 'uploads', null, 800, 800, true, $storeIds);
                $thumbnailUrl = ImageHelper::uploadImage($request->file('image'), 'uploads', null, 400, 400, true, $storeIds);
                $hoverUrl     = ImageHelper::uploadImage($request->file('hover_image'), 'uploads', null, 800, 800, true, $storeIds);
                $gallery      = ImageHelper::uploadGallery($request->file('image_gallery'), 'uploads', $storeIds, 800, 800);

                // Generate slug
                $slug = Str::slug($request->name);
                $count = Product::where('slug', 'LIKE', "{$slug}%")->count();
                if ($count > 0) {
                    $slug .= '-' . $count;
                }

                $categoryIds = $request->filled('category_ids') ? (array) $request->input('category_ids') : ($request->filled('category_id') ? (array) $request->input('category_id') : null);
                $relatedProductIds = $request->filled('related_products') ? array_values(array_map('intval', (array) $request->input('related_products'))) : null;
                $productTag = is_array($request->input('product_tag'))
                    ? implode(', ', array_filter(array_map('trim', $request->input('product_tag'))))
                    : trim((string) $request->input('product_tag'));

                // Create product
                $product = Product::create([
                    'name'             => $request->name,
                    'sku'              => $request->sku,
                    'slug'             => $slug,
                    'description'      => ImageHelper::processDescriptionImages($request->description, 'uploads/description'),
                    'category_ids'     => !empty($categoryIds) ? array_values(array_map('strval', $categoryIds)) : null,
                    'store_ids'        => !empty($storeIds) ? array_values(array_map('intval', (array)$storeIds)) : null,
                    'related_products' => !empty($relatedProductIds) ? $relatedProductIds : null,
                    'delivery_text'    => $request->delivery_text,
                    'product_tag'      => $productTag,
                    'free_shipping'    => $request->boolean('free_shipping') || $request->input('free_shipping') == 1 ? 1 : 0,
                    'regular_price'    => $request->price ?? 0,
                    'sale_price'       => $request->sale_price ?? 0,
                    'status'           => $request->status ?? 0,
                    'image'            => $url,
                    'thumbnail'        => $thumbnailUrl,
                    'hover_image'      => $hoverUrl,
                    'image_gallery'    => !empty($gallery) ? $gallery : null,
                    'combo_products'   => json_encode($request->combo_products ?? []),
                ]);

                // Save combo products
                if (!empty($request->combo_product_id)) {
                    foreach ($request->combo_product_id as $id) {
                        ProductCombo::create([
                            'combo_product_id' => $product->id,
                            'product_id'       => $id,
                            'sale_price'       => $request->combo_sale_price[$id] ?? 0,
                            'discount_price'   => $request->combo_discount_price[$id] ?? 0,
                        ]);
                    }
                }
            });

            return redirect()->route('combo-product.index')->with('success', 'Product Combo Added Successfully');

        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'An error occurred: ' . $e->getMessage())->withInput();
        }
    }


    // ==============================
    // EDIT
    // ==============================
    public function edit($id)
    {
        $product         = Product::findOrFail($id);
        $categories      = Category::with('children')->where('status', 1)->get();
        $stores          = DB::table('stores')->where('status', 1)->get();
        $allProducts     = Product::with('get_product_attributes')->where('id', '!=', $id)->whereNull('combo_products')->get();
        $relatedProducts = Product::withoutGlobalScopes()->where('id', '!=', $id)->whereNull('combo_products')->where('parent_id', null)->select('id', 'name')->get();

        return view('backEnd.products-combo.edit', compact(
            'product',
            'categories',
            'stores',
            'allProducts',
            'relatedProducts',
        ));
    }

    // ==============================
    // UPDATE
    // ==============================
    public function update(Request $request, $id)
    {
        $product = Product::findOrFail($id);

        $request->validate([
            'name'        => 'required|string|max:255',
            'sku'         => 'required|string|unique:products,sku,' . $id,
            'image'       => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'hover_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        try {
            DB::transaction(function () use ($request, $product) {

                $storeIds = $request->input('store_ids');

                // Feature image & Thumbnail
                $url          = $request->old_image ?? $product->image;
                $thumbnailUrl = $product->thumbnail;
                if ($request->boolean('remove_image')) {
                    ImageHelper::deleteImage($url);
                    ImageHelper::deleteImage($thumbnailUrl);
                    $url = null;
                    $thumbnailUrl = null;
                }
                if ($request->hasFile('image')) {
                    $url          = ImageHelper::uploadImage($request->file('image'), 'uploads', $url, 800, 800, true, $storeIds);
                    $thumbnailUrl = ImageHelper::uploadImage($request->file('image'), 'uploads', $thumbnailUrl, 400, 400, true, $storeIds);
                } elseif ($url && $storeIds) {
                    ImageHelper::sendImageToStoreWebsites($url, $storeIds);
                    if ($thumbnailUrl) {
                        ImageHelper::sendImageToStoreWebsites($thumbnailUrl, $storeIds);
                    }
                }

                // Hover image
                $hoverUrl = $request->old_hover_image ?? $product->hover_image;
                if ($request->boolean('remove_hover_image')) {
                    ImageHelper::deleteImage($hoverUrl);
                    $hoverUrl = null;
                }
                if ($request->hasFile('hover_image')) {
                    $hoverUrl = ImageHelper::uploadImage($request->file('hover_image'), 'uploads', $hoverUrl, 800, 800, true, $storeIds);
                } elseif ($hoverUrl && $storeIds) {
                    ImageHelper::sendImageToStoreWebsites($hoverUrl, $storeIds);
                }

                // Image gallery
                $existingGallery = $request->input('existing_gallery', []);
                if (is_string($existingGallery)) {
                    $existingGallery = json_decode($existingGallery, true) ?? [];
                }
                if (!is_array($existingGallery)) {
                    $existingGallery = [];
                }

                $newGallery = ImageHelper::uploadGallery($request->file('image_gallery'), 'uploads', $storeIds, 800, 800);
                $finalGallery = array_values(array_merge($existingGallery, $newGallery));

                $normalizeImageList = function($images) {
                    if (is_array($images)) return $images;
                    if (is_string($images)) return json_decode($images, true) ?? [];
                    return [];
                };
                $removedImages = array_diff($normalizeImageList($product->image_gallery), $finalGallery);
                ImageHelper::deleteImage($removedImages);

                if (!empty($existingGallery) && $storeIds) {
                    ImageHelper::sendImageToStoreWebsites($existingGallery, $storeIds);
                }

                // Update slug if name changed
                if ($product->name !== $request->name) {
                    $slug = Str::slug($request->name);
                    $count = Product::where('slug', 'LIKE', "{$slug}%")
                                    ->where('id', '!=', $product->id)
                                    ->count();
                    if ($count > 0) $slug .= '-' . $count;
                    $product->slug = $slug;
                }

                $categoryIds = $request->filled('category_ids') ? (array) $request->input('category_ids') : ($request->filled('category_id') ? (array) $request->input('category_id') : null);
                $relatedProductIds = $request->filled('related_products') ? array_values(array_map('intval', (array) $request->input('related_products'))) : null;
                $productTag = is_array($request->input('product_tag'))
                    ? implode(', ', array_filter(array_map('trim', $request->input('product_tag'))))
                    : trim((string) $request->input('product_tag'));

                // Update main product fields
                $product->name             = $request->name;
                $product->sku              = $request->sku;
                $product->description      = ImageHelper::processDescriptionImages($request->description, 'uploads/description');
                $product->category_ids     = !empty($categoryIds) ? array_values(array_map('strval', $categoryIds)) : null;
                $product->store_ids        = !empty($storeIds) ? array_values(array_map('intval', (array)$storeIds)) : null;
                $product->related_products = !empty($relatedProductIds) ? $relatedProductIds : null;
                $product->delivery_text    = $request->delivery_text;
                $product->product_tag      = $productTag;
                $product->free_shipping    = $request->boolean('free_shipping') || $request->input('free_shipping') == 1 ? 1 : 0;
                $product->regular_price    = $request->regular_price ?? 0;
                $product->sale_price       = $request->sale_price ?? 0;
                $product->status           = $request->status ?? 0;
                $product->image            = $url;
                $product->thumbnail        = $thumbnailUrl;
                $product->hover_image      = $hoverUrl;
                $product->image_gallery    = !empty($finalGallery) ? $finalGallery : null;
                $product->combo_products   = json_encode($request->combo_products ?? []);

                $product->save();

                // Sync categories if relationship exists
                if (method_exists($product, 'get_categories')) {
                    $product->get_categories()->sync($request->category_id ?? []);
                }

                // Update combo products
                ProductCombo::where('combo_product_id', $product->id)->delete();
                if (!empty($request->combo_product_id)) {
                    foreach ($request->combo_product_id as $prodId) {
                        ProductCombo::create([
                            'combo_product_id' => $product->id,
                            'product_id' => $prodId,
                            'sale_price' => $request->combo_sale_price[$prodId] ?? 0,
                            'discount_price' => $request->combo_discount_price[$prodId] ?? 0,
                        ]);
                    }
                }
            });

            return redirect()->route('combo-product.index')->with('success', 'Product Combo Updated Successfully');

        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'An error occurred: ' . $e->getMessage())->withInput();
        }
    }


    // ==============================
    // DELETE
    // ==============================
    public function destroy($id)
    {
        $product = Product::findOrFail($id);
        ImageHelper::deleteImage($product->image);
        ImageHelper::deleteImage($product->thumbnail);

        // Delete combo entries
        ProductCombo::where('product_id', $product->id)->delete();

        $product->delete();

        return redirect()->back()->with('success', 'Product Combo Deleted Successfully!');
    }
}
