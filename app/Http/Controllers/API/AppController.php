<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AttributeItem;
use App\Models\Category;
use App\Models\HomeSlide;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductAttributeImage;
use App\Models\PurchaseItem;
use App\Models\ReviewRating;
use App\Models\ShippingMethod;
use App\Models\Store;
use App\Models\Supplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AppController extends Controller
{
    /**
     * Image URL Output Setting:
     * true  => Returns full absolute URL (e.g., "http://domain.com/uploads/products/xyz.webp")
     * false => Returns only database relative file path (e.g., "uploads/products/xyz.webp")
     */
    protected bool $useFullImageUrl = true;

    /**
     * Format image path according to $useFullImageUrl setting.
     */
    private function formatImageUrl(?string $path): ?string
    {
        if (!$path) {
            return null;
        }

        // If it's already an external URL
        if (Str::startsWith($path, ['http://', 'https://'])) {
            if (!$this->useFullImageUrl) {
                $appUrl = rtrim(config('app.url'), '/');
                if (Str::startsWith($path, $appUrl)) {
                    return ltrim(substr($path, strlen($appUrl)), '/');
                }
            }
            return $path;
        }

        $cleanPath = ltrim(str_replace('\\', '/', $path), '/');

        return $this->useFullImageUrl ? asset($cleanPath) : $cleanPath;
    }

    /*--------------------------------------------------------------------------
     | Helper: validate that a store exists
     *-------------------------------------------------------------------------*/
    private function resolveStore(int $storeId)
    {
        $store = Store::find($storeId);

        if (! $store) {
            return response()->json([
                'success' => false,
                'message' => 'Store not found.',
            ], 404);
        }

        return $store;
    }

    /*--------------------------------------------------------------------------
     | 1. Store-Wise Data  –  GET /api/v1/app/store/{store_id}
     *-------------------------------------------------------------------------*/
    public function storeData(int $storeId)
    {
        $store = Store::select(
            'id', 'type', 'name', 'logo', 'favicon', 'color',
            'contact_person',
            'phone',
            'phone2',
            'phone3',
            'whatsapp',
            'messanger',
            'social_links',
            'address',
            'status',
            'marquee_text',
            'copyright_text',
            'base_url', 'invoice_prefix', 'fb_pixels', 'google_trackings'
        )->find($storeId);

        if (! $store) {
            return response()->json([
                'success' => false,
                'message' => 'Store not found.',
            ], 404);
        }

        if ($store->logo) {
            $store->logo = $this->formatImageUrl($store->logo);
        }

        if ($store->favicon) {
            $store->favicon = $this->formatImageUrl($store->favicon);
        }

        $social = is_array($store->social_links) ? $store->social_links : (json_decode($store->social_links ?? '', true) ?? []);
        $store->facebook  = $social['facebook'] ?? null;
        $store->instagram = $social['instagram'] ?? null;
        $store->youtube   = $social['youtube'] ?? null;
        $store->tiktok    = $social['tiktok'] ?? null;
        $store->twitter   = $social['twitter'] ?? null;
        $store->linkedin  = $social['linkedin'] ?? null;

        return response()->json([
            'success' => true,
            'data'    => $store,
        ]);
    }

    /*--------------------------------------------------------------------------
     | 2. Products (store-filtered)  –  GET /api/v1/app/products/{store_id}
     |
     |   Query params:
     |     category_id  – filter by category
     |     search       – search by name / SKU
     |     status       – 0 | 1  (default 1)
     |     per_page     – items per page (default 20)
     *-------------------------------------------------------------------------*/
    public function products(Request $request, int $storeId)
    {
        $storeResult = $this->resolveStore($storeId);
        if ($storeResult instanceof JsonResponse) return $storeResult;

        $query = Product::with([
                'get_product_attributes',
                'get_package',
                'get_combo_products.product.get_product_attributes',
            ])
            ->where(function ($q) use ($storeId) {
                $q->whereJsonContains('store_ids', $storeId)
                ->orWhereJsonContains('store_ids', (string) $storeId);
            })
            ->where('status', $request->input('status', 1));

        if ($request->filled('category_id')) {
            $catId = $request->category_id;
            $query->where(function ($q) use ($catId) {
                $q->whereJsonContains('category_ids', (int) $catId)
                  ->orWhereJsonContains('category_ids', (string) $catId);
            });
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('sku',  'like', "%{$search}%");
            });
        }

        $products = $query->select(
            'id', 'parent_id', 'category_ids', 'store_ids', 'name', 'slug', 'sku',
            'image', 'thumbnail', 'hover_image', 'image_gallery', 'has_variant', 'has_package', 'choice_attributes',
            'regular_price', 'sale_price', 'alert_quantity', 'total_stock',
            'combo_products', 'is_combo_show', 'delivery_text', 'product_tag', 'position', 'free_shipping', 'related_products', 'status'
        )->orderBy('position', 'desc')->orderBy('id', 'desc')->get();

        // Batch load purchase items to calculate stock flow efficiently
        $allProductIds = $products->pluck('id')->all();
        $parentIds     = array_filter($products->pluck('parent_id')->all());
        $comboChildIds = [];
        foreach ($products as $prod) {
            if ($prod->get_combo_products && $prod->get_combo_products->isNotEmpty()) {
                foreach ($prod->get_combo_products as $combo) {
                    if ($combo->product_id) {
                        $comboChildIds[] = (int) $combo->product_id;
                    }
                    if ($combo->product && $combo->product->parent_id) {
                        $comboChildIds[] = (int) $combo->product->parent_id;
                    }
                }
            } elseif (!empty($prod->combo_products)) {
                $decoded = is_array($prod->combo_products) ? $prod->combo_products : (json_decode($prod->combo_products, true) ?? []);
                foreach ((array) $decoded as $cid) {
                    if (is_numeric($cid)) {
                        $comboChildIds[] = (int) $cid;
                    }
                }
            }
        }
        $childIds      = Product::whereIn('parent_id', array_unique(array_merge($allProductIds, $comboChildIds)))->pluck('id')->all();
        $allIds        = array_unique(array_merge($allProductIds, $parentIds, $comboChildIds, $childIds));

        $purchaseItemsGrouped = PurchaseItem::whereIn('product_id', $allIds)
            ->get(['product_id', 'item_code', 'sku', 'quantity'])
            ->groupBy('product_id');

        // Enrich each product with resolved attribute groups & formatted image paths
        $products->transform(function ($product) use ($purchaseItemsGrouped) {
            return $this->formatProduct($product, $purchaseItemsGrouped);
        });

        return response()->json([
            'success' => true,
            'data'    => $products,
        ]);
    }

    public function productDescription($product_id)
    {
        $product = Product::find($product_id);

        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Product not found.',
            ], 404);
        }

        $description = $product->description;
        if (!empty($description)) {
            $description = preg_replace_callback(
                '/<img\b([^>]*?)src\s*=\s*(["\'])([^"\']+)\2([^>]*)>/i',
                function ($matches) {
                    $src = trim($matches[3]);
                    if (Str::startsWith($src, ['http://', 'https://', 'data:', '//'])) {
                        return $matches[0];
                    }
                    $fullUrl = asset(ltrim($src, '/'));
                    return '<img' . $matches[1] . 'src=' . $matches[2] . $fullUrl . $matches[2] . $matches[4] . '>';
                },
                $description
            );
        }

        return response()->json([
            'success' => true,
            'description' => [
                'id'          => $product->id,
                'name'        => $product->name,
                'description' => $description,
            ],
        ]);
    }

    /**
     * Format a product with resolved attribute groups,
     * gallery images, hover images, and variant transformations.
     */
    private function formatProduct($product, $purchaseItemsGrouped = null)
    {
        // Combo products may have multiple category IDs, while the legacy
        // get_category relation only resolves a single category.
        $categoryIds = is_array($product->category_ids)
            ? $product->category_ids
            : (json_decode($product->category_ids ?? '[]', true) ?? []);
        $categories = empty($categoryIds)
            ? collect()
            : Category::whereIn('id', array_map('intval', (array) $categoryIds))
                ->get(['id', 'name', 'slug']);
        $product->setRelation('get_category', $categories->first());
        $product->setAttribute('categories', $categories);

        $attrImages = ProductAttributeImage::where('product_id', $product->id)->pluck('image', 'attribute_item_id');

        $product->attributes = $this->resolveAttributes($product);

        if ($product->image) {
            $product->image = $this->formatImageUrl($product->image);
        }

        if ($product->thumbnail) {
            $product->thumbnail = $this->formatImageUrl($product->thumbnail);
        }

        if ($product->hover_image) {
            $product->hover_image = $this->formatImageUrl($product->hover_image);
        }

        if (!empty($product->image_gallery)) {
            $gallery = is_array($product->image_gallery) ? $product->image_gallery : (json_decode($product->image_gallery, true) ?? []);
            $product->image_gallery = array_values(array_filter(array_map(function ($gUrl) {
                return $this->formatImageUrl($gUrl);
            }, $gallery)));
        } else {
            $product->image_gallery = [];
        }

        if (!empty($product->related_products)) {
            $related = is_array($product->related_products) ? $product->related_products : (json_decode($product->related_products, true) ?? []);
            $product->related_products = array_values(array_map('intval', (array) $related));
        } else {
            $product->related_products = [];
        }

        // Collect purchase items for this product and its parent/child relationships
        $relatedIds = array_merge([$product->id], $product->parent_id ? [$product->parent_id] : []);
        $items = collect();
        if ($purchaseItemsGrouped) {
            foreach ($relatedIds as $rId) {
                $items = $items->concat($purchaseItemsGrouped->get($rId, collect()));
            }
        }

        $totalStock = 0;

        // Format variant image paths & variant_stock in get_product_attributes
        if ($product->get_product_attributes && $product->get_product_attributes->isNotEmpty()) {
            $product->get_product_attributes->transform(function ($variant) use ($attrImages, $product, $items, $purchaseItemsGrouped, &$totalStock) {
                $itemIds = is_string($variant->attribute_item_ids)
                    ? (json_decode($variant->attribute_item_ids, true) ?? [])
                    : (array) $variant->attribute_item_ids;

                // Match variant_image or find from ProductAttributeImage (e.g. color image)
                $variantRawImage = $variant->variant_image;
                if (!$variantRawImage && !empty($itemIds)) {
                    foreach ($itemIds as $itemId) {
                        if ($attrImages->has($itemId)) {
                            $variantRawImage = $attrImages->get($itemId);
                            break;
                        }
                    }
                }

                $formattedVariantImage = $variantRawImage
                    ? $this->formatImageUrl($variantRawImage)
                    : $product->image;

                $variant->image         = $formattedVariantImage;
                $variant->variant_image = $formattedVariantImage;
                $variant->item_code     = $variant->variant_code ?: $variant->variant_sku;

                // Flow variant stock from PurchaseItem
                if ($purchaseItemsGrouped) {
                    $vStock = (int) $items->filter(function ($pi) use ($variant) {
                        if ($variant->variant_code && $pi->item_code === $variant->variant_code) return true;
                        if ($variant->variant_sku && $pi->sku === $variant->variant_sku) return true;
                        return false;
                    })->sum('quantity');
                } else {
                    $vStock = (int) $variant->purchase_stock;
                }

                $variant->variant_stock = max(0, $vStock);
                $totalStock += $variant->variant_stock;

                return $variant;
            });

            $product->total_stock = max(0, $totalStock);
        } else {
            // Single/Non-variant product total_stock from PurchaseItem
            if ($purchaseItemsGrouped) {
                $product->total_stock = max(0, (int) $items->sum('quantity'));
            } else {
                $product->total_stock = max(0, (int) PurchaseItem::whereIn('product_id', $relatedIds)->sum('quantity'));
            }
        }

        // Format combo items (including variant-type child products & their variants/stock)
        $comboItems = [];
        $comboEntries = $product->get_combo_products;
        if ($comboEntries && $comboEntries->isNotEmpty()) {
            foreach ($comboEntries as $combo) {
                $child = $combo->product;
                if (!$child) continue;

                $formattedChild = $this->formatComboChildProduct($child, $purchaseItemsGrouped);
                $comboItems[] = array_merge($formattedChild, [
                    'combo_row_id'   => $combo->id,
                    'combo_product_id' => $product->id,
                    'sale_price'     => (float) ($combo->sale_price > 0 ? $combo->sale_price : $formattedChild['sale_price']),
                    'discount_price' => (float) ($combo->discount_price > 0 ? $combo->discount_price : $formattedChild['sale_price']),
                ]);
            }
        } elseif (!empty($product->combo_products)) {
            $decodedIds = is_array($product->combo_products) ? $product->combo_products : (json_decode($product->combo_products, true) ?? []);
            $decodedIds = array_values(array_filter((array) $decodedIds, 'is_numeric'));
            if (!empty($decodedIds)) {
                $legacyChildren = Product::with('get_product_attributes')->whereIn('id', $decodedIds)->get();
                foreach ($legacyChildren as $child) {
                    $formattedChild = $this->formatComboChildProduct($child, $purchaseItemsGrouped);
                    $comboItems[] = array_merge($formattedChild, [
                        'combo_product_id' => $product->id,
                        'discount_price'   => (float) $formattedChild['sale_price'],
                    ]);
                }
            }
        }

        if (!empty($comboItems)) {
            $product->setAttribute('is_combo', true);
            $product->setAttribute('combo_items', $comboItems);

            // Compute available combo stock as minimum across child products
            $childStocks = array_map(function ($ci) {
                $out = max(1, (int) ($ci['stock_out'] ?? 1));
                return (int) floor(max(0, (int) ($ci['total_stock'] ?? 0)) / $out);
            }, $comboItems);
            $product->total_stock = !empty($childStocks) ? max(0, min($childStocks)) : 0;
        } else {
            $product->setAttribute('is_combo', false);
            $product->setAttribute('combo_items', []);
        }

        return $product;
    }

    /**
     * Format a child product belonging to a combo, including its variants,
     * resolved attribute groups, images, and PurchaseItem-derived stock.
     */
    private function formatComboChildProduct(Product $child, $purchaseItemsGrouped = null): array
    {
        $attrImages = ProductAttributeImage::where('product_id', $child->id)->pluck('image', 'attribute_item_id');
        $resolvedAttributes = $this->resolveAttributes($child);

        $childImage = $child->image ? $this->formatImageUrl($child->image) : null;
        $childThumb = $child->thumbnail ? $this->formatImageUrl($child->thumbnail) : null;

        $relatedIds = array_merge([$child->id], $child->parent_id ? [$child->parent_id] : []);
        $items = collect();
        if ($purchaseItemsGrouped) {
            foreach ($relatedIds as $rId) {
                $items = $items->concat($purchaseItemsGrouped->get($rId, collect()));
            }
        }

        $variants = [];
        $totalStock = 0;

        if ($child->get_product_attributes && $child->get_product_attributes->isNotEmpty()) {
            foreach ($child->get_product_attributes as $variant) {
                $itemIds = is_string($variant->attribute_item_ids)
                    ? (json_decode($variant->attribute_item_ids, true) ?? [])
                    : (array) $variant->attribute_item_ids;

                $variantRawImage = $variant->variant_image;
                if (!$variantRawImage && !empty($itemIds)) {
                    foreach ($itemIds as $itemId) {
                        if ($attrImages->has($itemId)) {
                            $variantRawImage = $attrImages->get($itemId);
                            break;
                        }
                    }
                }

                $formattedVariantImage = $variantRawImage
                    ? $this->formatImageUrl($variantRawImage)
                    : $childImage;

                if ($purchaseItemsGrouped) {
                    $vStock = (int) $items->filter(function ($pi) use ($variant) {
                        if ($variant->variant_code && $pi->item_code === $variant->variant_code) return true;
                        if ($variant->variant_sku && $pi->sku === $variant->variant_sku) return true;
                        return false;
                    })->sum('quantity');
                } else {
                    $vStock = (int) $variant->purchase_stock;
                }

                $vStock = max(0, $vStock);
                $totalStock += $vStock;

                $variants[] = [
                    'id'                      => $variant->id,
                    'product_id'              => $variant->product_id,
                    'attribute_item_ids'      => $variant->attribute_item_ids,
                    'variant_sku'             => $variant->variant_sku,
                    'variant_code'            => $variant->variant_code,
                    'item_code'               => $variant->variant_code ?: $variant->variant_sku,
                    'variant_price'           => (float) $variant->variant_price,
                    'variant_wholesale_price' => (float) ($variant->variant_wholesale_price ?? 0),
                    'image'                   => $formattedVariantImage,
                    'variant_image'           => $formattedVariantImage,
                    'variant_stock'           => $vStock,
                ];
            }
        } else {
            $totalStock = $purchaseItemsGrouped
                ? max(0, (int) $items->sum('quantity'))
                : max(0, (int) PurchaseItem::whereIn('product_id', $relatedIds)->sum('quantity'));
        }

        return [
            'product_id'             => $child->id,
            'name'                   => $child->name,
            'slug'                   => $child->slug,
            'sku'                    => $child->sku,
            'product_code'           => $child->product_code,
            'image'                  => $childImage,
            'thumbnail'              => $childThumb,
            'has_variant'            => (bool) ($child->has_variant || !empty($variants)),
            'regular_price'          => (float) $child->regular_price,
            'sale_price'             => (float) $child->sale_price,
            'stock_out'              => max(1, (int) ($child->stock_out ?? 1)),
            'total_stock'            => max(0, $totalStock),
            'attributes'             => $resolvedAttributes,
            'get_product_attributes' => $variants,
        ];
    }

    /**
     * Resolve attribute groups (name + values) for a product
     * by reading all its ProductAttribute rows.
     */
    private function resolveAttributes($product): array
    {
        $attributes = $product->get_product_attributes;

        if (!$attributes || $attributes->isEmpty()) {
            return [];
        }

        // Collect all attribute_item_ids across all variant rows
        $allItemIds = $attributes->flatMap(function ($pa) {
            $ids = $pa->attribute_item_ids;
            if (is_string($ids)) {
                $ids = json_decode($ids, true) ?? [];
            }
            return (array) $ids;
        })->map(function ($id) {
            return (int) $id;
        })->unique()->values();

        if ($allItemIds->isEmpty()) {
            return [];
        }

        // Load all needed attribute items with their parent attribute
        $items = AttributeItem::with('attribute')->whereIn('id', $allItemIds->toArray())->get();

        // Load attribute images for this product
        $attrImages = ProductAttributeImage::where('product_id', $product->id)->pluck('image', 'attribute_item_id');

        // Group by attribute
        $grouped = [];
        foreach ($items as $item) {
            $attrId   = $item->attribute_id;
            $attrName = optional($item->attribute)->name ?? 'Unknown';
            $hasImage = (bool) (optional($item->attribute)->has_image ?? false);

            if (!isset($grouped[$attrId])) {
                $grouped[$attrId] = [
                    'attribute_id'   => $attrId,
                    'attribute_name' => $attrName,
                    'has_image'      => $hasImage,
                    'values'         => [],
                ];
            }

            $rawImage = $attrImages->get($item->id);
            $itemImage = $rawImage ? $this->formatImageUrl($rawImage) : null;

            $grouped[$attrId]['values'][] = [
                'id'    => $item->id,
                'name'  => $item->name,
                'image' => $itemImage,
            ];
        }

        return array_values($grouped);
    }

    /*--------------------------------------------------------------------------
     | 3. Categories (store-filtered)  –  GET /api/v1/app/categories/{store_id}
     |
     |   Query params:
     |     parent_id    – 0 = root, or a specific ID
     |     is_menu      – 1/0
     |     is_home      – 1/0
     |     is_section   – 1/0
     |     is_footer    – 1/0
     *-------------------------------------------------------------------------*/
    public function categories(Request $request, int $storeId)
    {
        $storeResult = $this->resolveStore($storeId);
        if ($storeResult instanceof JsonResponse) return $storeResult;

        $query = Category::with(['children.media', 'media'])
            ->where('status', true)
            ->where(function ($q) use ($storeId) {
                $q->whereJsonContains('store_ids', $storeId)
                  ->orWhereJsonContains('store_ids', (string) $storeId);
            });

        // Optional boolean flag filters
        foreach (['is_menu', 'is_home', 'is_section', 'is_footer'] as $flag) {
            if ($request->filled($flag)) {
                $query->where($flag, (bool) $request->input($flag));
            }
        }

        // Root or child filter
        if ($request->filled('parent_id')) {
            $parentId = (int) $request->parent_id;
            $query->where('parent_id', $parentId === 0 ? null : $parentId);
        } else {
            $query->whereNull('parent_id'); // root categories by default
        }

        $categories = $query->select(
            'id', 'parent_id', 'name', 'slug',
            'is_menu', 'is_home', 'is_section', 'is_footer', 'status'
        )->get();

        $categories->each(function ($cat) {
            $media = $cat->relationLoaded('media') ? $cat->media->first() : $cat->media()->ordered()->first();
            $path = $media ? $media->path : ($cat->getRawOriginal('image') ?? null);
            $cat->image = $this->formatImageUrl($path);
            $cat->makeHidden('media');

            if ($cat->children) {
                $cat->children->each(function ($child) {
                    $childMedia = $child->relationLoaded('media') ? $child->media->first() : $child->media()->ordered()->first();
                    $childPath = $childMedia ? $childMedia->path : ($child->getRawOriginal('image') ?? null);
                    $child->image = $this->formatImageUrl($childPath);
                    $child->makeHidden('media');
                });
            }
        });

        return response()->json([
            'success' => true,
            'data'    => $categories,
        ]);
    }

    /*--------------------------------------------------------------------------
     | 4. Sliders (store-filtered)  –  GET /api/v1/app/sliders/{store_id}
     *-------------------------------------------------------------------------*/
    public function sliders(int $storeId)
    {
        $storeResult = $this->resolveStore($storeId);
        if ($storeResult instanceof JsonResponse) return $storeResult;

        $sliders = HomeSlide::where('status', true)
            ->where(function ($q) use ($storeId) {
                $q->whereJsonContains('store_ids', $storeId)
                  ->orWhereJsonContains('store_ids', (string) $storeId);
            })
            ->select(
                'id', 'desktop_image', 'mobile_image',
                'offer_text', 'title', 'details',
                'button_text', 'button_url', 'sort_order'
            )
            ->orderBy('sort_order')
            ->get()
            ->transform(function ($slide) {
                $slide->desktop_image = $this->formatImageUrl($slide->desktop_image);
                $slide->mobile_image  = $this->formatImageUrl($slide->mobile_image);
                return $slide;
            });

        return response()->json([
            'success' => true,
            'data'    => $sliders,
        ]);
    }

    /*--------------------------------------------------------------------------
     | 5. Reviews (store-filtered) - GET /api/v1/app/reviews/{store_id}
     *-------------------------------------------------------------------------*/
    public function reviews(int $storeId)
    {
        $storeResult = $this->resolveStore($storeId);
        if ($storeResult instanceof JsonResponse) return $storeResult;

        $reviews = ReviewRating::with('get_product:id,name')
            ->where('store_id', $storeId)
            ->where('status', 1)
            ->latest()
            ->get()
            ->transform(function ($review) {
                if ($review->image) {
                    $decoded = is_array($review->image) ? $review->image : json_decode($review->image, true);
                    if (is_array($decoded)) {
                        $review->image = array_values(array_filter(array_map(fn($img) => $this->formatImageUrl($img), $decoded)));
                    } else {
                        $review->image = $this->formatImageUrl($review->image);
                    }
                }
                return $review;
            });

        return response()->json([
            'success' => true,
            'data'    => $reviews,
        ]);
    }

    /*--------------------------------------------------------------------------
     | 6. Shipping Methods  –  GET /api/v1/app/shipping-methods/{store_id?}
     |
     |   Query params:
     |     type     – filter by type (inside_dhaka, outside_dhaka, etc.)
     |     status   – 0 | 1 (default 1)
     |     store_id – if not provided in URL path
     *-------------------------------------------------------------------------*/
    public function shippingMethods(Request $request, ?int $storeId = null)
    {
        $targetStoreId = $storeId ?? ($request->filled('store_id') ? (int) $request->store_id : null);

        if ($targetStoreId !== null) {
            $storeResult = $this->resolveStore($targetStoreId);
            if ($storeResult instanceof JsonResponse) {
                return $storeResult;
            }
        }

        $query = ShippingMethod::query()->where('status', (int) $request->input('status', 1));

        if ($targetStoreId !== null) {
            // Get store specific methods + global methods (where store_id is null)
            $query->where(function ($q) use ($targetStoreId) {
                $q->where('store_id', $targetStoreId)->orWhereNull('store_id');
            });
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        $methods = $query->select('id', 'store_id', 'type', 'name', 'amount', 'status')->orderBy('id', 'asc')->get();

        return response()->json([
            'success' => true,
            'data'    => $methods,
        ]);
    }

    /*--------------------------------------------------------------------------
     | 7. Pages (store-filtered & global)  –  GET /api/v1/app/pages/{store_id}
     |
     |   Query params:
     |     status – 0 | 1 (default 1)
     *-------------------------------------------------------------------------*/
    public function pages(Request $request, int $storeId)
    {
        $storeResult = $this->resolveStore($storeId);
        if ($storeResult instanceof JsonResponse) return $storeResult;

        $pages = Page::where('status', (int) $request->input('status', 1))
            ->where(function ($q) use ($storeId) {
                $q->where('store_id', $storeId)
                  ->orWhereNull('store_id');
            })
            ->select('id', 'store_id', 'title', 'slug', 'content', 'status', 'created_at', 'updated_at')
            ->orderBy('id', 'asc')
            ->get();

        return response()->json([
            'success' => true,
            'data'    => $pages,
        ]);
    }

    /*--------------------------------------------------------------------------
     | 8. Single Page Details  –  GET /api/v1/app/page/{store_id}/{slug}
     *-------------------------------------------------------------------------*/
    public function page(Request $request, int $storeId, string $slug)
    {
        $storeResult = $this->resolveStore($storeId);
        if ($storeResult instanceof JsonResponse) return $storeResult;

        $page = Page::where('status', 1)
            ->where('slug', $slug)
            ->where(function ($q) use ($storeId) {
                $q->where('store_id', $storeId)
                  ->orWhereNull('store_id');
            })
            ->orderByRaw('store_id IS NULL ASC') // Prioritize store-specific page over global
            ->select('id', 'store_id', 'title', 'slug', 'content', 'status', 'created_at', 'updated_at')
            ->first();

        if (!$page) {
            return response()->json([
                'success' => false,
                'message' => 'Page not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => $page,
        ]);
    }
}
