<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Helpers\ImageHelper;
use App\Models\SaleItem;
use App\Models\PurchaseItem;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeImage;
use App\Models\ProductPackage;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Models\Attribute;
use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use App\Models\Store;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProductController extends Controller
{
    public function __construct()
    {
        $this->paginate_value = 50;
    }

    public function index(Request $request)
    {
        $query = Product::with([
                'get_product_attributes',
                'get_package',
                'get_category',
                'children.get_product_attributes',
                'children.get_category',
                'children.purchaseItems',
            ])
            ->withSum('purchaseItems', 'quantity')
            ->whereNull('combo_products')
            ->whereNull('parent_id')  // Only top-level / parent products
            ->orderBy('id', 'desc');

        // Filter by product type: 0=Single, 1=Variant (has_variant), 2=Group (has children), 3=Package (has_package)
        if ($request->product_type === '0') {
            $query->where('has_variant', 0)->where('has_package', 0)->whereDoesntHave('children'); // Single
        } elseif ($request->product_type === '1') {
            $query->where('has_variant', 1); // Variant (with attributes)
        } elseif ($request->product_type === '2') {
            $query->whereHas('children'); // Group (has child products)
        } elseif ($request->product_type === '3') {
            $query->where('has_package', 1); // Package
        }

        // Filter by store: match parent store_ids OR any child store_ids
        if ($request->filled('store_id')) {
            $storeId = (int) $request->store_id;
            $query->where(function ($q) use ($storeId) {
                $q->whereJsonContains('store_ids', $storeId)
                  ->orWhereJsonContains('store_ids', (string) $storeId)
                  ->orWhereHas('children', function ($cq) use ($storeId) {
                      $cq->whereJsonContains('store_ids', $storeId)
                         ->orWhereJsonContains('store_ids', (string) $storeId);
                  });
            });
        }

        // Search: match parent name OR any child name
        if ($request->has('query') && !empty($request->query)) {
            $searchTerm = $request->query('query');
            $query->where(function ($q) use ($searchTerm) {
                $q->where('name', 'like', '%' . $searchTerm . '%')
                  ->orWhereHas('children', function ($cq) use ($searchTerm) {
                      $cq->where('name', 'like', '%' . $searchTerm . '%');
                  });
            });
        }

        $products = $query->paginate($this->paginate_value)->appends($request->query());
        $settings = DB::table('settings')->where('id', 1)->first();
        $stores   = Store::where('status', 1)->get();

        return view('backEnd.product.index', compact('products', 'settings', 'stores'));
    }

    public function create()
    {
        $units      = DB::table('units')->where('status', 1)->pluck('name', 'id');
        $categories = Category::with('children')->where('status', 1)->get();
        $attributes = Attribute::with('get_items')->where('status', 1)->get();
        $stores     = DB::table('stores')->where('status', 1)->get();

        $products = Product::withoutGlobalScopes()->where('parent_id', null)->whereNull('combo_products')->select('id', 'name')->get();
        return view('backEnd.product.create', compact('units', 'categories', 'attributes', 'products', 'stores'));
    }

    public function skuCheck(Request $request)
    {
        $ignoreId = $request->input('ignore_id');
        $name = trim((string) $request->input('name'));
        $skuInput = trim((string) $request->input('sku'));

        if ($name !== '' || $skuInput !== '') {
            $nameQuery = Product::query();
            if ($ignoreId) {
                $nameQuery->where('id', '!=', $ignoreId);
            }

            $nameExists = $name !== '' && $nameQuery->whereRaw('LOWER(name) = ?', [strtolower($name)])->exists();
            $sku = $skuInput ?: product_sku_base($name);
            $baseSku = $sku;
            $suffix = 2;
            while (Product::where('sku', $sku)
                ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
                ->exists()) {
                $sku = $baseSku . '-' . $suffix++;
            }

            return response()->json([
                'name_exists' => $nameExists,
                'sku_exists' => $skuInput !== '' && $skuInput !== $sku,
                'generated_sku' => $sku,
            ]);
        }

        return response()->json(['name_exists' => false, 'sku_exists' => false, 'generated_sku' => '']);
    }

    public function toggleFreeShipping(Request $request, $id)
    {
        $product = Product::findOrFail($id);
        $product->free_shipping = $request->boolean('free_shipping');
        $product->save();

        return response()->json([
            'success' => true,
            'free_shipping' => (bool) $product->free_shipping,
        ]);
    }

    public function toggleComboShow(Request $request, $id)
    {
        $product = Product::findOrFail($id);
        $product->is_combo_show = $request->boolean('is_combo_show');
        $product->save();

        return response()->json([
            'success' => true,
            'is_combo_show' => (bool) $product->is_combo_show,
        ]);
    }

    public function store(Request $request)
    {
        $hasPackage = $request->boolean('has_package');
        $hasVariantInput = $request->has('attribute') || !empty($request->input('attribute_item_ids'));
        if ($hasPackage && $hasVariantInput) {
            return back()->withInput()->with('error', 'Variant and Package cannot be active at the same time.');
        }

        $validPackages = $this->filterValidPackages($request->input('packages', []));
        if ($hasPackage && empty($validPackages)) {
            return back()->withInput()->with('error', 'Please add at least one package when Package mode is active.');
        }

        // Generate slug
        $slug = Str::slug($request->name);
        $duplicates = Product::where('name', 'like', $request->name . '%')->whereNull('combo_products')->count();

        if ($duplicates > 0) {
            $slug = $slug . '-' . ($duplicates + 1);
        }

        $storeIds = $request->input('store_ids');
        $url          = ImageHelper::uploadImage($request->file('image'), 'uploads', null, 800, 800, true, $storeIds);
        $thumbnailUrl = ImageHelper::uploadImage($request->file('image'), 'uploads', null, 400, 400, true, $storeIds);
        $hoverUrl     = ImageHelper::uploadImage($request->file('hover_image'), 'uploads', null, 800, 800, true, $storeIds);
        $gallery      = ImageHelper::uploadGallery($request->file('image_gallery'), 'uploads', $storeIds, 800, 800);

        // Handle choice attributes
        $choice_options = [];
        if ($request->has('attribute')) {
            foreach ($request->attribute as $key => $no) {
                $item['attribute_id'] = $key;
                $data = [];
                foreach ($request->attribute[$key] as $eachValue) {
                    $name = DB::table('attribute_items')->where('id', $eachValue)->select('name')->first();
                    $data[$eachValue] = $name->name;
                }
                $item['values'] = $data;
                $choice_options[] = $item;
            }
        }

        $categoryIds = $request->filled('category_ids') ? (array) $request->input('category_ids') : ($request->filled('category_id') ? [(string)$request->category_id] : null);
        $relatedProductIds = $request->filled('related_products') ? array_values(array_map('intval', (array) $request->input('related_products'))) : null;
        $sku = trim((string) $request->input('sku'));
        if ($sku === '') {
            $sku = product_sku_base($request->name);
            $baseSku = $sku;
            $suffix = 2;
            while (Product::where('sku', $sku)->exists()) {
                $sku = $baseSku . '-' . $suffix++;
            }
        }
        $productTag = is_array($request->input('product_tag'))
            ? implode(', ', array_filter(array_map('trim', $request->input('product_tag'))))
            : trim((string) $request->input('product_tag'));

        // Insert product
        $input = array_merge($request->all(), [
            'slug'             => $slug,
            'description'      => ImageHelper::processDescriptionImages($request->input('description'), 'uploads/description'),
            'image'            => $url,
            'thumbnail'        => $thumbnailUrl,
            'hover_image'      => $hoverUrl,
            'image_gallery'    => !empty($gallery) ? $gallery : null,
            'choice_attributes'=> $hasPackage ? json_encode([]) : json_encode($choice_options, JSON_UNESCAPED_UNICODE),
            'has_variant'      => (!$hasPackage && $request->has('attribute')) ? 1 : 0,
            'has_package'      => $hasPackage ? 1 : 0,
            'expire_date'      => $request->filled('expire_date') ? Carbon::parse($request['expire_date'])->format('Y-m-d') : null,
            'parent_id'        => $request->parent_id == false ? null : $request->parent_id,
            'store_ids'        => !empty($storeIds) ? array_values($storeIds) : null,
            'category_ids'     => !empty($categoryIds) ? array_values($categoryIds) : null,
            'related_products' => !empty($relatedProductIds) ? $relatedProductIds : null,
            'position'         => (int) $request->input('position', 0),
            'delivery_text'    => $request->delivery_text,
            'product_tag'      => $productTag,
            'sku'              => $sku,
        ]);

        $prod = Product::create($input);

        if ($hasPackage) {
            $this->syncProductPackages($prod, $validPackages);
        } else {
            // Insert product attributes (variants)
            if ($request->attribute_item_ids) {
                foreach ($request->attribute_item_ids as $key => $item) {
                    ProductAttribute::create([
                        'product_id'              => $prod->id,
                        'attribute_item_ids'      => $item,
                        'variant_sku'             => $request->variant_sku[$key],
                        'variant_price'           => $request->variant_price[$key],
                        'variant_wholesale_price' => $request->variant_wholesale_price[$key] ?? null,
                    ]);
                }
            }

            // Save Attribute Images (e.g. Color Images)
            $attributeImageFiles = $request->file('attribute_images');
            if (!empty($attributeImageFiles) && is_array($attributeImageFiles)) {
                foreach ($attributeImageFiles as $attrId => $items) {
                    if (!is_array($items)) continue;
                    foreach ($items as $itemId => $file) {
                        if ($file && $file instanceof \Illuminate\Http\UploadedFile && $file->isValid()) {
                            $imgUrl = ImageHelper::uploadImage($file, 'uploads', null, null, null, true, $storeIds);
                            if ($imgUrl) {
                                ProductAttributeImage::create([
                                    'product_id'        => $prod->id,
                                    'attribute_id'      => $attrId,
                                    'attribute_item_id' => $itemId,
                                    'image'             => $imgUrl,
                                ]);
                            }
                        }
                    }
                }
            }
        }

        return redirect()->route('product.index')->with('success', 'Product Added Successfully');
    }

    public function edit($id)
    {
        $units      = DB::table('units')->where('status', 1)->pluck('name', 'id');
        $categories = Category::with('children')->where('status', 1)->get();
        $attributes = Attribute::with('get_items')->where('status', 1)->get();
        $stores     = DB::table('stores')->where('status', 1)->get();

        $products = Product::withoutGlobalScopes()->where('parent_id', null)->whereNull('combo_products')->select('id', 'name')->get();
        $product  = Product::with(['get_product_attributes', 'attributeImages', 'get_package'])->find($id);

        return view('backEnd.product.edit', compact('units', 'categories', 'attributes', 'product', 'products', 'stores'));
    }

    public function update(Request $request, $id)
    {
        $hasPackage = $request->boolean('has_package');
        $hasVariantInput = $request->has('attribute') || !empty($request->input('attribute_item_ids'));
        if ($hasPackage && $hasVariantInput) {
            return back()->withInput()->with('error', 'Variant and Package cannot be active at the same time.');
        }

        $validPackages = $this->filterValidPackages($request->input('packages', []));
        if ($hasPackage && empty($validPackages)) {
            return back()->withInput()->with('error', 'Please add at least one package when Package mode is active.');
        }

        $product = Product::findOrFail($id);
        $storeIds = $request->input('store_ids');

        // ------------------------
        // 1️⃣ Handle slug
        // ------------------------
        if ($request->old_name != $request->name) {
            $slug = Str::slug($request->name);
            $duplicates = Product::where('name', 'like', $request->name . '%')
                ->where('id', '!=', $id)
                ->count();
            if ($duplicates > 0) {
                $slug .= '-' . ($duplicates + 1);
            }
        } else {
            $slug = $request->old_slug;
        }

        // ------------------------
        // 2️⃣ Handle image upload
        // ------------------------
        $url          = $request->old_image;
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

        $hoverUrl = $request->old_hover_image;
        if ($request->boolean('remove_hover_image')) {
            ImageHelper::deleteImage($hoverUrl);
            $hoverUrl = null;
        }
        if ($request->hasFile('hover_image')) {
            $hoverUrl = ImageHelper::uploadImage($request->file('hover_image'), 'uploads', $hoverUrl, 800, 800, true, $storeIds);
        } elseif ($hoverUrl && $storeIds) {
            ImageHelper::sendImageToStoreWebsites($hoverUrl, $storeIds);
        }

        // ------------------------
        // 2️⃣.1 Handle image gallery
        // ------------------------
        $existingGallery = $request->input('existing_gallery', []);
        if (is_string($existingGallery)) {
            $existingGallery = json_decode($existingGallery, true) ?? [];
        }
        if (!is_array($existingGallery)) {
            $existingGallery = [];
        }

        $newGallery = ImageHelper::uploadGallery($request->file('image_gallery'), 'uploads', $storeIds, 800, 800);
        $finalGallery = array_values(array_merge($existingGallery, $newGallery));

        $removedImages = array_diff($this->normalizeImageList($product->image_gallery), $finalGallery);
        ImageHelper::deleteImage($removedImages);

        if (!empty($existingGallery) && $storeIds) {
            ImageHelper::sendImageToStoreWebsites($existingGallery, $storeIds);
        }

        // ------------------------
        // 3️⃣ Handle choice attributes
        // ------------------------
        $choice_options = [];
        if ($request->has('attribute')) {
            foreach ($request->attribute as $attribute_id => $values) {
                $data = [];
                foreach ($values as $value_id) {
                    $name = DB::table('attribute_items')->where('id', $value_id)->value('name');
                    $data[$value_id] = $name;
                }
                $choice_options[] = [
                    'attribute_id' => $attribute_id,
                    'values' => $data,
                ];
            }
        }

        $categoryIds = $request->filled('category_ids') ? (array) $request->input('category_ids') : ($request->filled('category_id') ? [(string)$request->category_id] : null);
        $relatedProductIds = $request->filled('related_products') ? array_values(array_map('intval', (array) $request->input('related_products'))) : null;
        $productTag = is_array($request->input('product_tag'))
            ? implode(', ', array_filter(array_map('trim', $request->input('product_tag'))))
            : trim((string) $request->input('product_tag'));
        $sku = trim((string) $request->input('sku'));
        if ($request->old_name != $request->name) {
            $sku = product_sku_base($request->name);
            $baseSku = $sku;
            $suffix = 2;
            while (Product::where('sku', $sku)->where('id', '!=', $id)->exists()) {
                $sku = $baseSku . '-' . $suffix++;
            }
        }

        // ------------------------
        // 4️⃣ Prepare merged input for update
        // ------------------------
        $input = array_merge($request->all(), [
            'slug'             => $slug,
            'description'      => ImageHelper::processDescriptionImages($request->input('description'), 'uploads/description'),
            'image'            => $url,
            'thumbnail'        => $thumbnailUrl,
            'hover_image'      => $hoverUrl,
            'image_gallery'    => !empty($finalGallery) ? $finalGallery : null,
            'choice_attributes'=> $hasPackage ? json_encode([]) : json_encode($choice_options, JSON_UNESCAPED_UNICODE),
            'expire_date'      => $request->filled('expire_date')
                ? Carbon::parse($request->expire_date)->format('Y-m-d')
                : null,
            'parent_id'  => $request->parent_id == false ? null : $request->parent_id,
            'has_variant'=> (!$hasPackage && $request->has('attribute')) ? 1 : 0,
            'has_package'=> $hasPackage ? 1 : 0,
            'store_ids'  => !empty($storeIds) ? array_values($storeIds) : null,
            'category_ids'     => !empty($categoryIds) ? array_values($categoryIds) : null,
            'related_products' => !empty($relatedProductIds) ? $relatedProductIds : null,
            'position'         => (int) $request->input('position', 0),
            'delivery_text'    => $request->delivery_text,
            'product_tag'      => $productTag,
            'sku'              => $sku,
        ]);

        $product->update($input);

        if ($hasPackage) {
            // Package mode is active: remove any variants/attribute images and sync packages
            ProductAttribute::where('product_id', $id)->delete();
            $existingAttrImages = ProductAttributeImage::where('product_id', $id)->get();
            foreach ($existingAttrImages as $existingImg) {
                ImageHelper::deleteImage($existingImg->image);
                $existingImg->delete();
            }

            $this->syncProductPackages($product, $validPackages);
        } else {
            // Variant or single mode: remove any packages
            ProductPackage::where('product_id', $id)->delete();

            // ------------------------
            // 6️⃣ Update variants
            // ------------------------
            $savedVariantIds = [];
            $variantIds = $request->input('variant_id', []);
            $itemIds = $request->input('attribute_item_ids', []);
            $skus = $request->input('variant_sku', []);
            $codes = $request->input('variant_code', []);
            $prices = $request->input('variant_price', []);
            $wholesalePrices = $request->input('variant_wholesale_price', []);

            foreach ($itemIds as $i => $itemId) {
                $variant = ProductAttribute::where('product_id', $id)
                    ->find($variantIds[$i] ?? null);

                $data = [
                    'attribute_item_ids' => $itemId,
                    'variant_sku' => $skus[$i] ?? null,
                    'variant_price' => $prices[$i] ?? 0,
                    'variant_wholesale_price' => $wholesalePrices[$i] ?? null,
                ];
                if (!empty(trim((string) ($codes[$i] ?? '')))) {
                    $data['variant_code'] = trim($codes[$i]);
                }

                $variant = $variant ?: new ProductAttribute(['product_id' => $id]);
                $variant->fill($data)->save();
                $savedVariantIds[] = $variant->id;
            }

            $variants = ProductAttribute::where('product_id', $id);
            if ($savedVariantIds) {
                $variants->whereNotIn('id', $savedVariantIds);
            }
            $variants->delete();

            // ------------------------
            // 7️⃣ Update Attribute Images (ProductAttributeImage)
            // ------------------------
            $assignedItemIds = [];
            if ($request->has('attribute')) {
                foreach ($request->attribute as $attrId => $itemIds) {
                    foreach ((array) $itemIds as $itemId) {
                        $assignedItemIds[] = (int) $itemId;
                    }
                }
            }

            // Delete images for items that are no longer assigned
            $existingAttrImages = ProductAttributeImage::where('product_id', $id)->get();
            foreach ($existingAttrImages as $existingImg) {
                if (!in_array((int)$existingImg->attribute_item_id, $assignedItemIds, true)) {
                    ImageHelper::deleteImage($existingImg->image);
                    $existingImg->delete();
                }
            }

            // Handle user-requested image removals
            if ($request->has('remove_attr_image')) {
                foreach ($request->remove_attr_image as $attrId => $items) {
                    foreach ($items as $itemId => $val) {
                        if ($val) {
                            $rec = ProductAttributeImage::where('product_id', $id)
                                ->where('attribute_id', $attrId)
                                ->where('attribute_item_id', $itemId)
                                ->first();
                            if ($rec) {
                                ImageHelper::deleteImage($rec->image);
                                $rec->delete();
                            }
                        }
                    }
                }
            }

            // Upload and save new attribute images
            $attributeImageFiles = $request->file('attribute_images');
            if (!empty($attributeImageFiles) && is_array($attributeImageFiles)) {
                foreach ($attributeImageFiles as $attrId => $items) {
                    if (!is_array($items)) continue;
                    foreach ($items as $itemId => $file) {
                        if ($file && $file instanceof \Illuminate\Http\UploadedFile && $file->isValid()) {
                            $rec = ProductAttributeImage::where('product_id', $id)
                                ->where('attribute_id', $attrId)
                                ->where('attribute_item_id', $itemId)
                                ->first();
                            $existingImgUrl = $rec ? $rec->image : null;
                            $uploadedUrl = ImageHelper::uploadImage($file, 'uploads', $existingImgUrl, null, null, true, $storeIds);

                            if ($uploadedUrl) {
                                ProductAttributeImage::updateOrCreate(
                                    [
                                        'product_id'        => $id,
                                        'attribute_id'      => $attrId,
                                        'attribute_item_id' => $itemId,
                                    ],
                                    [
                                        'image' => $uploadedUrl,
                                    ]
                                );
                            }
                        }
                    }
                }
            }
        }

        $redirectParams = [];
        if ($request->filled('redirect_query')) {
            parse_str($request->input('redirect_query'), $redirectParams);
        } elseif (!empty($request->query())) {
            $redirectParams = $request->query();
        }

        $redirectUrl = !empty($redirectParams) ? route('product.index', $redirectParams) : route('product.index');

        return redirect()->to($redirectUrl)->with('success', 'Product updated successfully.');
    }

    public function ajaxGetAttributes(Request $request)
    {
        $data['attributes'] = Attribute::with('get_items')->find($request->id);

        if ($data['attributes']) {
            return view('backEnd.product.partials.attributes', compact('data'))->render();
        } else {
            return null;
        }
    }

    public function ajaxGetCombinedAttributes(Request $request)
    {
        $product_id = $request->id;
        $arrays = $request->attribute;

        if (!$arrays) return null;

        $allValueIds = collect($arrays)->flatten()->unique()->toArray();
        $valueNames = DB::table('attribute_items')->whereIn('id', $allValueIds)->pluck('name', 'id');

        $result = [[]];
        foreach ($arrays as $property => $property_values) {
            $tmp = [];
            foreach ($result as $result_item) {
                foreach ($property_values as $property_value) {
                    $tmp[] = array_merge($result_item, [$property => $property_value]);
                }
            }
            $result = $tmp;
        }

        return view('backEnd.product.partials.generate_combination', [
            'product_id'           => $product_id,
            'combinations'         => $result,
            'base_price'           => $request->v_price ?? 0,
            'base_wholesale_price' => $request->v_wholesale_price ?? null,
            'm_sku'                => $request->m_sku,
            'valueNames'           => $valueNames,
        ]);
    }

    public function sync()
    {
        $stores = Store::where('status', 1)->get();

        if (count($stores) > 0) {
            foreach ($stores as $store) {
                $url = $store->base_url . $store->ep_products;

                $curl = curl_init();

                curl_setopt_array($curl, [
                    CURLOPT_URL => $url,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_ENCODING => '',
                    CURLOPT_MAXREDIRS => 10,
                    CURLOPT_TIMEOUT => 0,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                    CURLOPT_CUSTOMREQUEST => 'GET',
                ]);

                $response = curl_exec($curl);

                curl_close($curl);

                $products = json_decode($response);

                $arr = [];
                $allProducts = Product::where('store_id', $store->id)->pluck('p_id')->toArray();

                if ($products) {
                    if (count($products) > 0) {
                        //check if not in array and insert hospital area
                        foreach ($products as $product) {
                            array_push($arr, $product->id);

                            if (!in_array($product->id, $allProducts)) {
                                $data = [
                                    'store_id' => $store->id,
                                    'p_id' => $product->id,
                                    'name' => $product->name,
                                    'slug' => $product->slug,
                                    'sku' => $product->sku,
                                    'description' => $product->description,
                                    'image' => $product->image,
                                    'regular_price' => $product->price,
                                    'sale_price' => $product->sale_price,
                                    'status' => $product->status,
                                ];
                                $product = Product::create($data);
                            } else {
                                $cat = Product::where('p_id', $product->id)->first();

                                $data = [
                                    'store_id' => $store->id,
                                    'p_id' => $product->id,
                                    'name' => $product->name,
                                    'description' => $product->description,
                                    'image' => $product->image,
                                    'regular_price' => $product->price,
                                    'sale_price' => $product->sale_price,
                                    'status' => $product->status,
                                ];

                                $cat->update($data);
                            }
                        }

                        //check if not in array and delete hospital area
                        foreach ($allProducts as $item) {
                            if (!in_array($item, $arr)) {
                                Product::where('p_id', $item)->delete();
                            }
                        }
                    }
                }
            }

            return redirect()
                ->back()
                ->with('success', 'Product Sync Successfully');
        }
    }

    public function delete($id)
    {
        $find_ids = SaleItem::where('product_id', $id)->first();
        if ($find_ids) {
            return back()->with('error', 'This Product Exist in Sale!');
        } else {
            $product = Product::with(['get_product_attributes', 'attributeImages'])->findOrFail($id);
            ImageHelper::deleteImage($product->image);
            ImageHelper::deleteImage($product->thumbnail);
            ImageHelper::deleteImage($product->hover_image);
            ImageHelper::deleteImage($this->normalizeImageList($product->image_gallery));
            if ($product->attributeImages) {
                foreach ($product->attributeImages as $attrImg) {
                    ImageHelper::deleteImage($attrImg->image);
                    $attrImg->delete();
                }
            }
            ProductPackage::where('product_id', $id)->delete();
            $product->delete();

            return back()->with('success', 'Product Deleted Successfully');
        }
    }

    public function labelPrintIndex(Request $request)
    {
        $prd = Product::where('status', 1)->get();
        $products = [];
        foreach ($prd as $key => $product) {
            if ($product->has_variant == 1) {
                $product_attr = DB::table('product_attributes')->where('product_id', $product->id)->get();
                foreach ($product_attr as $item) {
                    $sku = $item->variant_sku;
                    $products[] = [
                        'id' => $product->id,
                        'name' => $product->name . '- ' . '(' . $sku . ')',
                        'sku' => $sku,
                        'available_stock' => \App\Services\StockService::getAvailableStock(
                            (int) $item->product_id,
                            $item->variant_sku,
                            null,
                            $item->variant_code
                        ),
                    ];
                }
            } else {
                $products[] = [
                    'id' => $product->id,
                    'name' => $product->name . '- ' . '(' . $product->sku . ')',
                    'sku' => $product->sku,
                    'available_stock' => \App\Services\StockService::getTotalStock((int) $product->id),
                ];
            }
        }
        $data['products'] = $products;
        return view('backEnd.product.label_print.create', compact('data'));
    }

    public function labelPrint(Request $request)
    {
        $sku = $request->sku;
        $data['product'] = Product::with('get_product_attributes')->where('sku', $request->sku)->orWhereHas('get_product_attributes', function ($q) use ($sku) {
            $q->where('variant_sku', $sku);
        })->first();
        $data['number_of_labels'] = $request->number_of_labels;

        return view('backEnd.product.label_print.print', compact('data', 'sku'))->render();
    }

    public function uploadDescriptionImage(Request $request)
    {
        $request->validate([
            'image' => 'required|image|mimes:jpg,jpeg,png,gif,webp|max:5120',
        ]);

        $path = ImageHelper::uploadImage($request->file('image'), 'uploads/description', null, null, null, true);

        if (!$path) {
            return response()->json(['error' => 'Image upload failed.'], 422);
        }

        return response()->json([
            'url' => '/' . ltrim($path, '/'),
        ]);
    }

    private function normalizeImageList($images): array
    {
        if (is_string($images)) {
            $images = json_decode($images, true) ?: [$images];
        }

        return array_values(array_filter((array) $images));
    }

    private function filterValidPackages($packages): array
    {
        if (!is_array($packages)) {
            return [];
        }

        return array_values(array_filter($packages, function ($pkg) {
            return is_array($pkg) && trim((string) ($pkg['package_name'] ?? '')) !== '';
        }));
    }

    private function syncProductPackages(Product $product, array $packages): void
    {
        $savedIds = [];

        foreach ($packages as $pkg) {
            $package = !empty($pkg['id'])
                ? ProductPackage::where('product_id', $product->id)->find($pkg['id'])
                : null;

            $data = [
                'package_name'      => trim((string) ($pkg['package_name'] ?? '')),
                'discount_text'     => isset($pkg['discount_text']) && trim((string) $pkg['discount_text']) !== ''
                    ? trim((string) $pkg['discount_text'])
                    : null,
                'pkg_regular_price' => isset($pkg['pkg_regular_price']) && $pkg['pkg_regular_price'] !== ''
                    ? (float) $pkg['pkg_regular_price']
                    : null,
                'pkg_sale_price'    => (float) ($pkg['pkg_sale_price'] ?? 0),
                'pkg_stock_out'     => max(1, (int) ($pkg['pkg_stock_out'] ?? 1)),
            ];

            $package = $package ?: new ProductPackage(['product_id' => $product->id]);
            $package->fill($data)->save();
            $savedIds[] = $package->id;
        }

        $query = ProductPackage::where('product_id', $product->id);
        if (!empty($savedIds)) {
            $query->whereNotIn('id', $savedIds);
        }
        $query->delete();
    }

    private function deleteUploadedFile(?string $path): void
    {
        ImageHelper::deleteImage($path);
    }
}
