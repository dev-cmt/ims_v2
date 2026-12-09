<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/
Route::post('/v1/incomplete-order/create', [API\SaleController::class, 'incompleteOrder']);

Route::post('/v1/sale/create', [API\SaleController::class, 'store']);
Route::post('/v1/sale/update', [API\SaleController::class, 'update']);
Route::get('/v1/sale/status', [API\SaleController::class, 'status']);
Route::get('/v1/sale/delete', [API\SaleController::class, 'delete']);

/*
|--------------------------------------------------------------------------
| App API Routes  –  Store-Wise Data / Products / Categories / Sliders / Suppliers
|--------------------------------------------------------------------------
*/
Route::prefix('v1/app')->group(function () {
    // Store-wise data
    Route::get('/store/{store_id}',       [API\AppController::class, 'storeData']);

    // Products filtered by store
    Route::get('/products/{store_id}',    [API\AppController::class, 'products']);
    Route::get('/product-description/{product_id}',[API\AppController::class, 'productDescription']);

    // Categories filtered by store
    Route::get('/categories/{store_id}',  [API\AppController::class, 'categories']);

    // Sliders filtered by store
    Route::get('/sliders/{store_id}',     [API\AppController::class, 'sliders']);

    // Review Ratings filtered by store
    Route::get('/reviews/{store_id}',     [API\AppController::class, 'reviews']);

    // Shipping Methods (store-filtered or global)
    Route::get('/shipping-methods/{store_id?}', [API\AppController::class, 'shippingMethods']);

    // Pages (store-filtered & global)
    Route::get('/pages/{store_id}',             [API\AppController::class, 'pages']);
    Route::get('/page/{store_id}/{slug}',       [API\AppController::class, 'page']);
});

Route::post('/v1/incomplete/create', [API\OrderController::class, 'incompleteOrder']);
Route::post('/v1/order/create', [API\OrderController::class, 'orderStore']);
Route::post('/v1/review/create', [API\OrderController::class, 'reviewStore']);



/*
|--------------------------------------------------------------------------
| Product Image API Routes  –  Product Images / Product Image Upload
|--------------------------------------------------------------------------
*/
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Http;
use App\Models\Product;
use App\Helpers\ImageHelper;
use App\Models\Attribute;
use App\Models\AttributeItem;
use App\Models\ProductAttribute;
use App\Models\Category;

Route::get('/get-products', function () {
    try {
        $getProduct = Http::withoutVerifying()->timeout(60)->get('https://othorbd.com/api/products');

        if (!$getProduct->successful()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to fetch products from external API (HTTP ' . $getProduct->status() . ')'
            ], 500);
        }

        $products = $getProduct->json();
        if (is_string($products)) {
            $products = json_decode($products, true);
        }
        $items = is_array($products) ? ($products['data'] ?? $products) : (json_decode($getProduct->body(), true)['data'] ?? json_decode($getProduct->body(), true) ?? []);

        if (!is_array($items)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Invalid products data format received from API'
            ], 400);
        }

        $processedCount = 0;

        /* ================= CATEGORIES ================= */
        foreach ($items as $item) {
            if (empty($item['categories']) || !is_array($item['categories'])) continue;

            foreach ($item['categories'] as $cat) {
                if (empty($cat['id']) || empty($cat['name'])) continue;

                $catData = [
                    'parent_id'  => $cat['parent_id'] ?? null,
                    'store_ids'  => ["1"],
                    'name'       => $cat['name'],
                    'slug'       => $cat['slug'] ?? Str::slug($cat['name']),
                    'status'     => $cat['status'] ?? 1,
                    'is_menu'    => $cat['is_menu'] ?? $cat['is_mobile_menu'] ?? 0,
                ];

                $existing = Category::find($cat['id']);
                if ($existing) {
                    $existing->update($catData);
                } else {
                    $catData['id'] = $cat['id'];
                    Category::create($catData);
                }
            }
        }

        /* ================= PRODUCTS =================  */
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }

            // Determine SKU
            $parentSku = strtolower(trim($item['sku'] ?? ''));
            if (empty($parentSku) && !empty($item['name'])) {
                $parentSku = function_exists('product_sku_base') ? product_sku_base($item['name']) : Str::slug($item['name']);
            }

            if (empty($parentSku)) {
                continue;
            }

            $regularPrice = isset($item['price']) ? (float)$item['price'] : 0;
            $salePrice    = isset($item['sale_price']) && $item['sale_price'] > 0 ? (float)$item['sale_price'] : $regularPrice;
            $productCost  = isset($item['product_cost']) && $item['product_cost'] > 0 ? (float)$item['product_cost'] : ($salePrice * 0.75);
            $hasVariant   = !empty($item['has_variant']) ? 1 : 0;

            /* ---------- PRODUCT (SAFE UPDATE OR CREATE) ---------- */
            $productCreateData = [
                'store_ids'     => ["1"],
                'category_ids'  => !empty($item['category_ids']) ? array_map('intval', (array)$item['category_ids']) : null,
                'name'          => $item['name'] ?? $parentSku,
                'slug'          => $item['slug'] ?? Str::slug($item['name'] ?? $parentSku),
                'description'   => $item['description'] ?? null,
                'image'         => $item['image'] ?? $item['thumb'] ?? null,
                'image_gallery' => $item['gallery_images'] ?? null,
                'has_variant'   => $hasVariant,
                'product_cost'  => $productCost,
                'regular_price' => $regularPrice,
                'sale_price'    => $salePrice,
                'total_stock'   => $item['stock'] ?? 0,
                'stock_out'     => $item['stock_out'] ?? 1,
                'delivery_text' => $item['delivery_text'] ?? null,
                'related_products'=> $item['related_products'] ?? null,
                'combo_products'=> $item['combo_products'] ?? null,
                'status'        => $item['status'] ?? 1,
            ];

            if (!empty($item['id'])) {
                $productCreateData['id'] = $item['id'];
            }

            $prod = Product::firstOrCreate(
                ['sku' => $parentSku],
                $productCreateData
            );

            // Update basic fields if product already existed
            if (!$prod->wasRecentlyCreated) {
                $prod->update([
                    'name'          => $item['name'] ?? $prod->name,
                    'slug'          => $item['slug'] ?? $prod->slug,
                    'description'   => $item['description'] ?? $prod->description,
                    'image'         => $item['thumb'] ?? $item['image'] ?? $item['product_image'] ?? $prod->image,
                    'has_variant'   => $hasVariant,
                    'product_cost'  => $productCost,
                    'regular_price' => $regularPrice,
                    'sale_price'    => $salePrice,
                    'total_stock'   => $item['stock'] ?? $prod->total_stock,
                    'stock_out'     => $item['stock_out'] ?? $prod->stock_out,
                    'status'        => $item['status'] ?? $prod->status,
                ]);
            }

            /* ---------- ATTRIBUTES & CHOICE ATTRIBUTES ---------- */
            $choiceAttributes = [];
            $itemNameToId     = [];
            $itemNameById = [];

            if (!empty($item['attributes']) && is_array($item['attributes'])) {
                foreach ($item['attributes'] as $attrName => $attrValues) {
                    $attrName = trim($attrName);
                    if (empty($attrName)) continue;

                    $attribute = Attribute::firstOrCreate(['name' => $attrName]);

                    $valuesArray = is_array($attrValues) ? $attrValues : [$attrValues];
                    foreach ($valuesArray as $valName) {
                        $valName = trim((string)$valName);
                        if ($valName === '') continue;

                        $attributeItem = AttributeItem::firstOrCreate([
                            'attribute_id' => $attribute->id,
                            'name'         => $valName
                        ]);

                        $choiceAttributes[$attribute->id][$attributeItem->id] = $valName;
                        $itemNameToId[strtolower($valName)] = (string)$attributeItem->id;
                        $itemNameById[(string)$attributeItem->id] = $valName;
                    }
                }

                // Format choice_attributes to DB structure: [{"attribute_id": "1", "values": {"1": "M", "2": "L"}}]
                $formattedChoiceAttributes = [];
                foreach ($choiceAttributes as $attrId => $values) {
                    $stringValues = [];
                    foreach ($values as $valId => $valName) {
                        $stringValues[(string)$valId] = $valName;
                    }
                    $formattedChoiceAttributes[] = [
                        'attribute_id' => (string)$attrId,
                        'values'       => $stringValues,
                    ];
                }

                $prod->update([
                    'choice_attributes' => json_encode($formattedChoiceAttributes, JSON_UNESCAPED_UNICODE),
                    'has_variant'       => 1,
                ]);
            }

            /* ---------- VARIANTS ---------- */
            if (!empty($item['variants']) && is_array($item['variants'])) {
                foreach ($item['variants'] as $v) {
                    $variantSku = strtolower(trim($v['sku'] ?? ''));

                    $variantPrice = isset($v['price']) && $v['price'] > 0 ? (float)$v['price'] : $salePrice;
                    $variantPurchaseCost = isset($v['purchase_cost']) && $v['purchase_cost'] > 0
                        ? (float)$v['purchase_cost']
                        : ($variantPrice * 0.75);
                    $variantStock = isset($v['stock']) && $v['stock'] !== null ? (int)$v['stock'] : 0;

                    // Match attribute item IDs for this variant
                    $variantAttrIds = [];
                    $variantRaw     = trim((string)($v['variant'] ?? ''));

                    if (!empty($variantRaw)) {
                        $tokens = preg_split('/[\/,\-_|]+/', $variantRaw, -1, PREG_SPLIT_NO_EMPTY);
                        foreach ($tokens as $token) {
                            $cleanToken = strtolower(trim($token));
                            if (isset($itemNameToId[$cleanToken])) {
                                $variantAttrIds[] = $itemNameToId[$cleanToken];
                            }
                        }

                        if (empty($variantAttrIds)) {
                            $lowerVariant = strtolower($variantRaw);
                            if (isset($itemNameToId[$lowerVariant])) {
                                $variantAttrIds[] = $itemNameToId[$lowerVariant];
                            } else {
                                foreach ($itemNameToId as $nameLower => $itemId) {
                                    if (str_contains($lowerVariant, $nameLower)) {
                                        $variantAttrIds[] = $itemId;
                                    }
                                }
                            }
                        }
                    }

                    // Fallback to match from variant SKU suffix
                    if (empty($variantAttrIds) && !empty($variantSku)) {
                        $skuSuffix = str_replace($parentSku, '', $variantSku);
                        $tokens = preg_split('/[\/,\-_|]+/', $skuSuffix, -1, PREG_SPLIT_NO_EMPTY);
                        foreach ($tokens as $token) {
                            $cleanToken = strtolower(trim($token));
                            if (isset($itemNameToId[$cleanToken])) {
                                $variantAttrIds[] = $itemNameToId[$cleanToken];
                            }
                        }
                    }

                    $variantAttrIds = array_values(array_unique($variantAttrIds));
                    sort($variantAttrIds);
                    $attrItemIdsJson = !empty($variantAttrIds) ? json_encode(array_map('strval', $variantAttrIds)) : null;

                    if (empty($variantSku) && !empty($variantAttrIds)) {
                        $variantNames = array_map(
                            fn ($itemId) => strtolower(str_replace(' ', '_', $itemNameById[$itemId] ?? 'unknown')),
                            $variantAttrIds
                        );
                        $variantSku = $parentSku . '-' . implode('-', $variantNames);
                    }
                    if (empty($variantSku)) {
                        $variantSku = $parentSku . '-' . strtolower(trim($v['variant'] ?? ''));
                    }

                    // Query existing variant
                    $variantQuery = ProductAttribute::where('product_id', $prod->id);
                    if ($attrItemIdsJson) {
                        $variantQuery->whereRaw('BINARY attribute_item_ids = ?', [$attrItemIdsJson]);
                    } else {
                        $variantQuery->where('variant_sku', $variantSku);
                    }
                    $variantModel = $variantQuery->first();

                    if ($variantModel) {
                        $variantModel->update([
                            'variant_sku'           => $variantSku,
                            'attribute_item_ids'    => $attrItemIdsJson ?: $variantModel->attribute_item_ids,
                            'variant_purchase_cost' => $variantPurchaseCost,
                            'variant_price'         => $variantPrice,
                            'variant_stock'         => $variantStock,
                        ]);
                    } else {
                        ProductAttribute::create([
                            'product_id'            => $prod->id,
                            'attribute_item_ids'    => $attrItemIdsJson,
                            'variant_sku'           => $variantSku,
                            'variant_purchase_cost' => $variantPurchaseCost,
                            'variant_price'         => $variantPrice,
                            'variant_stock'         => $variantStock,
                        ]);
                    }
                }
            }

            $processedCount++;
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Products imported successfully.',
            'count'   => $processedCount
        ]);
    } catch (\Throwable $e) {
        return response()->json([
            'status'  => 'error',
            'message' => $e->getMessage()
        ], 500);
    }
});

Route::get('/img-download', function () {
    $processed = 0;
    $failed = 0;

    Product::where(function ($query) {
        $query->whereNotNull('image')->orWhereNotNull('image_gallery');
    })->chunkById(100, function ($products) use (&$processed, &$failed) {
        foreach ($products as $product) {
            try {
                $changes = [];

                if (is_string($product->image) && trim($product->image) !== '') {
                    $imageUrl = trim($product->image);
                    $downloadedRelativePath = uploadProductImage($imageUrl);

                    if ($downloadedRelativePath) {
                        $changes['image'] = $downloadedRelativePath;
                        ImageHelper::sendImageToStoreWebsites(
                            public_path($downloadedRelativePath),
                            $product->store_ids
                        );
                        $processed++;
                    } else {
                        $failed++;
                    }
                }

                $gallery = is_array($product->image_gallery)
                    ? $product->image_gallery
                    : (json_decode($product->image_gallery ?? '[]', true) ?: []);
                $downloadedGallery = [];

                foreach ($gallery as $galleryImage) {
                    if (!is_string($galleryImage) || trim($galleryImage) === '') {
                        continue;
                    }

                    $galleryImage = trim($galleryImage);
                    $downloadedGalleryImage = uploadProductImage($galleryImage);
                    $downloadedGallery[] = $downloadedGalleryImage ?: $galleryImage;

                    if ($downloadedGalleryImage) {
                        ImageHelper::sendImageToStoreWebsites(
                            public_path($downloadedGalleryImage),
                            $product->store_ids
                        );
                        $processed++;
                    } else {
                        $failed++;
                    }
                }

                if (!empty($gallery)) {
                    $changes['image_gallery'] = $downloadedGallery;
                }

                if (!empty($changes)) {
                    $product->update($changes);
                }
            } catch (\Throwable $e) {
                $failed++;
                logger()->error('Product image migration failed.', [
                    'product_id' => $product->getKey(),
                    'error' => $e->getMessage(),
                ]);
            }
        }
    });

    return response()->json([
        'message' => 'Images processed and updated successfully.',
        'processed' => $processed,
        'failed' => $failed,
    ]);
});

if (!function_exists('uploadProductImage')) {
    /**
     * Download image from URL or relative path and save to local public directory.
     *
     * @param string $imageUrl
     * @param string|null $oldImageUrl
     * @return string|null Returns the relative path on success (e.g., "uploads/file.jpg"), or null on failure.
     */
    function uploadProductImage(string $imageUrl, ?string $oldImageUrl = null): ?string
    {
        $url = trim($imageUrl);
        $oldImageUrl = trim($oldImageUrl ?? '');

        try {
            // Extract path component (handles full URLs and relative paths)
            $parsedPath = parse_url($url, PHP_URL_PATH) ?? $url;
            $relativePath = ltrim($parsedPath, '/');

            // Strip leading "public/" if present in the URL path
            if (str_starts_with($relativePath, 'public/')) {
                $relativePath = substr($relativePath, 7);
            }

            if (empty($relativePath)) {
                return null;
            }

            // Target file path inside public folder
            $localFilePath = public_path($relativePath);

            // Cleanup closure for old image
            $removeOldImage = function () use ($oldImageUrl, $localFilePath): void {
                if (!$oldImageUrl) {
                    return;
                }

                $oldPath = ltrim(parse_url($oldImageUrl, PHP_URL_PATH) ?: $oldImageUrl, '/');
                if (str_starts_with($oldPath, 'public/')) {
                    $oldPath = substr($oldPath, 7);
                }

                $oldFile = realpath(public_path($oldPath));
                $publicRoot = realpath(public_path());
                $publicPrefix = $publicRoot ? rtrim($publicRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR : '';

                if ($oldFile && is_file($oldFile) && $publicPrefix
                    && stripos($oldFile, $publicPrefix) === 0 && $oldFile !== $localFilePath) {
                    @unlink($oldFile);
                }
            };

            // If the image file already exists locally, skip downloading
            if (is_file($localFilePath)) {
                $removeOldImage();
                return $relativePath;
            }

            // Ensure valid full HTTP(S) URL for download
            $downloadUrl = str_starts_with($url, 'http://') || str_starts_with($url, 'https://')
                ? $url
                : asset($relativePath);

            // Download image
            $res = Http::withoutVerifying()->timeout(15)->get($downloadUrl);
            if (!$res->successful() || !$res->body()) {
                return null;
            }

            // Prepare local upload directory
            $dir = dirname($relativePath) !== '.' ? dirname($relativePath) : 'uploads';
            $uploadDir = public_path($dir);
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            // File extension fallback handling
            $name = basename($relativePath);
            if (!pathinfo($name, PATHINFO_EXTENSION)) {
                $mime = explode(';', $res->header('Content-Type'))[0] ?? '';
                $ext = [
                    'image/jpeg'    => 'jpg',
                    'image/png'     => 'png',
                    'image/webp'    => 'webp',
                    'image/gif'     => 'gif',
                    'image/svg+xml' => 'svg',
                    'image/bmp'     => 'bmp',
                    'image/avif'    => 'avif'
                ][$mime] ?? 'jpg';
                $name = Str::random(20) . '.' . $ext;
                $relativePath = $dir . '/' . $name;
            }

            $target = $uploadDir . '/' . $name;
            if (file_put_contents($target, $res->body()) === false) {
                return null;
            }

            $removeOldImage();

            return $relativePath;
        } catch (\Throwable $e) {
            logger()->error('uploadProductImage Error: ' . $e->getMessage());
            return null;
        }
    }
}


/**--------------------------------------------------------------------------
 | Product Converting images (Loop 50 products then first 50 skip then next 50)
 | Send image URL to store websites
 | Existing image will be removed from store websites if the image is updated
 | Thumbnail images will be generated for the uploaded images
 | Thumbnail 400x400
 | Image size 800x800
 | Hover image size 800x800
 | Gallery images 800x800
 */
Route::get('/convert-images', function () {
    @set_time_limit(0);

    $convert = function (?string $path, int $w, int $h, ?string $deleteOld = null): ?string {
        if (empty($path)) return null;
        $clean = ltrim(str_replace('\\', '/', trim($path)), '/');
        $file = public_path(Str::startsWith($clean, 'public/') ? substr($clean, 7) : $clean);
        if (!is_file($file) || !($info = @getimagesize($file))) return null;

        [$ow, $oh, $type] = $info;
        $src = null;
        switch ($type) {
            case IMAGETYPE_JPEG: $src = @imagecreatefromjpeg($file); break;
            case IMAGETYPE_PNG:  $src = @imagecreatefrompng($file); break;
            case IMAGETYPE_GIF:  $src = @imagecreatefromgif($file); break;
            case IMAGETYPE_WEBP: $src = function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($file) : null; break;
        }
        if (!$src) return null;

        $dst = imagecreatetruecolor($w, $h);
        if (in_array($type, [IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP])) {
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            imagefilledrectangle($dst, 0, 0, $w, $h, imagecolorallocatealpha($dst, 255, 255, 255, 127));
        }
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $w, $h, $ow, $oh);

        $dir = public_path('uploads');
        if (!is_dir($dir)) mkdir($dir, 0777, true);
        $name = (Str::slug(pathinfo($clean, PATHINFO_FILENAME)) ?: 'image') . '_' . uniqid() . '.webp';
        $ok = @imagewebp($dst, $dir . '/' . $name, 90);
        imagedestroy($src);
        imagedestroy($dst);

        if (!$ok) return null;
        $newPath = 'uploads/' . $name;
        if ($deleteOld && $deleteOld !== $newPath) ImageHelper::deleteImage($deleteOld);
        return $newPath;
    };

    $skip = 0;
    $processed = 0;
    $updated = 0;

    while (true) {
        $products = Product::orderBy('id')->where('is_attempt', false)->skip($skip)->take(50)->get();
        if ($products->isEmpty()) break;

        foreach ($products as $product) {
            $changes = [];
            $storeIds = $product->store_ids;

            if ($product->image) {
                if ($thumb = $convert($product->image, 400, 400, $product->thumbnail)) {
                    $changes['thumbnail'] = $thumb;
                    if ($storeIds) ImageHelper::sendImageToStoreWebsites(public_path($thumb), $storeIds, $product->thumbnail);
                }
                if ($img = $convert($product->image, 800, 800, $product->image)) {
                    $changes['image'] = $img;
                    if ($storeIds) ImageHelper::sendImageToStoreWebsites(public_path($img), $storeIds, $product->image);
                }
            }

            if ($product->hover_image && ($hover = $convert($product->hover_image, 800, 800, $product->hover_image))) {
                $changes['hover_image'] = $hover;
                if ($storeIds) ImageHelper::sendImageToStoreWebsites(public_path($hover), $storeIds, $product->hover_image);
            }

            $gallery = is_array($product->image_gallery) ? $product->image_gallery : (json_decode($product->image_gallery ?? '[]', true) ?: []);
            if (!empty($gallery)) {
                $newGallery = [];
                foreach ($gallery as $gImg) {
                    if ($newG = $convert($gImg, 800, 800, $gImg)) {
                        $newGallery[] = $newG;
                        if ($storeIds) ImageHelper::sendImageToStoreWebsites(public_path($newG), $storeIds, $gImg);
                    } elseif ($gImg) {
                        $newGallery[] = $gImg;
                    }
                }
                $changes['image_gallery'] = $newGallery;
            }

            if (!empty($changes)) {
                $product->update($changes);
                $updated++;
            }
            $product->update(['is_attempt' => true]);
            $processed++;
        }

        $skip += 50;
    }

    return response()->json(['processed' => $processed, 'updated' => $updated]);
});


/*
|--------------------------------------------------------------------------
| Courier API Routes  –  Pathao / Carrybee / RedX / Steadfast
|--------------------------------------------------------------------------
*/

Route::get('/get-pathao', function () {
    $consignmentId = 'DO060826U4GGQK'; // OTH0208IXUSM

    $accessToken = 'eyJhbGciOiJSUzI1NiIsInR5cCI6IkpXVCJ9.eyJzdWIiOiIxMDI1NzEiLCJhdWQiOlsiMjY0MiJdLCJleHAiOjE3OTM2MTM2NzUsIm5iZiI6MTc4NTgzNzY3NSwiaWF0IjoxNzg1ODM3Njc1LCJqdGkiOiIwMThkODM4ZGNlMzNlNmVlZjk5MmY1YWRhYWUyOTVjNTJlYjE3YjNiYWRhM2Q3NDZiM2Q2NmYwYjNhOGYwNWQyIiwibWVyY2hhbnRfaWQiOiI4bWVwWVlPTmFNIiwic2NvcGVzIjpbXX0.i-iqpV3CW8wu2X7AXrgS6MRXr4OpVsbP00sB0OgQ9QFEdUgypPFAXzfc9n-qfW4PNgQLxJnCecYA24NLxHm-HT_ar4RXRqXTLD8t9qU8o_1vaW7q9Mq5fhqH2KNV0cNFFcZlmjcHR0RlJ8oHuLpwTarJARLE7CRoE4IZtN0eTRn66S_HaciB-75Cymmb475EEJ537Rv0ck14REDfpJDcmm3dYIqn5y8tJQn1pU21dCuACDX-hAV6nU4o7yn-UKpkl-qV6XTdxwvD4QWOMclLGYi4rDFajZF_QxHFuqmDJxqO4y4nuRrSAyxR5GpC0ECAXDE_LCob-O6vgh0D49d8F2DDLXEpnh8yVseNe4Q2AsCzq80nGDzO3RnLZbZHgSs3fXdXf8Hc7bVQ38ClfMsc65Sw5T_lNr6I3MzvNAcn9asmvtZQGO3HD0sOqQQGoTgy0nBQL1wp7Z2fnpobsanTk8FUcZXqjcLWoFVeTHnspNJvg6ZIbSN22d5GjG5yLwbHm-tRsVEzF7qcfU_ZA0uppa_mgFly-rIIgmTDRgDhz83WAy7dMHpVPXVzWezfu8T7COvF47Usnf1vW5tzG4EjPV5hNiC8Zzlit4yDticZoVvoEuUPMBMBYCSrKFm_zgaRtYZrt5t7nJ7iix4aTGpVllTziY_ShlyU_YTzcXoxQEo';
    $baseUrl = 'https://api-hermes.pathao.com';

    // Correct URL without '/merchant' segment
    $response = Http::withHeaders([
        'Authorization' => 'Bearer ' . trim($accessToken),
        'Accept'        => 'application/json',
    ])->get("{$baseUrl}/aladdin/api/v1/orders/{$consignmentId}");

    dd($response->json());
});

Route::get('/get-carrybee', function () {
    $consignmentId = 'F0803QU6NUP'; // OTH0308XISEY

    $response = Http::withHeaders([
        'Client-Context' => 'P28NMcnNFWwL13G5fkvOT4qDEpbZlx',
        'Client-ID'      => '21448a66-ea63-487f-b7e6-607581106f06',
        'Client-Secret'  => '2a714252-2572-407e-afc1-ce418cf1c148',
        'Accept'         => 'application/json',
    ])->get("https://developers.carrybee.com/api/v2/orders/{$consignmentId}/details");

    dd($response->json());
});

Route::get('/get-redx', function () {
    $trackingId = '219756963';

    $jwtToken = 'YOUR_REDX_JWT_TOKEN_HERE';
    $baseUrl  = 'https://openapi.redx.com.bd/v1.0.0-beta';

    $response = Http::withHeaders([
        'API-ACCESS-TOKEN' => "Bearer {$jwtToken}",
        'Content-Type'     => 'application/json',
    ])->get("{$baseUrl}/parcel/info/{$trackingId}");

    dd($response->json());
});

Route::get('/get-steadfast', function () {
    $invoiceId = 'OTH1402LOCN5';

    $apiKey = 'rtwb7qtvjjlhsxjulh4htl7n1hg3u7lo';
    $secretKey = 'woxrfxcif0i8tshwha5q2gta';
    $baseUrl = 'https://portal.packzy.com/api/v1';

    $response = Http::withHeaders([
        'Api-Key'     => $apiKey,
        'Secret-Key'  => $secretKey,
        'Content-Type' => 'application/json',
    ])->get("{$baseUrl}/status_by_cid/{$invoiceId}");

    dd($response->json());
});


Route::get('/get-status', function () {
    $results = [];
    \App\Models\Sale::with('get_store')
        ->select('id', 'store_id','consignment_id','courier_id','status','invoice_no')
        ->whereNotNull('consignment_id')->orderBy('id')
        ->where('status', 8)
        // ->where('courier_id', 2)
        ->chunk(100, function($sales) use (&$results) {
            foreach ($sales as $sale) {
                $store = $sale->get_store;

                if($sale->courier_id == 1){ // Pathao
                    $url = "https://api-hermes.pathao.com/aladdin/api/v1/orders/".$sale->consignment_id."/info";

                    $access_token = $store->pathao_access_token;
                    $ch = curl_init();
                    curl_setopt_array($ch, [
                        CURLOPT_URL => $url,
                        CURLOPT_RETURNTRANSFER => true,
                        CURLOPT_HTTPHEADER => [
                            "Authorization: Bearer ".$access_token
                        ],
                    ]);
                    $response = curl_exec($ch);
                    if(curl_errno($ch)){
                        $results[] = [
                            'consignment_id' => $sale->consignment_id,
                            'status' => 'error',
                            'message' => curl_error($ch)
                        ];
                        curl_close($ch);
                        continue;
                    }
                    curl_close($ch);
                    $data = json_decode($response, true);

                    if(isset($data['code']) && $data['code'] == 200 && isset($data['data']['order_status'])){
                        $status = strtolower($data['data']['order_status']);
                        if ($status == 'delivered') {
                            DB::table('sales')->where('id', $sale->id)->update(['status' => 9]);
                            $results[] = [
                                'consignment_id' => $sale->consignment_id,
                                'invoice_no' => $sale->invoice_no,
                                'status' => $status,
                                'message' => 'Order Delivered Updated'
                            ];
                        } elseif ($status == 'return') {
                            DB::table('sales')->where('id', $sale->id)->update(['status' => 11]);
                            $results[] = [
                                'consignment_id' => $sale->consignment_id,
                                'invoice_no' => $sale->invoice_no,
                                'status' => $status,
                                'message' => 'Order Cancelled Updated'
                            ];
                        } elseif ($status == 'paid return') {
                            DB::table('sales')->where('id', $sale->id)->update(['status' => 11]);
                            $results[] = [
                                'consignment_id' => $sale->consignment_id,
                                'invoice_no' => $sale->invoice_no,
                                'status' => $status,
                                'message' => 'Order Cancelled Updated'
                            ];
                        } elseif ($status == 'exchange') {
                            DB::table('sales')->where('id', $sale->id)->update(['status' => 13]);
                            $results[] = [
                                'consignment_id' => $sale->consignment_id,
                                'invoice_no' => $sale->invoice_no,
                                'status' => $status,
                                'message' => 'Order Cancelled Updated'
                            ];
                        } else {
                            $results[] = [
                                'consignment_id' => $sale->consignment_id,
                                'invoice_no' => $sale->invoice_no,
                                'status' => $status,
                                'message' => 'No status change'
                            ];
                        }
                    } else {
                        $results[] = [
                            'consignment_id' => $sale->consignment_id,
                            'status' => 'error',
                            'message' => $data['message'] ?? 'Invalid API response'
                        ];
                    }

                } elseif($sale->courier_id == 2){ // Steadfast
                    $curl = curl_init();
                    curl_setopt_array($curl, array(
                        CURLOPT_URL => 'https://portal.packzy.com/api/v1/status_by_invoice/'. $sale->invoice_no,
                        CURLOPT_RETURNTRANSFER => true,
                        CURLOPT_ENCODING => '',
                        CURLOPT_MAXREDIRS => 10,
                        CURLOPT_TIMEOUT => 0,
                        CURLOPT_FOLLOWLOCATION => true,
                        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                        CURLOPT_CUSTOMREQUEST => 'GET',
                        CURLOPT_HTTPHEADER => array(
                            'Api-Key: '. $store->steadfast_api_key,
                            'Secret-Key: '. $store->setadfast_secret_key,
                            'Content-Type: application/json'
                        ),
                    ));

                    $response = curl_exec($curl);
                    curl_close($curl);

                    $data = json_decode($response, true);

                    if (isset($data['status']) && $data['status'] == 200 && isset($data['delivery_status'])) {
                        $status = strtolower($data['delivery_status']);
                        if($status == 'delivered'){
                            DB::table('sales')->where('id', $sale->id)->update(['status' => 9]);
                            $results[] = [
                                'consignment_id' => $sale->consignment_id,
                                'invoice_no' => $sale->invoice_no,
                                'status' => $status,
                                'message' => 'Order Delivered Updated'
                            ];
                        }elseif ($status == 'cancelled') {
                            DB::table('sales')->where('id', $sale->id)->update(['status' => 11]);
                            $results[] = [
                                'consignment_id' => $sale->consignment_id,
                                'invoice_no' => $sale->invoice_no,
                                'status' => $status,
                                'message' => 'Order Cancelled Updated'
                            ];
                        }else{
                            $results[] = [
                                'consignment_id' => $sale->consignment_id,
                                'invoice_no' => $sale->invoice_no,
                                'status' => $status,
                                'message' => 'No status change'
                            ];
                        }
                    }else {
                        $results[] = [
                            'consignment_id' => $sale->consignment_id,
                            'invoice_no' => $sale->invoice_no,
                            'status' => 'error',
                            'message' => $data['message'] ?? 'Invalid API response'
                        ];
                    }
                } elseif($sale->courier_id == 5){ // Carrybee
                    $url = "https://developers.carrybee.com/api/v2/orders/".$sale->consignment_id."/details";
                    $client_id = $store->carrybee_client_id;
                    $client_secret = $store->carrybee_client_secret;
                    $client_context = $store->carrybee_client_context;

                    $ch = curl_init();
                    curl_setopt_array($ch, [
                        CURLOPT_URL => $url,
                        CURLOPT_RETURNTRANSFER => true,
                        CURLOPT_CUSTOMREQUEST => "GET",
                        CURLOPT_HTTPHEADER => [
                            "Client-ID: $client_id",
                            "Client-Secret: $client_secret",
                            "Client-Context: $client_context"
                        ],
                    ]);

                    $response = curl_exec($ch);
                    if(curl_errno($ch)){
                        $results[] = [
                            'consignment_id' => $sale->consignment_id,
                            'status' => 'error',
                            'message' => curl_error($ch)
                        ];
                        curl_close($ch);
                        continue;
                    }
                    curl_close($ch);
                    $data = json_decode($response, true);

                    if(isset($data['error']) && $data['error'] === false && isset($data['data']['transfer_status'])){
                        $status = strtolower($data['data']['transfer_status']);

                        if ($status == 'delivered') {
                            DB::table('sales')->where('id', $sale->id)->update(['status' => 9]);
                            $results[] = [
                                'consignment_id' => $sale->consignment_id,
                                'invoice_no' => $sale->invoice_no,
                                'status' => $status,
                                'message' => 'Order Delivered Updated'
                            ];
                        } elseif ($status == 'return') {
                            DB::table('sales')->where('id', $sale->id)->update(['status' => 11]);
                            $results[] = [
                                'consignment_id' => $sale->consignment_id,
                                'invoice_no' => $sale->invoice_no,
                                'status' => $status,
                                'message' => 'Order Return Updated'
                            ];
                        } elseif ($status == 'paid return') {
                            DB::table('sales')->where('id', $sale->id)->update(['status' => 11]);
                            $results[] = [
                                'consignment_id' => $sale->consignment_id,
                                'invoice_no' => $sale->invoice_no,
                                'status' => $status,
                                'message' => 'Order Paid Return Updated'
                            ];
                        } elseif ($status == 'exchange') {
                            DB::table('sales')->where('id', $sale->id)->update(['status' => 13]);
                            $results[] = [
                                'consignment_id' => $sale->consignment_id,
                                'invoice_no' => $sale->invoice_no,
                                'status' => $status,
                                'message' => 'Order Exchange Updated'
                            ];
                        } else {
                            $results[] = [
                                'consignment_id' => $sale->consignment_id,
                                'invoice_no' => $sale->invoice_no,
                                'status' => $status,
                                'message' => 'No status change'
                            ];
                        }
                    } else {
                        $results[] = [
                            'consignment_id' => $sale->consignment_id,
                            'invoice_no' => $sale->invoice_no,
                            'status' => 'error',
                            'message' => $data['message'] ?? 'Invalid API response'
                        ];
                    }
                    // End Carrybee
                }
            }
        });
    return response()->json($results);
});
